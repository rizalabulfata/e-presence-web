<?php

use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Attendance\Services\EventIngestService;
use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMK Negeri 1',
        'code' => 'SMKN1',
        'timezone' => 'Asia/Jakarta',
        'rfid_pepper' => 'test-pepper-123',
    ]);

    app(CurrentSchool::class)->set($this->school->id);

    $this->device = Device::create([
        'device_uuid' => 'GATE-KIOSK-01',
        'name' => 'Gate 1',
        'type' => 'kiosk',
        'status' => 'online',
    ]);

    $this->student = Person::create([
        'identifier_number' => 'NIS-888',
        'name' => 'Ahmad Fatih',
        'type' => 'student',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $rawUid = '12345678';
    $this->cardHash = Identifier::hashCredential($rawUid, 'test-pepper-123');

    $this->identifier = Identifier::create([
        'person_id' => $this->student->id,
        'credential_hash' => $this->cardHash,
        'status' => 'active',
    ]);

    // Regular schedule for Wednesday (2026-10-21 is Wednesday, dayOfWeekIso = 3)
    Schedule::create([
        'name' => 'Jadwal Reguler',
        'day_of_week' => 3,
        'checkin_start' => '06:00:00',
        'checkin_cutoff' => '07:00:00',
        'checkin_end' => '08:00:00',
        'checkout_start' => '14:00:00',
        'checkout_end' => '17:00:00',
        'is_active' => true,
    ]);

    $this->ingestService = app(EventIngestService::class);
});

test('event ingest service successfully processes checkin and projects daily attendance', function () {
    $result = $this->ingestService->ingest([
        'client_event_id' => '00000000-1111-2222-3333-444444444444',
        'identifier_raw' => '12:34:56:78',
        'scanned_at' => '2026-10-21T06:50:00+07:00',
        'source' => 'kiosk',
    ], $this->device);

    expect($result['status'])->toBe('accepted')
        ->and($result['type'])->toBe('check_in')
        ->and($result['day_status'])->toBe('present')
        ->and($result['late_minutes'])->toBe(0)
        ->and($result['person']['id'])->toBe($this->student->id);

    // Verify AttendanceEvent record was created
    expect(AttendanceEvent::count())->toBe(1);

    // Verify AttendanceDay record was projected
    $day = AttendanceDay::where('person_id', $this->student->id)->whereDate('date', '2026-10-21')->first();
    expect($day)->not->toBeNull()
        ->and($day->status)->toBe('present')
        ->and($day->late_minutes)->toBe(0);
});

test('event ingest service enforces idempotency on duplicate client_event_id without re-projecting', function () {
    $payload = [
        'client_event_id' => '00000000-1111-2222-3333-555555555555',
        'identifier_raw' => '12:34:56:78',
        'scanned_at' => '2026-10-21T06:50:00+07:00',
        'source' => 'kiosk',
    ];

    $firstResult = $this->ingestService->ingest($payload, $this->device);
    expect($firstResult['status'])->toBe('accepted');

    // Replay identical client_event_id
    $secondResult = $this->ingestService->ingest($payload, $this->device);

    expect($secondResult['is_idempotent_replay'])->toBeTrue()
        ->and($secondResult['status'])->toBe('accepted');

    // Event count remains 1
    expect(AttendanceEvent::count())->toBe(1);
});

test('event ingest service rejects unknown card credential and records rejected event', function () {
    $result = $this->ingestService->ingest([
        'client_event_id' => '00000000-1111-2222-3333-999999999999',
        'identifier_raw' => 'FFFFFFFF', // Unregistered
        'scanned_at' => '2026-10-21T06:50:00+07:00',
        'source' => 'kiosk',
    ], $this->device);

    expect($result['status'])->toBe('rejected')
        ->and($result['reject_reason'])->toBe('unrecognized_credential');

    $event = AttendanceEvent::where('client_event_id', '00000000-1111-2222-3333-999999999999')->first();
    expect($event)->not->toBeNull()
        ->and($event->status)->toBe('rejected');
});
