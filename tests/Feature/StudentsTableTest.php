<?php

declare(strict_types=1);

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP Negeri 2 Bandung',
        'code' => 'SMPN2BDG',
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

    $this->cardService = app(CardService::class);
});

test('students table displays physical card number or masked UID preview and avoids empty labels', function () {
    $this->actingAs($this->adminUser);

    // 1. Student with physical card number
    $studentWithNumber = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-001',
        'name' => 'Fadhil Pratama',
        'gender' => 'male',
        'status' => 'active',
    ]);
    $this->cardService->assign(
        person: $studentWithNumber,
        rawUid: 'E0040150CAFE101',
        cardNumber: 'CRD-101',
        channel: CardChannel::Admin,
        actor: $this->adminUser
    );

    // 2. Student with RFID scanned card without physical number (card_number is null)
    $studentWithoutNumber = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-002',
        'name' => 'Aisyah Putri',
        'gender' => 'female',
        'status' => 'active',
    ]);
    $this->cardService->assign(
        person: $studentWithoutNumber,
        rawUid: 'E0040150CAFE202',
        cardNumber: null,
        channel: CardChannel::Rapid,
        actor: $this->adminUser
    );

    // 3. Student without any card
    $studentNoCard = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-003',
        'name' => 'Budi Santoso',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $component = Livewire::test(ListStudents::class);

    $component->assertCanSeeTableRecords([$studentWithNumber, $studentWithoutNumber, $studentNoCard]);

    $html = $component->html();

    // Verify student with number shows CRD-101
    expect($html)->toContain('CRD-101')
        // Verify student without number shows UID preview instead of "Belum ada kartu"
        ->and($html)->toContain('UID: ****E202')
        // Verify student without card shows placeholder and badge
        ->and($html)->toContain('Belum ada kartu')
        ->and($html)->toContain('Tanpa Kartu');
});
