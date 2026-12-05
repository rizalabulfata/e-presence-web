<?php

declare(strict_types=1);

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\Semester;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\LoginAppearance\Models\LoginAppearanceSetting;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProductionSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('ProductionSetupSeeder bootstraps permissions, roles, login appearance, and super admin with zero demo data', function () {
    $this->seed(ProductionSetupSeeder::class);
    // Re-run to verify idempotency
    $this->seed(ProductionSetupSeeder::class);

    expect(Permission::count())->toBeGreaterThan(0)
        ->and(Role::where('name', RoleEnum::SuperAdmin->value)->whereNull('school_id')->exists())->toBeTrue()
        ->and(Role::where('name', RoleEnum::Foundation->value)->whereNull('school_id')->exists())->toBeTrue()
        ->and(LoginAppearanceSetting::find(1))->not->toBeNull();

    $superAdmins = User::where('role', RoleEnum::SuperAdmin->value)->get();
    expect($superAdmins)->toHaveCount(1);

    $superAdmin = $superAdmins->first();
    expect($superAdmin->school_id)->toBeNull()
        ->and($superAdmin->is_active)->toBeTrue()
        ->and($superAdmin->isSuperAdmin())->toBeTrue()
        ->and(Hash::check('password123', $superAdmin->password))->toBeFalse();

    // Zero demo/dummy records
    expect(School::count())->toBe(0)
        ->and(Person::withoutSchoolScope()->count())->toBe(0)
        ->and(Guardian::withoutSchoolScope()->count())->toBe(0)
        ->and(AttendanceDay::withoutSchoolScope()->count())->toBe(0);

    // Super Admin can access dashboard and schools management even before any school exists
    $this->actingAs($superAdmin);
    $this->get('/admin')->assertSuccessful();
    $this->get('/admin/schools')->assertSuccessful();
});

test('ProductionSetupSeeder optionally provisions foundation user and initial school from environment variables', function () {
    putenv('SEED_SUPER_ADMIN_EMAIL=root@yayasan-prod.sch.id');
    putenv('SEED_SUPER_ADMIN_PASSWORD=SuperSecretProd!2026');
    putenv('SEED_FOUNDATION_EMAIL=ketua@yayasan-prod.sch.id');
    putenv('SEED_FOUNDATION_PASSWORD=FoundationProd!2026');
    putenv('SEED_SCHOOL_CODE=SMPN1PROD');
    putenv('SEED_SCHOOL_NAME=SMP Negeri 1 Nusantara');
    putenv('SEED_SCHOOL_ADMIN_EMAIL=admin@smpn1prod.sch.id');
    putenv('SEED_SCHOOL_ADMIN_PASSWORD=SchoolProd!2026');

    try {
        $this->seed(ProductionSetupSeeder::class);
    } finally {
        foreach ([
            'SEED_SUPER_ADMIN_EMAIL',
            'SEED_SUPER_ADMIN_PASSWORD',
            'SEED_FOUNDATION_EMAIL',
            'SEED_FOUNDATION_PASSWORD',
            'SEED_SCHOOL_CODE',
            'SEED_SCHOOL_NAME',
            'SEED_SCHOOL_ADMIN_EMAIL',
            'SEED_SCHOOL_ADMIN_PASSWORD',
        ] as $key) {
            putenv($key);
        }
    }

    $superAdmin = User::where('email', 'root@yayasan-prod.sch.id')->first();
    expect($superAdmin)->not->toBeNull()
        ->and(Hash::check('SuperSecretProd!2026', $superAdmin->password))->toBeTrue();

    $foundation = User::where('email', 'ketua@yayasan-prod.sch.id')->first();
    expect($foundation)->not->toBeNull()
        ->and($foundation->hasRole(RoleEnum::Foundation->value))->toBeTrue();

    $school = School::where('code', 'SMPN1PROD')->first();
    expect($school)->not->toBeNull()
        ->and($school->name)->toBe('SMP Negeri 1 Nusantara')
        ->and($school->rfid_pepper)->not->toBeEmpty();

    $schoolAdmin = User::where('email', 'admin@smpn1prod.sch.id')->first();
    expect($schoolAdmin)->not->toBeNull()
        ->and($schoolAdmin->school_id)->toBe($school->id)
        ->and(Hash::check('SchoolProd!2026', $schoolAdmin->password))->toBeTrue();

    expect(AcademicYear::withoutSchoolScope()->where('school_id', $school->id)->where('is_active', true)->exists())->toBeTrue()
        ->and(Semester::withoutSchoolScope()->where('school_id', $school->id)->where('is_active', true)->exists())->toBeTrue()
        ->and(Schedule::withoutSchoolScope()->where('school_id', $school->id)->count())->toBe(5)
        ->and(Role::where('school_id', $school->id)->count())->toBe(4);
});

test('DatabaseSeeder executes ProductionSetupSeeder only when environment is production', function () {
    $originalEnv = app()->environment();
    app()->detectEnvironment(fn (): string => 'production');

    try {
        $this->artisan('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ])->assertSuccessful();
    } finally {
        app()->detectEnvironment(fn (): string => $originalEnv);
    }

    expect(School::count())->toBe(0)
        ->and(Person::withoutSchoolScope()->count())->toBe(0)
        ->and(User::where('role', RoleEnum::SuperAdmin->value)->count())->toBe(1);
});
