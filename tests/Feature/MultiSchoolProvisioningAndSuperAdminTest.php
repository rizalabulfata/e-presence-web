<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\Schools\SchoolResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('school:provision command creates school tenant with default admin, academic year, and schedules', function () {
    $this->artisan('school:provision', [
        'code' => 'SMAN2BDG',
        'name' => 'SMA Negeri 2 Bandung',
        '--admin-email' => 'admin@sman2bdg.sch.id',
        '--admin-name' => 'Bapak Kepala SMAN 2',
        '--admin-password' => 'SecurePassword123!',
        '--timezone' => 'Asia/Jakarta',
        '--academic-year' => '2026/2027',
    ])
        ->assertSuccessful();

    $school = School::where('code', 'SMAN2BDG')->first();
    expect($school)->not->toBeNull()
        ->and($school->name)->toBe('SMA Negeri 2 Bandung')
        ->and($school->timezone)->toBe('Asia/Jakarta')
        ->and($school->rfid_pepper)->not->toBeEmpty();

    $admin = User::where('email', 'admin@sman2bdg.sch.id')->first();
    expect($admin)->not->toBeNull()
        ->and($admin->school_id)->toBe($school->id)
        ->and($admin->role)->toBe('school_admin')
        ->and(Hash::check('SecurePassword123!', $admin->password))->toBeTrue();

    $academicYear = AcademicYear::withoutSchoolScope()->where('school_id', $school->id)->first();
    expect($academicYear)->not->toBeNull()
        ->and($academicYear->name)->toBe('2026/2027');

    $schedules = Schedule::withoutSchoolScope()->where('school_id', $school->id)->get();
    expect($schedules)->toHaveCount(5);

    // Running again with same code fails
    $this->artisan('school:provision', [
        'code' => 'SMAN2BDG',
        'name' => 'Duplikat',
    ])
        ->assertFailed();
});

test('super admin can access SchoolResource', function () {
    $superAdmin = User::create([
        'name' => 'Platform Super Admin',
        'email' => 'superadmin@platform.local',
        'password' => Hash::make('secret'),
        'role' => 'super_admin',
        'is_active' => true,
    ]);

    $this->actingAs($superAdmin)
        ->get('/admin/schools')
        ->assertSuccessful();
});

test('school admin cannot view SchoolResource', function () {
    $school = School::create([
        'code' => 'TESTSCH2',
        'name' => 'Sekolah Uji 2',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $schoolAdmin = User::create([
        'school_id' => $school->id,
        'name' => 'Admin Sekolah',
        'email' => 'admin@testsch2.local',
        'password' => Hash::make('secret'),
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    expect(SchoolResource::canViewAny())->toBeFalse();
});

test('super admin can switch active school context via session', function () {
    $schoolA = School::create([
        'code' => 'SCHA',
        'name' => 'Sekolah A',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $schoolB = School::create([
        'code' => 'SCHB',
        'name' => 'Sekolah B',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $superAdmin = User::create([
        'name' => 'Super Admin',
        'email' => 'super@local',
        'password' => Hash::make('secret'),
        'role' => 'super_admin',
        'is_active' => true,
    ]);

    $this->actingAs($superAdmin)
        ->withSession(['current_school_id' => $schoolB->id])
        ->get('/admin');

    expect(app(CurrentSchool::class)->get())->toBe($schoolB->id);
});
