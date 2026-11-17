<?php

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('roles:migrate dry-run preserves database state and apply preserves effective access', function () {
    $school = School::create([
        'name' => 'SMPN 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    // Create users with legacy string roles
    $superAdmin = User::create([
        'name' => 'Super User',
        'email' => 'super@platform.local',
        'password' => Hash::make('password'),
        'role' => RoleEnum::SuperAdmin->value,
        'school_id' => null,
        'is_active' => true,
    ]);

    $foundation = User::create([
        'name' => 'Foundation User',
        'email' => 'yayasan@platform.local',
        'password' => Hash::make('password'),
        'role' => RoleEnum::Foundation->value,
        'school_id' => null,
        'is_active' => true,
    ]);

    $schoolAdmin = User::create([
        'name' => 'School Admin User',
        'email' => 'admin@smpn1.sch.id',
        'password' => Hash::make('password'),
        'role' => RoleEnum::SchoolAdmin->value,
        'school_id' => $school->id,
        'is_active' => true,
    ]);

    $guardian = User::create([
        'name' => 'Parent User',
        'email' => 'parent@gmail.com',
        'password' => Hash::make('password'),
        'role' => RoleEnum::Guardian->value,
        'school_id' => $school->id,
        'is_active' => true,
    ]);

    // 1. Dry-run test: no roles should be assigned to users in Spatie pivot table
    Artisan::call('roles:migrate', ['--dry-run' => true]);

    expect($superAdmin->fresh()->roles()->count())->toBe(0)
        ->and($foundation->fresh()->roles()->count())->toBe(0)
        ->and($schoolAdmin->fresh()->roles()->count())->toBe(0)
        ->and($guardian->fresh()->roles()->count())->toBe(0);

    // 2. Apply test: users receive correct team-scoped Spatie roles
    Artisan::call('roles:migrate', ['--apply' => true]);

    // Verify Super Admin has global role (school_id = null)
    setPermissionsTeamId(null);
    expect($superAdmin->fresh()->hasRole(RoleEnum::SuperAdmin->value))->toBeTrue()
        ->and($foundation->fresh()->hasRole(RoleEnum::Foundation->value))->toBeTrue();

    // Verify School Admin has team role for their school
    setPermissionsTeamId($school->id);
    expect($schoolAdmin->fresh()->hasRole(RoleEnum::SchoolAdmin->value))->toBeTrue();

    // Verify Guardian has team role for their school
    setPermissionsTeamId($school->id);
    expect($guardian->fresh()->hasRole(RoleEnum::Guardian->value))->toBeTrue();

    // Verify cross-school isolation: school admin does NOT have role in school 999
    setPermissionsTeamId(999);
    expect($schoolAdmin->fresh()->hasRole(RoleEnum::SchoolAdmin->value))->toBeFalse();
});
