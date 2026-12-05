<?php

use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Attendance\Services\EventIngestService;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Services\CardService;
use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMA Negeri 1 Denpasar',
        'code' => 'SMAN1DPS',
        'timezone' => 'Asia/Jakarta',
        'rfid_pepper' => 'test-pepper-as-of-123',
    ]);

    app(CurrentSchool::class)->set($this->school->id);

    $this->device = Device::create([
        'school_id' => $this->school->id,
        'device_uuid' => 'GATE-KIOSK-ASOF-01',
        'name' => 'Gate 1 Offline Scanner',
        'type' => 'kiosk',
        'status' => 'online',
    ]);

    $this->student = Person::create([
        'school_id' => $this->school->id,
        'identifier_number' => 'NISN-9901',
        'name' => 'I Putu Arya',
        'type' => 'student',
        'gender' => 'male',
        'status' => 'active',
    ]);

    // Wednesday schedule (2026-10-21 is Wednesday)
    Schedule::create([
        'school_id' => $this->school->id,
        'name' => 'Jadwal Pagi Reguler',
        'day_of_week' => 3,
        'checkin_start' => '06:00:00',
        'checkin_cutoff' => '07:30:00',
        'checkin_end' => '08:30:00',
        'checkout_start' => '14:00:00',
        'checkout_end' => '17:00:00',
        'is_active' => true,
    ]);

    $this->cardService = app(CardService::class);
    $this->ingestService = app(EventIngestService::class);
});

test('as-of: offline scan before block is accepted and flagged used_after_block_sync, not rejected', function () {
    // 1. Assign card at 06:00
    CarbonImmutable::setTestNow('2026-10-21 06:00:00');
    $identifier = $this->cardService->assign($this->student, 'E004010203040506', 'CRD-001');

    // 2. Student scans offline at 07:15 (card is active at this time)
    $scanTime = '2026-10-21T07:15:00+07:00';

    // 3. Card is blocked later at 08:00 (e.g. parent/admin marks card lost)
    CarbonImmutable::setTestNow('2026-10-21 08:00:00');
    $this->cardService->block($identifier, 'Kartu hilang dilaporkan orang tua');

    expect($identifier->fresh()->status)->toBe(IdentifierStatus::Blocked->value);

    // 4. Kiosk goes online and syncs/ingests the offline scan at 08:30
    CarbonImmutable::setTestNow('2026-10-21 08:30:00');
    $result = $this->ingestService->ingest([
        'client_event_id' => '11111111-2222-3333-4444-555555555555',
        'identifier_raw' => 'E004010203040506',
        'scanned_at' => $scanTime,
        'source' => 'kiosk',
    ], $this->device);

    // CRD-R8: Scan accepted because as-of 07:15 the card was active!
    expect($result['status'])->toBe('accepted')
        ->and($result['used_after_block_sync'])->toBeTrue()
        ->and($result['person']['id'])->toBe($this->student->id);

    // Check attendance record created and flagged
    $event = AttendanceEvent::where('client_event_id', '11111111-2222-3333-4444-555555555555')->first();
    expect($event)->not->toBeNull()
        ->and($event->status)->toBe('accepted')
        ->and($event->raw_payload['used_after_block_sync'])->toBeTrue();

    // Check AttendanceDay projected
    $day = AttendanceDay::where('person_id', $this->student->id)->whereDate('date', '2026-10-21')->first();
    expect($day)->not->toBeNull()
        ->and($day->status)->toBe('present');
});

test('as-of: offline scan after block is rejected with card_blocked and flagged used_after_block_sync', function () {
    // 1. Assign card at 06:00
    CarbonImmutable::setTestNow('2026-10-21 06:00:00');
    $identifier = $this->cardService->assign($this->student, 'E004010203040507', 'CRD-002');

    // 2. Card blocked at 07:00
    CarbonImmutable::setTestNow('2026-10-21 07:00:00');
    $this->cardService->block($identifier, 'Kartu dicuri');

    // 3. Scan took place at 07:20 (after block occurred)
    $scanTime = '2026-10-21T07:20:00+07:00';

    // 4. Ingest at 08:30
    CarbonImmutable::setTestNow('2026-10-21 08:30:00');
    $result = $this->ingestService->ingest([
        'client_event_id' => '22222222-3333-4444-5555-666666666666',
        'identifier_raw' => 'E004010203040507',
        'scanned_at' => $scanTime,
        'source' => 'kiosk',
    ], $this->device);

    expect($result['status'])->toBe('rejected')
        ->and($result['reject_reason'])->toBe('card_blocked')
        ->and($result['used_after_block_sync'])->toBeTrue();

    $event = AttendanceEvent::where('client_event_id', '22222222-3333-4444-5555-666666666666')->first();
    expect($event)->not->toBeNull()
        ->and($event->status)->toBe('rejected')
        ->and($event->reject_reason)->toBe('card_blocked')
        ->and($event->raw_payload['used_after_block_sync'])->toBeTrue();
});

test('as-of: suspended, unassigned, and replaced cards yield specific reject reasons', function () {
    // 1. Suspended card
    CarbonImmutable::setTestNow('2026-10-21 06:00:00');
    $identifier = $this->cardService->assign($this->student, 'E004010203040508', 'CRD-003');
    $this->cardService->suspend($identifier, 'Tertinggal di rumah');

    $resultSuspended = $this->ingestService->ingest([
        'client_event_id' => '33333333-4444-5555-6666-777777777777',
        'identifier_raw' => 'E004010203040508',
        'scanned_at' => '2026-10-21T07:15:00+07:00',
        'source' => 'kiosk',
    ], $this->device);

    expect($resultSuspended['status'])->toBe('rejected')
        ->and($resultSuspended['reject_reason'])->toBe('card_suspended');

    // 2. Unassigned card
    $rawUnassigned = 'E004010203040599';
    $unassignedHash = Identifier::hashCredential($rawUnassigned, $this->school->rfid_pepper);
    Identifier::create([
        'school_id' => $this->school->id,
        'credential_hash' => $unassignedHash,
        'status' => IdentifierStatus::Unassigned->value,
    ]);

    $resultUnassigned = $this->ingestService->ingest([
        'client_event_id' => '44444444-5555-6666-7777-888888888888',
        'identifier_raw' => $rawUnassigned,
        'scanned_at' => '2026-10-21T07:15:00+07:00',
        'source' => 'kiosk',
    ], $this->device);

    expect($resultUnassigned['status'])->toBe('rejected')
        ->and($resultUnassigned['reject_reason'])->toBe('card_unassigned');

    // 3. Replaced card
    $this->cardService->reinstate($identifier);
    $replacement = $this->cardService->replace($identifier, 'E004010203040510', 'Kartu lama rusak', 'CRD-004');

    $resultReplaced = $this->ingestService->ingest([
        'client_event_id' => '55555555-6666-7777-8888-999999999999',
        'identifier_raw' => 'E004010203040508', // Old card
        'scanned_at' => '2026-10-21T07:25:00+07:00',
        'source' => 'kiosk',
    ], $this->device);

    expect($resultReplaced['status'])->toBe('rejected')
        ->and($resultReplaced['reject_reason'])->toBe('card_inactive');
});
