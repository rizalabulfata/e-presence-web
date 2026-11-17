<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Device\Models\Device;
use App\Domain\Device\Services\DeviceAuthService;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Sync\Models\SyncChange;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMPN 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'rfid_pepper' => 'test-secret-pepper-12345',
        'is_active' => true,
        'settings' => [
            'debounce_minutes' => 5,
            'checkin_cutoff' => '11:00:00',
            'checkout_cutoff' => '19:00:00',
            'late_grace_period_minutes' => 0,
            'clock_drift_threshold_seconds' => 120,
        ],
    ]);

    $this->operator = User::create([
        'name' => 'Gate Operator',
        'email' => 'operator@smpn1sby.sch.id',
        'password' => Hash::make('secret123'),
        'role' => 'operator',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $this->device = Device::create([
        'school_id' => $this->school->id,
        'device_uuid' => 'KIOSK-UUID-001',
        'name' => 'Gerbang Utama Kiosk',
        'type' => 'kiosk',
        'status' => 'online',
    ]);

    $authService = app(DeviceAuthService::class);
    $authData = $authService->issueToken($this->device);
    $this->deviceToken = $authData['token'];

    // Create academic roster & schedules
    $this->academicYear = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $this->grade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 7',
        'level' => 7,
    ]);

    $this->classGroup = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'grade_id' => $this->grade->id,
        'name' => '7-A',
    ]);

    $this->student = Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $this->classGroup->id,
        'type' => 'student',
        'identifier_number' => 'NIS-2026-001',
        'name' => 'Ahmad Dahlan',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->cardHash = Identifier::hashCredential('A1B2C3D4', $this->school->rfid_pepper);

    $this->identifier = Identifier::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student->id,
        'type' => 'rfid_card',
        'credential_hash' => $this->cardHash,
        'status' => 'active',
        'assigned_at' => now(),
    ]);

    $this->schedule = Schedule::create([
        'school_id' => $this->school->id,
        'name' => 'Jadwal Reguler',
        'day_of_week' => 3, // Wednesday
        'checkin_start' => '06:00:00',
        'checkin_cutoff' => '07:00:00',
        'checkin_end' => '08:00:00',
        'checkout_start' => '14:00:00',
        'checkout_end' => '17:00:00',
        'is_active' => true,
    ]);
});

test('scanner pair succeeds with valid operator credentials', function () {
    $response = $this->postJson('/api/v1/scanner/pair', [
        'operator_email' => 'operator@smpn1sby.sch.id',
        'operator_password' => 'secret123',
        'device_uuid' => 'NEW-KIOSK-UUID-999',
        'name' => 'Gerbang Barat Kiosk',
        'location' => 'Pos Satpam Barat',
        'client_version' => '1.0.0',
    ]);

    $response->assertSuccessful()
        ->assertJsonStructure([
            'token',
            'device' => ['id', 'device_uuid', 'name', 'location'],
            'school' => ['id', 'name', 'code', 'timezone', 'rfid_pepper', 'settings'],
        ]);

    expect($response->json('school.code'))->toBe('SMPN1SBY');
    expect($response->json('school.rfid_pepper'))->toBe('test-secret-pepper-12345');
    expect($response->json('token'))->toStartWith('scn_');
});

