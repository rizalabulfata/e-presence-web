<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\Semester;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\AcademicYears\Pages\EditAcademicYear;
use App\Filament\Resources\AcademicYears\RelationManagers\SemestersRelationManager;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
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

    $this->academicYear = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);
});

test('academic year edit page renders semesters relation manager', function () {
    $this->actingAs($this->adminUser);

    $response = $this->get("/admin/academic-years/{$this->academicYear->id}/edit");
    $response->assertSuccessful();
    $response->assertSeeLivewire(SemestersRelationManager::class);
});

test('on academic year edit page add semester defaults end_date to academic year end_date', function () {
    $this->actingAs($this->adminUser);

    $component = Livewire::test(SemestersRelationManager::class, [
        'ownerRecord' => $this->academicYear,
        'pageClass' => EditAcademicYear::class,
    ]);

    $component->mountAction(TestAction::make(CreateAction::class)->table());

    // Check that end_date form field has the default of the academic year's end_date
    $component->assertActionDataSet([
        'end_date' => '2027-06-30',
        'order' => 1,
    ]);
});

test('semester cannot be created with end date beyond academic year end date', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(SemestersRelationManager::class, [
        'ownerRecord' => $this->academicYear,
        'pageClass' => EditAcademicYear::class,
    ])
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'name' => 'Semester Ganjil',
            'order' => 1,
            'start_date' => '2026-07-01',
            'end_date' => '2027-07-15', // Beyond 2027-06-30
            'is_active' => false,
        ])
        ->assertHasActionErrors(['end_date']);

    expect(Semester::count())->toBe(0);
});

test('semester can be created successfully within academic year date range', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(SemestersRelationManager::class, [
        'ownerRecord' => $this->academicYear,
        'pageClass' => EditAcademicYear::class,
    ])
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'name' => 'Semester Ganjil',
            'order' => 1,
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-20',
            'is_active' => true,
        ])
        ->assertHasNoActionErrors();

    expect(Semester::count())->toBe(1);
    $semester = Semester::first();
    expect($semester->name)->toBe('Semester Ganjil')
        ->and($semester->school_id)->toBe($this->school->id)
        ->and($semester->academic_year_id)->toBe($this->academicYear->id);
});

test('when adding a second semester order increments and end_date defaults to academic year end_date', function () {
    $this->actingAs($this->adminUser);

    Semester::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'name' => 'Semester Ganjil',
        'order' => 1,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-20',
        'is_active' => true,
    ]);

    $component = Livewire::test(SemestersRelationManager::class, [
        'ownerRecord' => $this->academicYear,
        'pageClass' => EditAcademicYear::class,
    ]);

    $component->mountAction(TestAction::make(CreateAction::class)->table());

    $component->assertActionDataSet([
        'end_date' => '2027-06-30',
        'order' => 2,
    ]);
});
