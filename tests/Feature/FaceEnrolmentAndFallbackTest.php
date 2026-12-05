<?php

use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Attendance\Services\EventIngestService;
use App\Domain\Biometrics\Exceptions\BiometricConsentMissingException;
use App\Domain\Biometrics\Services\BiometricConsentService;
use App\Domain\Biometrics\Services\FaceEnrolmentService;
use App\Domain\Device\Models\Device;
use App\Domain\Device\Services\DeviceAuthService;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMA Prestasi Bangsa',
        'code' => 'SMAPRESTASI',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->student = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-2026-FACE-01',
        'name' => 'Nabila Syakira',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $this->guardian = Guardian::create([
        'school_id' => $this->school->id,
        'name' => 'Bambang Syakira',
        'relationship' => 'father',
        'phone' => '081299998888',
        'email' => 'bambang@example.com',
    ]);

    $this->guardian->persons()->attach($this->student->id);

    $this->device = Device::create([
        'school_id' => $this->school->id,
        'device_uuid' => 'KIOSK-FACE-001',
        'name' => 'Gate Kiosk Kamera Wajah',
        'location' => 'Lobi Utama',
        'type' => 'kiosk',
        'status' => 'online',
    ]);

    $authService = app(DeviceAuthService::class);
    $authData = $authService->issueToken($this->device);
    $this->deviceToken = $authData['token'];

    // Schedule for today
    Schedule::create([
        'school_id' => $this->school->id,
        'name' => 'Jadwal Sekolah Reguler',
        'day_of_week' => now('Asia/Jakarta')->dayOfWeekIso,
        'checkin_start' => '06:00:00',
        'checkin_cutoff' => '07:00:00',
        'checkin_end' => '12:00:00',
        'checkout_start' => '13:00:00',
        'checkout_end' => '18:00:00',
        'is_active' => true,
    ]);
});

test('FaceEnrolmentService blocks enrolment without guardian consent and registers identifier with consent', function () {
    $enrolmentService = app(FaceEnrolmentService::class);
    $mockFacialToken = 'FACEIO-TOKEN-XYZ-998877';

    // 1. Enrolment without consent fails (P3-DOM-01)
    expect(fn () => $enrolmentService->enroll($this->student, $mockFacialToken))
        ->toThrow(BiometricConsentMissingException::class);

    // 2. Grant consent for face
    $consentService = app(BiometricConsentService::class);
    $consentService->grantConsent($this->student, $this->guardian, 'face');

    // 3. Enrolment succeeds
    $identifier = $enrolmentService->enroll($this->student, $mockFacialToken, '[0.123, -0.456, 0.789]', 95);

    expect($identifier->type)->toBe('face')
        ->and($identifier->quality_score)->toBe(95)
        ->and($identifier->template_data)->toBe('[0.123, -0.456, 0.789]')
        ->and($identifier->status)->toBe('active')
        ->and($identifier->raw_preview)->toStartWith('FACE-');
});

test('Face credential checkin successfully projects attendance and preserves RFID fallback upon consent revocation', function () {
    $consentService = app(BiometricConsentService::class);
    $consentService->grantConsent($this->student, $this->guardian, 'all');

    // Student has both an RFID card and a Facial identifier
    $rfidCard = Identifier::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student->id,
        'type' => 'rfid_card',
        'credential_hash' => hash('sha256', 'RFID-PHYSICAL-CARD-123'),
        'status' => 'active',
        'assigned_at' => now(),
    ]);

    $faceService = app(FaceEnrolmentService::class);
    $faceIdentifier = $faceService->enroll($this->student, 'FACIAL-TOKEN-ALPHA');

    $ingestService = app(EventIngestService::class);

    // 1. Student taps/faces camera in morning at 06:45 WIB
    $scanPayload = [
        'client_event_id' => (string) Str::uuid(),
        'credential_hash' => $faceIdentifier->credential_hash,
        'scanned_at' => now('Asia/Jakarta')->setTime(6, 45)->toIso8601String(),
        'source' => 'kiosk',
    ];

    $result = $ingestService->ingest($scanPayload, $this->device);

    expect($result['status'])->toBe('accepted')
        ->and($result['person']['id'])->toBe($this->student->id);

    // AttendanceDay projected as present on-time
    $attendanceDay = AttendanceDay::where('school_id', $this->school->id)
        ->where('person_id', $this->student->id)
        ->whereDate('date', now('Asia/Jakarta')->toDateString())
        ->first();

    expect($attendanceDay)->not->toBeNull()
        ->and($attendanceDay->status)->toBe('present')
        ->and($attendanceDay->late_minutes)->toBe(0);

    // 2. Guardian revokes consent for face (or all biometrics)
    $consentService->revokeConsent($this->student, $this->guardian, 'Khawatir privasi kamera');

    $faceIdentifier->refresh();
    expect($faceIdentifier->status)->toBe('revoked');

    // 3. Facial recognition scan is now rejected
    $rejectPayload = [
        'client_event_id' => (string) Str::uuid(),
        'credential_hash' => $faceIdentifier->credential_hash,
        'scanned_at' => now('Asia/Jakarta')->setTime(14, 15)->toIso8601String(),
        'source' => 'kiosk',
    ];

    $rejectResult = $ingestService->ingest($rejectPayload, $this->device);
    expect($rejectResult['status'])->toBe('rejected');

    // 4. Physical RFID card works seamlessly as fallback (AC-12)
    $rfidPayload = [
        'client_event_id' => (string) Str::uuid(),
        'credential_hash' => $rfidCard->credential_hash,
        'scanned_at' => now('Asia/Jakarta')->setTime(14, 15)->toIso8601String(),
        'source' => 'kiosk',
    ];

    $rfidResult = $ingestService->ingest($rfidPayload, $this->device);
    expect($rfidResult['status'])->toBe('accepted');

    $attendanceDay->refresh();
    expect($attendanceDay->out_time)->not->toBeNull();
});
