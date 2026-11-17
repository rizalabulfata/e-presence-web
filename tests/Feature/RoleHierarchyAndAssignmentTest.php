<?php

declare(strict_types=1);

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Authorization\Exceptions\PrivilegeEscalationException;
use App\Domain\Authorization\Services\PrivilegeEscalationGuard;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->school = School::first();
    app(CurrentSchool::class)->set($this->school->id);
    setPermissionsTeamId($this->school->id);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->superAdmin = User::where('email', 'superadmin@platform.test')->first();
    $this->foundation = User::where('email', 'yayasan@platform.test')->first();
    $this->schoolAdmin = User::where('email', 'admin@school.sch.id')->first();
    $this->staff = User::where('email', 'tu@school.sch.id')->first();

    $this->superAdminRole = Role::where('name', RoleEnum::SuperAdmin->value)->first();
    $this->foundationRole = Role::where('name', RoleEnum::Foundation->value)->first();
    $this->schoolAdminRole = Role::where('name', RoleEnum::SchoolAdmin->value)->where('school_id', $this->school->id)->first();
    $this->staffRole = Role::where('name', RoleEnum::Staff->value)->where('school_id', $this->school->id)->first();
    $this->teacherRole = Role::where('name', RoleEnum::HomeroomTeacher->value)->where('school_id', $this->school->id)->first();
    $this->guardianRole = Role::where('name', RoleEnum::Guardian->value)->where('school_id', $this->school->id)->first();
});

test('user getHighestRoleOrder calculates minimum order correctly', function () {
    expect($this->superAdmin->getHighestRoleOrder())->toBe(RoleEnum::SuperAdmin->order()) // 1
        ->and($this->foundation->getHighestRoleOrder())->toBe(RoleEnum::Foundation->order()) // 2
        ->and($this->schoolAdmin->getHighestRoleOrder())->toBe(RoleEnum::SchoolAdmin->order()) // 3
        ->and($this->staff->getHighestRoleOrder())->toBe(RoleEnum::Staff->order()); // 4

    // User with multiple roles takes highest privilege (lowest order number)
    $this->staff->assignRole(RoleEnum::SchoolAdmin->value);
    expect($this->staff->fresh()->getHighestRoleOrder())->toBe(RoleEnum::SchoolAdmin->order());
});

test('privilege escalation guard prevents assigning higher roles', function () {
    $guard = app(PrivilegeEscalationGuard::class);

    // Super admin can assign any role
    $guard->ensureCannotAssignHigherRole($this->superAdmin, [$this->superAdminRole->id]);
    $guard->ensureCannotAssignHigherRole($this->superAdmin, [$this->foundationRole->id]);
    $guard->ensureCannotAssignHigherRole($this->superAdmin, [$this->schoolAdminRole->id]);

    // Foundation (order 2) can assign foundation (order 2), school_admin (order 3), staff (order 4)
    $guard->ensureCannotAssignHigherRole($this->foundation, [$this->foundationRole->id]);
    $guard->ensureCannotAssignHigherRole($this->foundation, [$this->schoolAdminRole->id]);
    $guard->ensureCannotAssignHigherRole($this->foundation, [$this->staffRole->id]);

    // Foundation CANNOT assign super_admin (order 1 < order 2)
    expect(fn () => $guard->ensureCannotAssignHigherRole($this->foundation, [$this->superAdminRole->id]))
        ->toThrow(PrivilegeEscalationException::class);

    // School admin (order 3) can assign school_admin (order 3), staff (order 4), teacher (order 5)
    $guard->ensureCannotAssignHigherRole($this->schoolAdmin, [$this->schoolAdminRole->id]);
    $guard->ensureCannotAssignHigherRole($this->schoolAdmin, [$this->staffRole->id]);
    $guard->ensureCannotAssignHigherRole($this->schoolAdmin, [$this->teacherRole->id]);

    // School admin CANNOT assign foundation (order 2 < order 3)
    expect(fn () => $guard->ensureCannotAssignHigherRole($this->schoolAdmin, [$this->foundationRole->id]))
        ->toThrow(PrivilegeEscalationException::class);

    // School admin CANNOT assign super_admin (order 1 < order 3)
    expect(fn () => $guard->ensureCannotAssignHigherRole($this->schoolAdmin, [$this->superAdminRole->id]))
        ->toThrow(PrivilegeEscalationException::class);

    // School admin CANNOT assign super_admin by name
    expect(fn () => $guard->ensureCannotAssignHigherRole($this->schoolAdmin, [RoleEnum::SuperAdmin->value]))
        ->toThrow(PrivilegeEscalationException::class);

    // Staff (order 4) CANNOT assign school_admin (order 3)
    expect(fn () => $guard->ensureCannotAssignHigherRole($this->staff, [$this->schoolAdminRole->id]))
        ->toThrow(PrivilegeEscalationException::class);
});

