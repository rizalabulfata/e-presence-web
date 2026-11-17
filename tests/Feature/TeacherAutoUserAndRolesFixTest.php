<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Teachers\Pages\CreateTeacher;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('adding a teacher automatically creates and links a user account with proper role', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = School::first();
    app(CurrentSchool::class)->set($school->id);

    $admin = User::where('email', 'admin@school.sch.id')->first();
    $this->actingAs($admin);

    Livewire::test(CreateTeacher::class)
        ->fillForm([
            'identifier_number' => 'NIP-199001012015011005',
            'name' => 'Budi Santoso, S.Pd',
            'nickname' => 'Pak Budi',
            'type' => 'teacher',
            'gender' => 'male',
            'status' => 'active',
            'email' => 'budisantoso@school.sch.id',
            'phone' => '081234567888',
            'create_user_account' => true,
            'user_role' => 'homeroom_teacher',
            'user_password' => 'password123',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $person = Person::where('identifier_number', 'NIP-199001012015011005')->first();
    expect($person)->not->toBeNull()
        ->and($person->user_id)->not->toBeNull();

    $user = User::find($person->user_id);
    expect($user)->not->toBeNull()
        ->and($user->email)->toBe('budisantoso@school.sch.id')
        ->and($user->name)->toBe('Budi Santoso, S.Pd')
        ->and($user->school_id)->toBe($school->id)
        ->and($user->role)->toBe('homeroom_teacher');

    setPermissionsTeamId($school->id);
    expect($user->hasRole('homeroom_teacher'))->toBeTrue();
});

test('adding a staff automatically creates and links a user account with staff role', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = School::first();
    app(CurrentSchool::class)->set($school->id);

    $admin = User::where('email', 'admin@school.sch.id')->first();
    $this->actingAs($admin);

    Livewire::test(CreateTeacher::class)
        ->fillForm([
            'identifier_number' => 'STAFF-2026099',
            'name' => 'Dewi Sartika',
            'type' => 'staff',
            'gender' => 'female',
            'status' => 'active',
            'email' => 'dewi@school.sch.id',
            'phone' => '081234567999',
            'create_user_account' => true,
            'user_role' => 'staff',
            'user_password' => 'password123',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $person = Person::where('identifier_number', 'STAFF-2026099')->first();
    expect($person)->not->toBeNull()
        ->and($person->user_id)->not->toBeNull();

    $user = User::find($person->user_id);
    expect($user)->not->toBeNull()
        ->and($user->email)->toBe('dewi@school.sch.id')
        ->and($user->role)->toBe('staff');

    setPermissionsTeamId($school->id);
    expect($user->hasRole('staff'))->toBeTrue();
});

test('adding a teacher with empty email creates fallback user account and links', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = School::first();
    app(CurrentSchool::class)->set($school->id);

    $admin = User::where('email', 'admin@school.sch.id')->first();
    $this->actingAs($admin);

    // Call ensureUserAccount directly on a teacher without email
    $person = Person::create([
        'school_id' => $school->id,
        'identifier_number' => 'NIP-NOEMAIL-01',
        'name' => 'Guru Tanpa Email',
        'type' => 'teacher',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $user = $person->ensureUserAccount();

    expect($person->fresh()->user_id)->toBe($user->id)
        ->and($user->email)->toContain('nip-noemail-01');
});

test('roles and permissions seeder provisions all required roles and initial users', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $superAdmin = User::where('email', 'superadmin@platform.test')->first();
    expect($superAdmin)->not->toBeNull();
    setPermissionsTeamId(null);
    expect($superAdmin->hasRole('super_admin'))->toBeTrue()
        ->and($superAdmin->isSuperAdmin())->toBeTrue();

    $school = School::first();
    expect($school)->not->toBeNull();

    setPermissionsTeamId($school->id);

    $roles = Role::where('school_id', $school->id)->pluck('name')->toArray();
    expect($roles)->toContain('school_admin', 'homeroom_teacher', 'staff', 'guardian');

    $staffRole = Role::where('school_id', $school->id)->where('name', 'staff')->first();
    expect($staffRole->hasPermissionTo('identifier.assign'))->toBeTrue()
        ->and($staffRole->hasPermissionTo('api.operator.manual_mark'))->toBeTrue();

    $waliKelasRole = Role::where('school_id', $school->id)->where('name', 'homeroom_teacher')->first();
    expect($waliKelasRole->hasPermissionTo('api.teacher.rollcall.record'))->toBeTrue();

    $teacher = Person::where('identifier_number', 'NIP-198001012005012001')->first();
    expect($teacher)->not->toBeNull()
        ->and($teacher->user_id)->not->toBeNull();

    $staff = Person::where('identifier_number', 'PEG-202001001')->first();
    expect($staff)->not->toBeNull()
        ->and($staff->user_id)->not->toBeNull();
});

test('admin panel registers role resource once without duplicate filament shield navigation group', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $superAdmin = User::where('email', 'superadmin@platform.test')->first();
    Auth::login($superAdmin);

    $panel = Filament::getPanel('admin');
    $resources = $panel->getResources();

    // Check RoleResource registration count
    $roleResources = array_filter(
        array_values($resources),
        fn ($r) => str_ends_with($r, 'RoleResource')
    );
    expect(count($roleResources))->toBe(1)
        ->and(array_values($roleResources)[0])->toBe(RoleResource::class);

    // Check navigation groups
    $groups = $panel->getNavigation();
    $groupLabels = array_map(fn ($g) => $g->getLabel(), $groups);

    expect($groupLabels)->not->toContain('Filament Shield');
});
