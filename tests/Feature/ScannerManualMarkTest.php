<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Device\Models\Device;
use App\Domain\Device\Services\DeviceAuthService;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP Negeri 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'rfid_pepper' => 'test-pepper-12345',
        'is_active' => true,
    ]);

    $this->device = Device::create([
        'school_id' => $this->school->id,
        'device_uuid' => 'KIOSK-GATE-MAIN',
        'name' => 'Gate 1 Kiosk',
        'type' => 'kiosk',
        'status' => 'online',
    ]);

    $authService = app(DeviceAuthService::class);
    $this->deviceToken = $authService->issueToken($this->device)['token'];

    $this->academicYear = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    // Regular schedule: day_of_week = 3 (Wednesday), checkin cutoff 07:00
    Schedule::create([
        'school_id' => $this->school->id,
        'name' => 'Jadwal Pagi',
        'day_of_week' => 3,
        'checkin_start' => '06:00:00',
        'checkin_cutoff' => '07:00:00',
        'checkin_end' => '08:00:00',
        'checkout_start' => '13:00:00',
        'checkout_end' => '17:00:00',
        'is_active' => true,
    ]);

    $this->student = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NISN-MANUAL-001',
        'name' => 'Budi Tertinggal Kartu',
        'gender' => 'male',
        'status' => 'active',
    ]);
});

test('P2-SAPI-01: scanner ingests manual-mark event without RFID and projects daily attendance record', function () {
    Carbon::setTestNow('2026-10-21 06:45:00'); // Wednesday

    $eventUuid = (string) Str::uuid();

    $response = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->postJson('/api/v1/scanner/events/batch', [
            'events' => [
                [
                    'event_uuid' => $eventUuid,
                    'device_timestamp' => '2026-10-21T06:45:00+07:00',
                    'is_manual' => true,
                    'person_id' => $this->student->id,
                    'operator_notes' => 'Siswa lupa membawa kartu fisik',
                    'scan_mode' => 'entry',
                ],
            ],
        ]);

    $response->assertSuccessful();
    $result = $response->json('results.0');

    expect($result['status'])->toBe('accepted');
    expect($result['event_uuid'])->toBe($eventUuid);
    expect($result['person']['name'])->toBe('Budi Tertinggal Kartu');

    // Verify stored event record
    $event = AttendanceEvent::where('client_event_id', $eventUuid)->first();
    expect($event)->not->toBeNull()
        ->and($event->source)->toBe('manual')
        ->and($event->raw_payload['manual_by_operator'])->toBeTrue()
        ->and($event->raw_payload['operator_notes'])->toBe('Siswa lupa membawa kartu fisik');

    // Verify projected daily attendance ledger
    $day = AttendanceDay::where('person_id', $this->student->id)->whereDate('date', '2026-10-21')->first();
    expect($day)->not->toBeNull()
        ->and($day->status)->toBe('present')
        ->and($day->late_minutes)->toBe(0);

    Carbon::setTestNow();
});

test('P2-SAPI-01: manual-mark rejects inactive or nonexistent person', function () {
    Carbon::setTestNow('2026-10-21 06:45:00');

    // Inactive student
    $inactiveStudent = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NISN-INACTIVE',
        'name' => 'Siswa Nonaktif',
        'gender' => 'female',
        'status' => 'inactive',
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->deviceToken)
        ->postJson('/api/v1/scanner/events/batch', [
            'events' => [
                [
                    'event_uuid' => (string) Str::uuid(),
                    'device_timestamp' => '2026-10-21T06:45:00+07:00',
                    'is_manual' => true,
                    'person_id' => $inactiveStudent->id,
                    'scan_mode' => 'entry',
                ],
                [
                    'event_uuid' => (string) Str::uuid(),
                    'device_timestamp' => '2026-10-21T06:45:00+07:00',
                    'is_manual' => true,
                    'person_id' => 999999, // nonexistent
                    'scan_mode' => 'entry',
                ],
            ],
        ]);

    $response->assertSuccessful();
    $results = $response->json('results');

    expect($results[0]['status'])->toBe('rejected');
    expect($results[0]['reject_reason'])->toBe('person_inactive');

    expect($results[1]['status'])->toBe('rejected');
    expect($results[1]['reject_reason'])->toBe('person_not_found');

    Carbon::setTestNow();
});
