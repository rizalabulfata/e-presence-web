<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Attendance\Contracts\IdentifierHasher;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Device\Models\Device;
use App\Domain\Device\Services\DeviceAuthService;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school1 = School::create([
        'name' => 'SMP Negeri 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'rfid_pepper' => 'test-pepper-surabaya-12345',
        'is_active' => true,
        'settings' => [
            'debounce_minutes' => 5,
            'checkin_cutoff' => '07:00:00',
            'checkout_cutoff' => '17:00:00',
            'late_grace_period_minutes' => 0,
            'clock_drift_threshold_seconds' => 120,
        ],
    ]);

    $this->school2 = School::create([
        'name' => 'SMP Negeri 2 Malang',
        'code' => 'SMPN2MLG',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'rfid_pepper' => 'test-pepper-malang-67890',
        'is_active' => true,
    ]);

    $this->device = Device::create([
        'school_id' => $this->school1->id,
        'device_uuid' => 'KIOSK-GATE-A',
        'name' => 'Gate A Reader',
        'type' => 'kiosk',
        'status' => 'online',
    ]);

    $authService = app(DeviceAuthService::class);
    $authData = $authService->issueToken($this->device);
    $this->deviceToken = $authData['token'];

    $this->academicYear = AcademicYear::create([
        'school_id' => $this->school1->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $this->grade7 = Grade::create([
        'school_id' => $this->school1->id,
        'name' => 'Kelas 7',
        'level' => 7,
    ]);

    $this->class7A = ClassGroup::create([
        'school_id' => $this->school1->id,
        'academic_year_id' => $this->academicYear->id,
        'grade_id' => $this->grade7->id,
        'name' => '7-A',
    ]);

    // Regular schedule: checkin 06:00 - 08:00, cutoff 07:00, day_of_week = 3 (Wednesday)
    $this->schedule = Schedule::create([
        'school_id' => $this->school1->id,
        'name' => 'Jadwal Reguler',
        'day_of_week' => 3, // Wednesday
        'checkin_start' => '06:00:00',
        'checkin_cutoff' => '07:00:00',
        'checkin_end' => '08:00:00',
        'checkout_start' => '13:00:00',
        'checkout_end' => '17:00:00',
        'is_active' => true,
    ]);

    $this->hasher = app(IdentifierHasher::class);
});

test('P1-QA-01: offline scanner flow batches multiple offline scans and verifies projected server attendance', function () {
    Carbon::setTestNow('2026-10-21 07:30:00'); // Wednesday

    $batchSize = 25;
    $events = [];
    $studentIds = [];

    for ($i = 1; $i <= $batchSize; $i++) {
        $student = Person::create([
            'school_id' => $this->school1->id,
            'type' => 'student',
            'identifier_number' => sprintf('NISN-TEST-%03d', $i),
            'name' => "Siswa Offline {$i}",
            'gender' => $i % 2 === 0 ? 'female' : 'male',
            'status' => 'active',
        ]);
        $studentIds[] = $student->id;

        $cardUid = sprintf('CARD-UID-%04d', $i);
        $cardHash = $this->hasher->hash($cardUid, $this->school1->rfid_pepper);

        Identifier::create([
            'school_id' => $this->school1->id,
            'person_id' => $student->id,
            'type' => 'rfid_card',
            'credential_hash' => $cardHash,
            'status' => 'active',
        ]);

        // Half arrive on-time (06:45), half arrive late (07:15)
        $timestamp = $i <= 12 ? '2026-10-21T06:45:00+07:00' : '2026-10-21T07:15:00+07:00';

        $events[] = [
            'event_uuid' => (string) Str::uuid(),
            'device_timestamp' => $timestamp,
            'credential_hash' => $cardHash,
            'scan_mode' => 'entry',
        ];
    }

    $response = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->postJson('/api/v1/scanner/events/batch', [
            'events' => $events,
        ]);

    $response->assertSuccessful();
    $results = $response->json('results');

    expect($results)->toHaveCount($batchSize);

    foreach ($results as $index => $res) {
        expect($res['status'])->toBe('accepted');
        expect($res['is_idempotent_replay'])->toBeFalse();
    }

    // Verify all 25 AttendanceDay records are created in database with correct projected status
    expect(AttendanceDay::where('school_id', $this->school1->id)->whereDate('date', '2026-10-21')->count())->toBe($batchSize);
    expect(AttendanceEvent::where('school_id', $this->school1->id)->count())->toBe($batchSize);

    // Verify on-time vs late status in database
    for ($i = 0; $i < $batchSize; $i++) {
        $studentId = $studentIds[$i];
        $dayRecord = AttendanceDay::where('person_id', $studentId)->whereDate('date', '2026-10-21')->first();
        expect($dayRecord)->not->toBeNull();

        if ($i < 12) {
            expect($dayRecord->status)->toBe('present');
            expect($dayRecord->late_minutes)->toBe(0);
        } else {
            expect($dayRecord->status)->toBe('late');
            expect($dayRecord->late_minutes)->toBe(15);
        }
    }

    Carbon::setTestNow();
});

