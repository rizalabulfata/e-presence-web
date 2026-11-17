<?php

declare(strict_types=1);

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('roles and permissions are strictly isolated between schools and super admin stays scoped', function () {
    // 1. Create two distinct schools
    $schoolA = School::create([
        'name' => 'SMPN 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $schoolB = School::create([
        'name' => 'SMPN 2 Surabaya',
        'code' => 'SMPN2SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    // Permissions
    $permView = Permission::firstOrCreate(['name' => 'api.parent.children.view', 'guard_name' => 'web']);
    $permLeave = Permission::firstOrCreate(['name' => 'api.parent.leave.create', 'guard_name' => 'web']);

    // Roles for School A
    setPermissionsTeamId($schoolA->id);
    $roleA = Role::firstOrCreate(
        ['name' => RoleEnum::Guardian->value, 'guard_name' => 'web', 'school_id' => $schoolA->id],
        ['is_system' => true]
    );
    $roleA->syncPermissions([$permView, $permLeave]);

    // Roles for School B (guardian role in School B only has view permission)
    setPermissionsTeamId($schoolB->id);
    $roleB = Role::firstOrCreate(
        ['name' => RoleEnum::Guardian->value, 'guard_name' => 'web', 'school_id' => $schoolB->id],
        ['is_system' => true]
    );
    $roleB->syncPermissions([$permView]);

    // User A belongs to School A
    $userA = User::create([
        'name' => 'Parent A',
        'email' => 'parentA@schoolA.local',
        'password' => Hash::make('password'),
        'school_id' => $schoolA->id,
        'role' => RoleEnum::Guardian->value,
        'is_active' => true,
    ]);
    setPermissionsTeamId($schoolA->id);
    $userA->assignRole(RoleEnum::Guardian->value);

    // Verification 1: When in School A context, User A has guardian role and leave.create permission
    setPermissionsTeamId($schoolA->id);
    expect($userA->fresh()->hasRole(RoleEnum::Guardian->value))->toBeTrue()
        ->and($userA->can('api.parent.leave.create'))->toBeTrue();

    // Verification 2: When in School B context, User A has NO roles and NO permissions
    setPermissionsTeamId($schoolB->id);
    $userAInB = $userA->fresh();
    expect($userAInB->hasRole(RoleEnum::Guardian->value))->toBeFalse()
        ->and($userAInB->can('api.parent.leave.create'))->toBeFalse();

    // Verification 3: Super Admin has global role across schools, but SchoolScope stays scoped
    setPermissionsTeamId(null);
    $superRole = Role::firstOrCreate(
        ['name' => RoleEnum::SuperAdmin->value, 'guard_name' => 'web', 'school_id' => null],
        ['is_system' => true]
    );
    $superUser = User::create([
        'name' => 'Super Admin',
        'email' => 'super@platform.local',
        'password' => Hash::make('password'),
        'school_id' => null,
        'role' => RoleEnum::SuperAdmin->value,
        'is_active' => true,
    ]);
    $superUser->assignRole(RoleEnum::SuperAdmin->value);

    // Super Admin bypasses permission checks in any school
    setPermissionsTeamId($schoolA->id);
    expect($superUser->can('any.arbitrary.permission'))->toBeTrue();

    setPermissionsTeamId($schoolB->id);
    expect($superUser->can('any.arbitrary.permission'))->toBeTrue();

    // SchoolScope scoping verification:
    // Create class in School A and School B
    $acadYearA = AcademicYear::create([
        'school_id' => $schoolA->id,
        'name' => '2026/2027 A',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);
    $gradeA = Grade::create([
        'school_id' => $schoolA->id,
        'name' => '7A',
        'level' => 7,
    ]);
    ClassGroup::create([
        'school_id' => $schoolA->id,
        'academic_year_id' => $acadYearA->id,
        'grade_id' => $gradeA->id,
        'name' => '7-A',
    ]);

    $acadYearB = AcademicYear::create([
        'school_id' => $schoolB->id,
        'name' => '2026/2027 B',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);
    $gradeB = Grade::create([
        'school_id' => $schoolB->id,
        'name' => '7B',
        'level' => 7,
    ]);
    ClassGroup::create([
        'school_id' => $schoolB->id,
        'academic_year_id' => $acadYearB->id,
        'grade_id' => $gradeB->id,
        'name' => '7-B',
    ]);

    // When CurrentSchool is School A, ClassGroup queries only see School A's classes
    app(CurrentSchool::class)->set($schoolA->id);
    expect(ClassGroup::pluck('name')->all())->toEqual(['7-A']);

    // When CurrentSchool is School B, ClassGroup queries only see School B's classes
    app(CurrentSchool::class)->set($schoolB->id);
    expect(ClassGroup::pluck('name')->all())->toEqual(['7-B']);
});
