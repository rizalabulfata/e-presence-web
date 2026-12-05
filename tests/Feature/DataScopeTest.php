<?php

declare(strict_types=1);

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Authorization\Services\DataScope;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('homeroom teacher sees only own classes via DataScope and policy', function () {
    $school = School::create([
        'name' => 'SMAN 1 Bandung',
        'code' => 'SMAN1BDG',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    app(CurrentSchool::class)->set($school->id);
    setPermissionsTeamId($school->id);

    // Setup Spatie roles for this school
    Role::firstOrCreate(['name' => 'school_admin', 'guard_name' => 'web', 'school_id' => $school->id], ['is_system' => true]);
    Role::firstOrCreate(['name' => 'homeroom_teacher', 'guard_name' => 'web', 'school_id' => $school->id], ['is_system' => true]);

    $academicYear = AcademicYear::create([
        'school_id' => $school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $grade = Grade::create([
        'school_id' => $school->id,
        'name' => 'X',
        'level' => 10,
    ]);

    // Teacher 1
    $teacherUser1 = User::create([
        'name' => 'Teacher One',
        'email' => 't1@sman1.sch.id',
        'password' => Hash::make('password'),
        'school_id' => $school->id,
        'is_active' => true,
    ]);
    $teacherUser1->assignRole('homeroom_teacher');

    $teacherPerson1 = Person::create([
        'school_id' => $school->id,
        'user_id' => $teacherUser1->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP101',
        'name' => 'Teacher One',
        'gender' => 'female',
        'status' => 'active',
    ]);

    // Teacher 2
    $teacherUser2 = User::create([
        'name' => 'Teacher Two',
        'email' => 't2@sman1.sch.id',
        'password' => Hash::make('password'),
        'school_id' => $school->id,
        'is_active' => true,
    ]);
    $teacherUser2->assignRole('homeroom_teacher');

    $teacherPerson2 = Person::create([
        'school_id' => $school->id,
        'user_id' => $teacherUser2->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP102',
        'name' => 'Teacher Two',
        'gender' => 'male',
        'status' => 'active',
    ]);

    // Admin User
    $adminUser = User::create([
        'name' => 'School Admin',
        'email' => 'admin@sman1.sch.id',
        'password' => Hash::make('password'),
        'school_id' => $school->id,
        'is_active' => true,
    ]);
    $adminUser->assignRole('school_admin');

    // Create 2 ClassGroups
    $class1 = ClassGroup::create([
        'school_id' => $school->id,
        'academic_year_id' => $academicYear->id,
        'grade_id' => $grade->id,
        'name' => 'X-IPA-1',
        'homeroom_teacher_id' => $teacherPerson1->id,
    ]);

    $class2 = ClassGroup::create([
        'school_id' => $school->id,
        'academic_year_id' => $academicYear->id,
        'grade_id' => $grade->id,
        'name' => 'X-IPA-2',
        'homeroom_teacher_id' => $teacherPerson2->id,
    ]);

    $dataScope = app(DataScope::class);

    // 1. Teacher 1 scope query should return ONLY class1
    $teacher1Scoped = $dataScope->scopeClassGroups(ClassGroup::query(), $teacherUser1)->pluck('name')->all();
    expect($teacher1Scoped)->toEqual(['X-IPA-1']);

    // 2. Teacher 2 scope query should return ONLY class2
    $teacher2Scoped = $dataScope->scopeClassGroups(ClassGroup::query(), $teacherUser2)->pluck('name')->all();
    expect($teacher2Scoped)->toEqual(['X-IPA-2']);

    // 3. Admin scope query should return BOTH classes
    $adminScoped = $dataScope->scopeClassGroups(ClassGroup::query(), $adminUser)->pluck('name')->all();
    expect($adminScoped)->toContain('X-IPA-1', 'X-IPA-2');

    // 4. Policy checks: Teacher 1 can view Class 1, cannot view Class 2
    expect(Gate::forUser($teacherUser1)->allows('view', $class1))->toBeTrue()
        ->and(Gate::forUser($teacherUser1)->allows('view', $class2))->toBeFalse();

    // 5. Admin can view both
    expect(Gate::forUser($adminUser)->allows('view', $class1))->toBeTrue()
        ->and(Gate::forUser($adminUser)->allows('view', $class2))->toBeTrue();
});