test('P1-QA-02: chaos and idempotency test re-sending duplicate batch ensures no duplicate database records', function () {
    Carbon::setTestNow('2026-10-21 06:50:00');

    $student = Person::create([
        'school_id' => $this->school1->id,
        'type' => 'student',
        'identifier_number' => 'NISN-CHAOS-001',
        'name' => 'Chaos Test Student',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $cardHash = $this->hasher->hash('CARD-CHAOS-001', $this->school1->rfid_pepper);
    Identifier::create([
        'school_id' => $this->school1->id,
        'person_id' => $student->id,
        'type' => 'rfid_card',
        'credential_hash' => $cardHash,
        'status' => 'active',
    ]);

    $eventUuid = (string) Str::uuid();
    $payload = [
        'events' => [
            [
                'event_uuid' => $eventUuid,
                'device_timestamp' => '2026-10-21T06:50:00+07:00',
                'credential_hash' => $cardHash,
                'scan_mode' => 'entry',
            ],
        ],
    ];

    // First attempt: succeeds
    $res1 = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->postJson('/api/v1/scanner/events/batch', $payload);
    $res1->assertSuccessful();
    expect($res1->json('results.0.is_idempotent_replay'))->toBeFalse();

    // Replay attempt (simulating packet retry / reconnect chaos)
    $res2 = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->postJson('/api/v1/scanner/events/batch', $payload);
    $res2->assertSuccessful();
    expect($res2->json('results.0.is_idempotent_replay'))->toBeTrue();

    // Database must strictly maintain 1 event and 1 daily attendance record
    expect(AttendanceEvent::where('client_event_id', $eventUuid)->count())->toBe(1);
    expect(AttendanceDay::where('person_id', $student->id)->whereDate('date', '2026-10-21')->count())->toBe(1);

    Carbon::setTestNow();
});

test('P1-QA-05: cross-tenant card cannot be ingested by scanner of another school', function () {
    Carbon::setTestNow('2026-10-21 06:40:00');

    // Create student and card in School 2
    $studentSchool2 = Person::create([
        'school_id' => $this->school2->id,
        'type' => 'student',
        'identifier_number' => 'NISN-SCH2-999',
        'name' => 'School Two Student',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $cardHashSchool2 = $this->hasher->hash('CARD-SCH2-999', $this->school2->rfid_pepper);
    Identifier::create([
        'school_id' => $this->school2->id,
        'person_id' => $studentSchool2->id,
        'type' => 'rfid_card',
        'credential_hash' => $cardHashSchool2,
        'status' => 'active',
    ]);

    // Kiosk of School 1 tries to ingest the card of School 2
    $response = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->postJson('/api/v1/scanner/events/batch', [
            'events' => [
                [
                    'event_uuid' => (string) Str::uuid(),
                    'device_timestamp' => '2026-10-21T06:40:00+07:00',
                    'credential_hash' => $cardHashSchool2,
                    'scan_mode' => 'entry',
                ],
            ],
        ]);

    $response->assertSuccessful();
    $result = $response->json('results.0');

    // Cross-tenant identifier must NOT resolve to School 2's person in School 1
    expect($result['status'])->toBe('rejected');
    expect($result['reject_reason'])->toBe('unrecognized_credential');

    Carbon::setTestNow();
});
