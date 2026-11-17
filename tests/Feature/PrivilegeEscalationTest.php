<?php

declare(strict_types=1);

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Authorization\Exceptions\PrivilegeEscalationException;
use App\Domain\Authorization\Services\PrivilegeEscalationGuard;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('escalation guard rejects each forbidden case', function () {
    $school = School::create([
        'name' => 'SMAN 3 Bandung',
        'code' => 'SMAN3BDG',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    app(CurrentSchool::class)->set($school->id);
    setPermissionsTeamId($school->id);

    $guard = app(PrivilegeEscalationGuard::class);

    // Create roles
    $schoolAdminRole = Role::firstOrCreate(['name' => RoleEnum::SchoolAdmin->value, 'guard_name' => 'web', 'school_id' => $school->id], ['is_system' => true]);
    $teacherRole = Role::firstOrCreate(['name' => RoleEnum::HomeroomTeacher->value, 'guard_name' => 'web', 'school_id' => $school->id], ['is_system' => true]);

    // Create permissions
    $permA = Permission::firstOrCreate(['name' => 'View:Attendance', 'guard_name' => 'web']);
    $permB = Permission::firstOrCreate(['name' => 'Delete:Attendance', 'guard_name' => 'web']);

    // Admin user who only has permA
    $schoolAdminRole->givePermissionTo($permA);

    $adminUser = User::create([
        'name' => 'Admin User',
        'email' => 'admin@sman3.sch.id',
        'password' => Hash::make('password'),
        'school_id' => $school->id,
        'role' => RoleEnum::SchoolAdmin->value,
        'is_active' => true,
    ]);
    $adminUser->assignRole(RoleEnum::SchoolAdmin->value);

    $teacherUser = User::create([
        'name' => 'Teacher User',
        'email' => 'teacher@sman3.sch.id',
        'password' => Hash::make('password'),
        'school_id' => $school->id,
        'role' => RoleEnum::HomeroomTeacher->value,
        'is_active' => true,
    ]);
    $teacherUser->assignRole(RoleEnum::HomeroomTeacher->value);

    // Case 1: Cannot grant unheld permission
    // Admin user tries to grant permB (Delete:Attendance) which adminUser does not hold
    expect(fn () => $guard->ensureCannotGrantUnheldPermissions($adminUser, ['View:Attendance', 'Delete:Attendance']))
        ->toThrow(PrivilegeEscalationException::class, 'Tidak dapat memberikan izin yang tidak Anda miliki');

    // Case 2: Cannot assign super_admin if not super_admin
    // School admin tries to assign super_admin
    expect(fn () => $guard->ensureCannotAssignSuperAdmin($adminUser, [RoleEnum::SuperAdmin->value]))
        ->toThrow(PrivilegeEscalationException::class, 'Hanya super_admin');

    // Case 3: Cannot remove own last admin role
    // Admin user tries to update own roles to ['homeroom_teacher'], dropping school_admin
    expect(fn () => $guard->ensureCannotRemoveOwnLastAdminRole($adminUser, $adminUser, [RoleEnum::HomeroomTeacher->value]))
        ->toThrow(PrivilegeEscalationException::class, 'Anda tidak dapat menghapus peran admin terakhir milik Anda sendiri');

    // Case 4a: Cannot suspend last school_admin of a school
    // Admin user is the sole school_admin in school
    expect(fn () => $guard->ensureCannotRemoveOrSuspendLastSchoolAdmin($adminUser, $school->id, isSuspending: true))
        ->toThrow(PrivilegeEscalationException::class, 'Tidak dapat menonaktifkan school_admin terakhir pada sekolah ini');

    // Case 4b: Cannot remove school_admin role from last school_admin of a school
    expect(fn () => $guard->ensureCannotRemoveOrSuspendLastSchoolAdmin($adminUser, $school->id, isSuspending: false, newRoles: [RoleEnum::HomeroomTeacher->value]))
        ->toThrow(PrivilegeEscalationException::class, 'Tidak dapat menghapus peran school_admin terakhir pada sekolah ini');
});
