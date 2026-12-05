<?php

declare(strict_types=1);

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Models\CardReport;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMPN 1 Jakarta',
        'code' => 'SMPN1JKT',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->academicYear = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $this->grade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 8',
        'level' => 8,
    ]);

    $this->classGroup = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'grade_id' => $this->grade->id,
        'name' => '8-A',
    ]);

    // Student
    $this->student = Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $this->classGroup->id,
        'type' => 'student',
        'identifier_number' => 'NIS-2026-801',
        'name' => 'Budi Santoso',
        'gender' => 'male',
        'status' => 'active',
    ]);

    // Active Card
    $this->card = Identifier::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student->id,
        'type' => 'rfid_card',
        'card_number' => 'CRD-BUDI-01',
        'credential_hash' => hash_hmac('sha256', '04AABBCCDD', 'pepper'),
        'raw_preview' => '****CCDD',
        'status' => IdentifierStatus::Active->value,
        'assigned_at' => now(),
    ]);

    // Guardian
    $this->guardian = Guardian::create([
        'school_id' => $this->school->id,
        'name' => 'Agus Santoso',
        'relationship' => 'father',
        'phone' => '081299887766',
        'email' => 'agus@gmail.com',
    ]);

    $this->guardianUser = User::create([
        'name' => 'Agus Santoso',
        'email' => 'agus@gmail.com',
        'password' => Hash::make('password123'),
        'role' => 'guardian',
        'phone' => '081299887766',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $this->guardian->update(['user_id' => $this->guardianUser->id]);
    $this->student->guardians()->attach($this->guardian->id, ['is_primary' => true]);

    $this->parentToken = $this->guardianUser->createToken('parent-token', ['parent:access'])->plainTextToken;
});

test('parent can view child card status without exposing raw uid', function () {
    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson("/api/v1/parent/children/{$this->student->id}/cards");

    $response->assertOk()
        ->assertJsonPath('has_card', true)
        ->assertJsonPath('current_status', 'active')
        ->assertJsonPath('cards.0.card_number', 'CRD-BUDI-01')
        ->assertJsonMissing(['credential_hash', '04AABBCCDD']);
});

test('parent can report lost card which immediately suspends card and writes card_reports', function () {
    $requestId = 'req-'.Str::random(12);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->postJson("/api/v1/parent/children/{$this->student->id}/cards/report-lost", [
            'client_request_id' => $requestId,
            'reason' => 'Kartu terjatuh di jalan saat berangkat sekolah',
        ]);

    $response->assertCreated()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('report.client_request_id', $requestId)
        ->assertJsonPath('report.status', 'open');

    // Assert card is suspended
    $this->card->refresh();
    expect($this->card->status)->toBe(IdentifierStatus::Suspended->value);

    // Assert card_reports row created
    expect(CardReport::where('client_request_id', $requestId)->exists())->toBeTrue();
});

test('report-lost is idempotent on retry with same client_request_id', function () {
    $requestId = 'req-idemp-123';

    // First attempt
    $res1 = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->postJson("/api/v1/parent/children/{$this->student->id}/cards/report-lost", [
            'client_request_id' => $requestId,
            'reason' => 'Kartu hilang',
        ]);
    $res1->assertCreated();

    // Second attempt (retry / replay)
    $res2 = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->postJson("/api/v1/parent/children/{$this->student->id}/cards/report-lost", [
            'client_request_id' => $requestId,
            'reason' => 'Kartu hilang',
        ]);

    $res2->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('report.client_request_id', $requestId);

    // Exactly one row exists in card_reports
    expect(CardReport::where('client_request_id', $requestId)->count())->toBe(1);
});

test('guardian cannot reinstate a suspended card', function () {
    // Suspend card
    $this->card->update(['status' => IdentifierStatus::Suspended->value]);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->postJson("/api/v1/parent/children/{$this->student->id}/cards/reinstate");

    $response->assertForbidden();

    // Verify card remains suspended
    $this->card->refresh();
    expect($this->card->status)->toBe(IdentifierStatus::Suspended->value);
});
