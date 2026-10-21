<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Sync\Models\SyncChange;
use App\Domain\Tenancy\Models\School;
use Illuminate\Database\QueryException;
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
});

test('academic structure enforces school-scoped uniqueness', function () {
    AcademicYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]);

    // Duplicate year in same school throws exception
    expect(fn () => AcademicYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]))->toThrow(QueryException::class);
});

test('person identifier number enforces uniqueness per school', function () {
    Person::create([
        'identifier_number' => '1001',
        'name' => 'Fatih',
        'gender' => 'male',
        'status' => 'active',
    ]);

    expect(fn () => Person::create([
        'identifier_number' => '1001',
        'name' => 'Duplicate Fatih',
        'gender' => 'male',
        'status' => 'active',
    ]))->toThrow(QueryException::class);
});

test('person model supports soft deletes', function () {
    $person = Person::create([
        'identifier_number' => '1002',
        'name' => 'Zahra',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $person->delete();

    expect(Person::count())->toBe(0);
    expect(Person::withTrashed()->count())->toBe(1);
    expect($person->trashed())->toBeTrue();
});

test('rfid identifier hashes properly and prevents duplicate active credentials', function () {
    $person = Person::create([
        'identifier_number' => '1003',
        'name' => 'Rafi',
        'gender' => 'male',
    ]);

    $cardUid = '34:AB:CD:EF';
    $hash = Identifier::hashCredential($cardUid, 'test-pepper-123');

    // Expected consistent SHA-256 hash
    expect($hash)->toBe(hash_hmac('sha256', '34ABCDEF', 'test-pepper-123'));

    Identifier::create([
        'person_id' => $person->id,
        'credential_hash' => $hash,
        'status' => 'active',
    ]);

    // Re-registering same active card in same school throws exception
    expect(fn () => Identifier::create([
        'person_id' => $person->id,
        'credential_hash' => $hash,
        'status' => 'active',
    ]))->toThrow(QueryException::class);
});

test('attendance event enforces absolute idempotency via unique client_event_id', function () {
    $uuid = '11111111-2222-3333-4444-555555555555';

    AttendanceEvent::create([
        'client_event_id' => $uuid,
        'credential_hash' => 'hash1',
        'scanned_at' => now(),
        'status' => 'accepted',
    ]);

    // Same client_event_id is rejected by unique constraint
    expect(fn () => AttendanceEvent::create([
        'client_event_id' => $uuid,
        'credential_hash' => 'hash1',
        'scanned_at' => now(),
        'status' => 'accepted',
    ]))->toThrow(QueryException::class);
});

test('attendance day enforces unique record per person per date', function () {
    $person = Person::create([
        'identifier_number' => '1004',
        'name' => 'Dimas',
        'gender' => 'male',
    ]);

    AttendanceDay::create([
        'person_id' => $person->id,
        'date' => '2026-10-10',
        'status' => 'present',
    ]);

    expect(fn () => AttendanceDay::create([
        'person_id' => $person->id,
        'date' => '2026-10-10',
        'status' => 'present',
    ]))->toThrow(QueryException::class);
});

test('sync change model queries monotonically by sinceCursor', function () {
    SyncChange::create(['entity_type' => 'person', 'entity_id' => '1', 'operation' => 'created']);
    SyncChange::create(['entity_type' => 'person', 'entity_id' => '2', 'operation' => 'created']);
    SyncChange::create(['entity_type' => 'person', 'entity_id' => '3', 'operation' => 'updated']);

    $firstSync = SyncChange::sinceCursor(0, 2)->get();
    expect($firstSync)->toHaveCount(2);

    $lastId = $firstSync->last()->id;
    $secondSync = SyncChange::sinceCursor($lastId, 2)->get();
    expect($secondSync)->toHaveCount(1);
    expect($secondSync->first()->entity_id)->toBe('3');
});
