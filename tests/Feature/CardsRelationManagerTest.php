<?php

declare(strict_types=1);

use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\RelationManagers\CardsRelationManager;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP Negeri 1 Jakarta',
        'code' => 'SMPN1JKT',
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

    $this->student = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-2026-001',
        'name' => 'Rizky Pratama',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->cardService = app(CardService::class);

    $this->activeCard = $this->cardService->assign(
        person: $this->student,
        rawUid: 'E0040150CAFE111',
        cardNumber: 'CRD-001'
    );
});

test('cards relation manager can replace an active card with custom old status', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(CardsRelationManager::class, [
        'ownerRecord' => $this->student,
        'pageClass' => EditStudent::class,
    ])
        ->callTableAction('replace', $this->activeCard, data: [
            'reason' => 'Kartu rusak patah fisik',
            'raw_uid' => 'E0040150CAFE222',
            'card_number' => 'CRD-002',
            'new_old_status' => IdentifierStatus::Replaced->value,
        ])
        ->assertHasNoTableActionErrors();

    expect($this->activeCard->fresh()->status)->toBe(IdentifierStatus::Replaced->value)
        ->and($this->activeCard->fresh()->status_reason)->toBe('Kartu rusak patah fisik');

    $newCard = Identifier::withoutSchoolScope()
        ->where('school_id', $this->school->id)
        ->where('person_id', $this->student->id)
        ->where('status', IdentifierStatus::Active->value)
        ->first();

    expect($newCard)->not->toBeNull()
        ->and($newCard->card_number)->toBe('CRD-002');
});

test('cards relation manager can replace a card marking old as blocked', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(CardsRelationManager::class, [
        'ownerRecord' => $this->student,
        'pageClass' => EditStudent::class,
    ])
        ->callTableAction('replace', $this->activeCard, data: [
            'reason' => 'Kartu hilang di jalan',
            'raw_uid' => 'E0040150CAFE333',
            'card_number' => 'CRD-003',
            'new_old_status' => IdentifierStatus::Blocked->value,
        ])
        ->assertHasNoTableActionErrors();

    expect($this->activeCard->fresh()->status)->toBe(IdentifierStatus::Blocked->value)
        ->and($this->activeCard->fresh()->status_reason)->toBe('Kartu hilang di jalan');
});