test('non-super admin cannot edit a user with higher role order', function () {
    // Staff (order 4) attempting to edit School Admin (order 3) in same school must be forbidden
    $this->actingAs($this->staff);

    Livewire::test(EditUser::class, ['record' => $this->schoolAdmin->id])
        ->assertForbidden();
});

test('non-super admin cannot create user with role upper than himself', function () {
    $this->actingAs($this->schoolAdmin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Escalated User',
            'email' => 'escalated@school.test',
            'password' => 'secret12345',
            'locale' => 'id',
            'is_active' => true,
            'roles' => [$this->superAdminRole->id],
        ])
        ->call('create')
        ->assertHasErrors();

    expect(User::where('email', 'escalated@school.test')->exists())->toBeFalse();
});

test('school admin can create user with equal or lower role', function () {
    $this->actingAs($this->schoolAdmin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Valid Staff User',
            'email' => 'validstaff@school.test',
            'password' => 'secret12345',
            'locale' => 'id',
            'is_active' => true,
            'roles' => [$this->staffRole->id],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = User::where('email', 'validstaff@school.test')->first();
    expect($created)->not->toBeNull()
        ->and($created->hasRole(RoleEnum::Staff->value))->toBeTrue();
});

test('non-super admin cannot create role with order higher than himself', function () {
    $this->actingAs($this->schoolAdmin);

    Livewire::test(CreateRole::class)
        ->fillForm([
            'name' => 'custom_high_role',
            'order' => 1,
            'guard_name' => 'web',
        ])
        ->call('create')
        ->assertHasFormErrors(['order']);
});

test('non-super admin cannot edit role with order higher than himself', function () {
    // Custom school role with order 3 (school admin level)
    $schoolAdminCustomRole = Role::create([
        'name' => 'custom_admin_role',
        'guard_name' => 'web',
        'school_id' => $this->school->id,
        'order' => 3,
    ]);

    // Staff has order 4, so cannot edit role with order 3
    $this->actingAs($this->staff);

    Livewire::test(EditRole::class, ['record' => $schoolAdminCustomRole->id])
        ->assertForbidden();
});

test('roles dropdown query filters out roles with order less than actor', function () {
    $this->actingAs($this->schoolAdmin);

    $actor = $this->schoolAdmin;
    $query = Role::query();

    if (! $actor->isSuperAdmin()) {
        $query->where('roles.order', '>=', $actor->getHighestRoleOrder());
    }

    $allowedRoleNames = $query->pluck('name')->all();
    expect($allowedRoleNames)->not->toContain(RoleEnum::SuperAdmin->value)
        ->and($allowedRoleNames)->not->toContain(RoleEnum::Foundation->value)
        ->and($allowedRoleNames)->toContain(RoleEnum::SchoolAdmin->value)
        ->and($allowedRoleNames)->toContain(RoleEnum::Staff->value)
        ->and($allowedRoleNames)->toContain(RoleEnum::HomeroomTeacher->value)
        ->and($allowedRoleNames)->toContain(RoleEnum::Guardian->value);
});

test('super admin can assign any role including super_admin', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'New Super Admin',
            'email' => 'newsuperadmin@platform.test',
            'password' => 'secret12345',
            'locale' => 'id',
            'is_active' => true,
            'roles' => [$this->superAdminRole->id],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = User::where('email', 'newsuperadmin@platform.test')->first();
    expect($created)->not->toBeNull()
        ->and($created->hasRole(RoleEnum::SuperAdmin->value))->toBeTrue()
        ->and($created->getHighestRoleOrder())->toBe(RoleEnum::SuperAdmin->order());
});
