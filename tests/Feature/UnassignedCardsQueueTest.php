<?php

use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Pages\UnassignedCardsQueue;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMPN 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    app(CurrentSchool::class)->set($this->school->id);

    $this->seed(RolesAndPermissionsSeeder::class);

    $this->adminUser = User::factory()->create([
        'school_id' => $this->school->id,
        'role' => 'school_admin',
        'is_active' => true,
    ]);
    $this->adminUser->assignRole('school_admin');
});

test('unassigned cards queue page renders successfully', function () {
    $this->actingAs($this->adminUser);

    AttendanceEvent::create([
        'school_id' => $this->school->id,
        'client_event_id' => 'evt-001',
        'credential_hash' => 'hash-unassigned-1234567890abcdef',
        'scanned_at' => now(),
        'status' => 'rejected',
        'reject_reason' => 'unrecognized_credential',
    ]);

    $response = $this->get('/admin/unassigned-cards-queue');
    $response->assertSuccessful();

    Livewire::test(UnassignedCardsQueue::class)
        ->assertSuccessful()
        ->assertSee('Antrean Kartu Belum Terdaftar')
        ->assertSee('hash-unassigned-...');
});

test('unassigned card can be assigned to a person', function () {
    $this->actingAs($this->adminUser);

    $person = Person::create([
        'school_id' => $this->school->id,
        'identifier_number' => 'NIS-1001',
        'name' => 'Ahmad Santoso',
        'gender' => 'male',
        'status' => 'active',
        'type' => 'student',
    ]);

    $event = AttendanceEvent::create([
        'school_id' => $this->school->id,
        'client_event_id' => 'evt-002',
        'credential_hash' => 'hash-to-assign-abcdef1234567890',
        'scanned_at' => now(),
        'status' => 'rejected',
        'reject_reason' => 'unrecognized_credential',
    ]);

    Livewire::test(UnassignedCardsQueue::class)
        ->assertSuccessful()
        ->callTableAction('assign', $event, [
            'person_id' => $person->id,
            'card_number' => '10099',
        ])
        ->assertHasNoTableActionErrors()
        ->assertNotified('Kartu Berhasil Ditugaskan');

    expect(Identifier::where('credential_hash', 'hash-to-assign-abcdef1234567890')->where('person_id', $person->id)->exists())->toBeTrue();
});