test('scanner pair succeeds with staff role operator credentials', function () {
    $staff = User::create([
        'name' => 'Bapak TU S.Pd',
        'email' => 'staff_tu@smpn1sby.sch.id',
        'password' => Hash::make('secret123'),
        'role' => 'staff',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $response = $this->postJson('/api/v1/scanner/pair', [
        'operator_email' => 'staff_tu@smpn1sby.sch.id',
        'operator_password' => 'secret123',
        'device_uuid' => 'KIOSK-STAFF-UUID-001',
        'name' => 'Kiosk Gerbang Utama Staff',
        'location' => 'Gerbang Utama',
        'client_version' => '1.0.0',
    ]);

    $response->assertSuccessful()
        ->assertJsonStructure([
            'token',
            'device' => ['id', 'device_uuid', 'name', 'location'],
            'school' => ['id', 'name', 'code', 'timezone', 'rfid_pepper', 'settings'],
        ]);

    expect($response->json('token'))->toStartWith('scn_');
});

test('scanner pair fails with invalid credentials', function () {
    $response = $this->postJson('/api/v1/scanner/pair', [
        'operator_email' => 'operator@smpn1sby.sch.id',
        'operator_password' => 'wrong-password',
        'device_uuid' => 'NEW-KIOSK-UUID-999',
        'name' => 'Gerbang Barat Kiosk',
    ]);

    $response->assertStatus(401);
});

test('scanner time returns server timestamp and unix ms without authentication', function () {
    $response = $this->getJson('/api/v1/scanner/time');

    $response->assertSuccessful()
        ->assertJsonStructure(['server_time', 'unix_ms']);

    expect($response->json('unix_ms'))->toBeGreaterThan(0);
});

test('scanner bootstrap returns full roster, identifiers, and schedules', function () {
    $response = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->getJson('/api/v1/scanner/bootstrap');

    $response->assertSuccessful()
        ->assertJsonStructure([
            'school' => ['id', 'name', 'code', 'timezone', 'rfid_pepper', 'settings'],
            'persons',
            'identifiers',
            'schedules',
            'calendar',
            'attendance_today',
            'cursor',
            'server_time',
        ]);

    expect($response->json('persons'))->toHaveCount(1);
    expect($response->json('persons.0.name'))->toBe('Ahmad Dahlan');
    expect($response->json('identifiers'))->toHaveCount(1);
    expect($response->json('identifiers.0.credential_hash'))->toBe($this->cardHash);
    expect($response->json('schedules'))->toHaveCount(1);
});

test('scanner sync delivers delta changes with cursor progression', function () {
    // Record two sync changes
    SyncChange::create([
        'school_id' => $this->school->id,
        'entity_type' => 'person',
        'entity_id' => '100',
        'operation' => 'created',
        'payload' => ['name' => 'New Student'],
        'created_at' => now(),
    ]);

    SyncChange::create([
        'school_id' => $this->school->id,
        'entity_type' => 'identifier',
        'entity_id' => '200',
        'operation' => 'created',
        'payload' => ['hash' => 'NEW_HASH'],
        'created_at' => now(),
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->getJson('/api/v1/scanner/sync?cursor=0');

    $response->assertSuccessful()
        ->assertJsonStructure(['changes', 'cursor', 'has_more', 'server_time']);

    expect($response->json('changes'))->toHaveCount(2);
    expect($response->json('cursor'))->toBeGreaterThan(0);

    // Sync with latest cursor returns empty changes
    $newCursor = $response->json('cursor');
    $nextResponse = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->getJson('/api/v1/scanner/sync?cursor='.$newCursor);

    $nextResponse->assertSuccessful();
    expect($nextResponse->json('changes'))->toBeEmpty();
});

test('scanner batch events processes offline queue idempotently', function () {
    Carbon::setTestNow('2026-10-21 06:45:00'); // Wednesday morning in regular entry window

    $eventUuid = (string) Str::uuid();

    $payload = [
        'events' => [
            [
                'event_uuid' => $eventUuid,
                'device_timestamp' => '2026-10-21T06:45:00+07:00',
                'credential_hash' => $this->cardHash,
                'scan_mode' => 'entry',
            ],
        ],
    ];

    $response = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->postJson('/api/v1/scanner/events/batch', $payload);

    $response->assertSuccessful()
        ->assertJsonStructure(['results', 'server_time']);

    $result = $response->json('results.0');
    expect($result['event_uuid'])->toBe($eventUuid);
    expect($result['status'])->toBe('accepted');
    expect($result['is_idempotent_replay'])->toBeFalse();
    expect($result['person']['name'])->toBe('Ahmad Dahlan');

    // Re-sending same event batch is idempotent
    $replayResponse = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->postJson('/api/v1/scanner/events/batch', $payload);

    $replayResponse->assertSuccessful();
    $replayResult = $replayResponse->json('results.0');
    expect($replayResult['is_idempotent_replay'])->toBeTrue();
    expect($replayResult['status'])->toBe('accepted');

    Carbon::setTestNow();
});

test('scanner heartbeat updates presence and version', function () {
    $response = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->postJson('/api/v1/scanner/heartbeat', [
            'app_version' => '1.2.0',
            'queue_size' => 0,
        ]);

    $response->assertSuccessful()
        ->assertJson(['status' => 'ok']);

    $this->device->refresh();
    expect($this->device->client_version)->toBe('1.2.0');
    expect($this->device->last_heartbeat_at)->not->toBeNull();
});

test('scanner push token registration saves polymorphic push token', function () {
    $response = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->postJson('/api/v1/scanner/push-token', [
            'token' => 'fcm-sample-web-token-12345',
            'platform' => 'web',
        ]);

    $response->assertSuccessful();

    $this->assertDatabaseHas('push_tokens', [
        'school_id' => $this->school->id,
        'tokenable_type' => Device::class,
        'tokenable_id' => $this->device->id,
        'token' => 'fcm-sample-web-token-12345',
        'platform' => 'web',
    ]);
});

test('outdated client version is rejected with 426 Upgrade Required', function () {
    $response = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->withHeader('X-App-Version', '0.5.0')
        ->getJson('/api/v1/scanner/bootstrap');

    $response->assertStatus(426);
    expect($response->json('min_version'))->toBe('1.0.0');
});

test('unauthenticated or revoked device token is rejected with 401', function () {
    $response = $this->withHeader('Authorization', 'Bearer invalid-device-token')
        ->getJson('/api/v1/scanner/bootstrap');

    $response->assertStatus(401);
});
