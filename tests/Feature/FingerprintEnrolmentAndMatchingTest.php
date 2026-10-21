<?php

use App\Domain\Attendance\Models\Schedule;
use App\Domain\Attendance\Services\EventIngestService;
use App\Domain\Biometrics\Exceptions\BiometricConsentMissingException;
use App\Domain\Biometrics\Exceptions\LowQualityBiometricException;
use App\Domain\Biometrics\Services\BiometricConsentService;
use App\Domain\Biometrics\Services\FingerprintEnrolmentService;
use App\Domain\Device\Models\Device;
use App\Domain\Device\Services\DeviceAuthService;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP IT Robbani',
        'code' => 'SMPROBBANI',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->student = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-2026-777',
        'name' => 'Zaidan Ar-Rasyid',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->guardian = Guardian::create([
        'school_id' => $this->school->id,
        'name' => 'Ar-Rasyid',
        'relationship' => 'father',
        'phone' => '081288887777',
        'email' => 'rasyid@example.com',
    ]);

    $this->guardian->persons()->attach($this->student->id);

    $this->device = Device::create([
        'school_id' => $this->school->id,
        'device_uuid' => 'KIOSK-BIOMETRIC-001',
        'name' => 'Gerbang Utama Biometrik',
        'location' => 'Pintu Gerbang Depan',
        'type' => 'kiosk',
        'status' => 'online',
    ]);

    // Active schedule for all days
    Schedule::create([
        'school_id' => $this->school->id,
        'name' => 'Jadwal Biometrik Harian',
        'day_of_week' => now()->dayOfWeekIso,
        'checkin_start' => '06:00:00',
        'checkin_cutoff' => '07:00:00',
        'checkin_end' => '12:00:00',
        'checkout_start' => '13:00:00',
        'checkout_end' => '18:00:00',
        'is_active' => true,
    ]);

    $authService = app(DeviceAuthService::class);
    $authData = $authService->issueToken($this->device);
    $this->deviceToken = $authData['token'];
});

test('FingerprintEnrolmentService rejects enrolment without consent or with low quality', function () {
    $enrolmentService = app(FingerprintEnrolmentService::class);
    $mockTemplate = base64_encode('ISO-FINGERPRINT-TEMPLATE-DATA-XYZ');

    // 1. Enrolment without consent fails (P3-DOM-01)
    expect(fn () => $enrolmentService->enroll($this->student, $mockTemplate, 85))
        ->toThrow(BiometricConsentMissingException::class);

    // 2. Grant consent
    $consentService = app(BiometricConsentService::class);
    $consentService->grantConsent($this->student, $this->guardian, 'fingerprint');

    // 3. Enrolment with low quality (<50) fails
    expect(fn () => $enrolmentService->enroll($this->student, $mockTemplate, 45))
        ->toThrow(LowQualityBiometricException::class);

    // 4. Enrolment with good quality succeeds
    $identifier = $enrolmentService->enroll($this->student, $mockTemplate, 90);

    expect($identifier->type)->toBe('fingerprint')
        ->and($identifier->quality_score)->toBe(90)
        ->and($identifier->template_data)->toBe($mockTemplate)
        ->and($identifier->status)->toBe('active');
});

test('Scanner bootstrap and event ingest workflow with fingerprint credential', function () {
    $consentService = app(BiometricConsentService::class);
    $consentService->grantConsent($this->student, $this->guardian, 'fingerprint');

    $enrolmentService = app(FingerprintEnrolmentService::class);
    $mockTemplate = base64_encode('ISO-SAMPLE-TEMPLATE-12345');
    $identifier = $enrolmentService->enroll($this->student, $mockTemplate, 92);

    // 1. Scanner bootstrap receives fingerprint identifier with template
    $bootstrapResponse = $this->withHeader('X-Device-Token', $this->deviceToken)
        ->getJson('/api/v1/scanner/bootstrap');

    $bootstrapResponse->assertStatus(200);
    $identifiers = collect($bootstrapResponse->json('identifiers'));
    $fpItem = $identifiers->firstWhere('type', 'fingerprint');

    expect($fpItem)->not->toBeNull()
        ->and($fpItem['credential_hash'])->toBe($identifier->credential_hash)
        ->and($fpItem['template_data'])->toBe($mockTemplate)
        ->and($fpItem['quality_score'])->toBe(92);

    // 2. Scanner ingests event using the fingerprint credential_hash
    $ingestService = app(EventIngestService::class);
    $payload = [
        'client_event_id' => (string) Str::uuid(),
        'credential_hash' => $identifier->credential_hash,
        'scanned_at' => now()->setTime(6, 45)->toIso8601String(),
        'source' => 'kiosk',
    ];

    $result = $ingestService->ingest($payload, $this->device);

    expect($result['status'])->toBe('accepted')
        ->and($result['person']['id'])->toBe($this->student->id);

    // 3. If guardian revokes biometric consent, identifier is purged and rejected in future scans
    $consentService->revokeConsent($this->student, $this->guardian, 'Dicabut');

    $identifier->refresh();
    expect($identifier->status)->toBe('revoked');

    // Future scan with this fingerprint hash is rejected
    $rejectedPayload = [
        'client_event_id' => (string) Str::uuid(),
        'credential_hash' => $identifier->credential_hash,
        'scanned_at' => now()->toIso8601String(),
        'source' => 'kiosk',
    ];

    $rejectedResult = $ingestService->ingest($rejectedPayload, $this->device);
    expect($rejectedResult['status'])->toBe('rejected');
});
