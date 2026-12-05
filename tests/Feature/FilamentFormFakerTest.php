<?php

declare(strict_types=1);

use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\Guardians\Pages\CreateGuardian;
use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Teachers\Pages\CreateTeacher;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->school = School::first() ?? School::create([
        'name' => 'SMP Negeri 1',
        'code' => 'SMPN1',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    app(CurrentSchool::class)->set($this->school->id);

    $this->admin = User::factory()->create([
        'school_id' => $this->school->id,
        'role' => 'school_admin',
        'is_active' => true,
    ]);
    $this->admin->assignRole('school_admin');

    $this->actingAs($this->admin);
});

test('create pages pre-fill forms with fake data in local environment', function (string $pageClass, array $expectedNonEmptyFields) {
    app()->detectEnvironment(fn (): string => 'local');

    $component = Livewire::test($pageClass);

    foreach ($expectedNonEmptyFields as $field) {
        expect($component->get("data.{$field}"))->not->toBeEmpty();
    }
})->with([
    'student' => [CreateStudent::class, ['identifier_number', 'name', 'gender', 'status', 'email']],
    'teacher and staff' => [CreateTeacher::class, ['identifier_number', 'name', 'type', 'gender', 'status', 'email']],
    'guardian' => [CreateGuardian::class, ['name', 'relationship', 'phone', 'email', 'address']],
]);

test('create pages do not pre-fill forms with fake data outside local environment', function (string $pageClass) {
    $component = Livewire::test($pageClass);

    expect($component->get('data.name'))->toBeNull();
})->with([
    'student' => [CreateStudent::class],
    'teacher and staff' => [CreateTeacher::class],
    'guardian' => [CreateGuardian::class],
]);
