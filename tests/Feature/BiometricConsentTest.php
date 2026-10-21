<?php

use App\Domain\Biometrics\Services\BiometricConsentService;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP IT Al-Hikmah',
        'code' => 'SMPALHIKMAH',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->student = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-2026-99',
        'name' => 'Rayhan Al-Ghifari',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->guardian = Guardian::create([
        'school_id' => $this->school->id,
        'name' => 'Fulan Al-Ghifari',
        'relationship' => 'father',
        'phone' => '081234567891',
        'email' => 'fulan@example.com',
    ]);

    $this->guardian->persons()->attach($this->student->id);

    $this->guardianUser = User::create([
        'name' => 'Fulan Al-Ghifari',
        'email' => 'fulan@example.com',
        'phone' => '081234567891',
        'password' => Hash::make('password123'),
        'role' => 'parent',
        'school_id' => $this->school->id,
    ]);

    $this->parentToken = $this->guardianUser->createToken('parent-token', ['parent:access'])->plainTextToken;
});

test('BiometricConsentService enforces enrolment gate and deletion pipeline', function () {
    $service = app(BiometricConsentService::class);

    // 1. Initial state: no consent
    expect($service->hasValidConsent($this->student, 'all'))->toBeFalse()
        ->and($service->hasValidConsent($this->student, 'fingerprint'))->toBeFalse();

    // 2. Grant consent for fingerprint only
    $service->grantConsent($this->student, $this->guardian, 'fingerprint');

    expect($service->hasValidConsent($this->student, 'fingerprint'))->toBeTrue()
        ->and($service->hasValidConsent($this->student, 'face'))->toBeFalse();

    // 3. Attach identifiers: RFID (card), fingerprint, and face
    $rfid = Identifier::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student->id,
        'type' => 'rfid_card',
        'credential_hash' => hash('sha256', 'RFID123'),
        'status' => 'active',
        'assigned_at' => now(),
    ]);

    $fingerprint = Identifier::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student->id,
        'type' => 'fingerprint',
        'credential_hash' => hash('sha256', 'FP123'),
        'status' => 'active',
        'assigned_at' => now(),
    ]);

    // 4. Revoke consent (P3-DOM-02: Deletion Pipeline)
    $service->revokeConsent($this->student, $this->guardian, 'Khawatir privasi');

    expect($service->hasValidConsent($this->student, 'fingerprint'))->toBeFalse();

    // Biometric identifier must be revoked!
    $fingerprint->refresh();
    expect($fingerprint->status)->toBe('revoked')
        ->and($fingerprint->revoked_at)->not->toBeNull();

    // RFID identifier must remain intact (AC-12: graceful fallback to RFID)!
    $rfid->refresh();
    expect($rfid->status)->toBe('active')
        ->and($rfid->revoked_at)->toBeNull();
});

test('parent can view, grant, and revoke biometric consent via API', function () {
    // 1. Get initial consents list
    $resList = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson('/api/v1/parent/consents');

    $resList->assertStatus(200);
    $data = $resList->json('data');
    expect($data)->toHaveCount(1)
        ->and($data[0]['consent']['status'])->toBe('pending');

    // 2. Grant consent
    $resGrant = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->postJson("/api/v1/parent/consents/{$this->student->id}", [
            'scope' => 'all',
        ]);

    $resGrant->assertStatus(200)
        ->assertJsonPath('success', true);

    $this->assertDatabaseHas('biometric_consents', [
        'person_id' => $this->student->id,
        'status' => 'granted',
        'scope' => 'all',
    ]);

    // 3. Revoke consent
    $resRevoke = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->deleteJson("/api/v1/parent/consents/{$this->student->id}", [
            'reason' => 'Ingin pakai kartu saja',
        ]);

    $resRevoke->assertStatus(200)
        ->assertJsonPath('success', true);

    $this->assertDatabaseHas('biometric_consents', [
        'person_id' => $this->student->id,
        'status' => 'revoked',
    ]);
});

test('admin can access biometric consents in filament admin panel', function () {
    $admin = User::create([
        'name' => 'Admin Sekolah',
        'email' => 'admin@alhikmah.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'school_admin',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $this->actingAs($admin);

    $this->get('/admin/biometric-consents')->assertSuccessful();
});
