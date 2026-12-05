<?php

declare(strict_types=1);

use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Teachers\Pages\EditTeacher;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP Negeri 3 Surabaya',
        'code' => 'SMPN3SBY',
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

test('view and edit pages provide back and back to list header actions', function () {
    $this->actingAs($this->adminUser);

    $student = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-NAV-001',
        'name' => 'Ahmad Navigasi',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $teacher = Person::create([
        'school_id' => $this->school->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP-NAV-001',
        'name' => 'Guru Navigasi',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $role = Role::firstOrCreate([
        'name' => 'test_role',
        'guard_name' => 'web',
        'school_id' => $this->school->id,
    ]);

    // 1. EditStudent header actions
    Livewire::test(EditStudent::class, ['record' => $student->getKey()])
        ->assertActionExists('back')
        ->assertActionExists('back_to_list');

    // 2. EditTeacher header actions
    Livewire::test(EditTeacher::class, ['record' => $teacher->getKey()])
        ->assertActionExists('back')
        ->assertActionExists('back_to_list');

    // 3. ViewRole header actions
    Livewire::test(ViewRole::class, ['record' => $role->getKey()])
        ->assertActionExists('back')
        ->assertActionExists('back_to_list');

    // 4. CreateStudent header actions
    Livewire::test(CreateStudent::class)
        ->assertActionExists('back')
        ->assertActionExists('back_to_list');
});
