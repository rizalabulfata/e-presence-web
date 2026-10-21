<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school1 = School::create([
        'name' => 'SMPN 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->school2 = School::create([
        'name' => 'SMPN 2 Surabaya',
        'code' => 'SMPN2SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->admin1 = User::create([
        'name' => 'Admin 1',
        'email' => 'admin1@smpn1.sch.id',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'school_id' => $this->school1->id,
        'is_active' => true,
    ]);

    $this->admin2 = User::create([
        'name' => 'Admin 2',
        'email' => 'admin2@smpn2.sch.id',
        'password' => Hash::make('password'),
        'role' => 'school_admin',
        'school_id' => $this->school2->id,
        'is_active' => true,
    ]);

    $this->academicYear = AcademicYear::create([
        'school_id' => $this->school1->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $this->grade = Grade::create([
        'school_id' => $this->school1->id,
        'name' => 'Kelas 7',
        'level' => 7,
    ]);

    // Teacher 1 (Homeroom teacher)
    $this->teacher1User = User::create([
        'name' => 'Teacher One',
        'email' => 'teacher1@smpn1.sch.id',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'school_id' => $this->school1->id,
        'is_active' => true,
    ]);

    $this->teacher1Person = Person::create([
        'school_id' => $this->school1->id,
        'user_id' => $this->teacher1User->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP-001',
        'name' => 'Teacher One',
        'gender' => 'male',
        'status' => 'active',
    ]);

    // Teacher 2 (Not homeroom teacher)
    $this->teacher2User = User::create([
        'name' => 'Teacher Two',
        'email' => 'teacher2@smpn1.sch.id',
        'password' => Hash::make('password'),
        'role' => 'teacher',
        'school_id' => $this->school1->id,
        'is_active' => true,
    ]);

    $this->classGroup = ClassGroup::create([
        'school_id' => $this->school1->id,
        'academic_year_id' => $this->academicYear->id,
        'grade_id' => $this->grade->id,
        'name' => '7-A',
        'homeroom_teacher_id' => $this->teacher1Person->id,
    ]);

    // Guardian 1
    $this->guardianUser1 = User::create([
        'name' => 'Guardian 1',
        'email' => 'guardian1@gmail.com',
        'password' => Hash::make('password'),
        'role' => 'guardian',
        'school_id' => $this->school1->id,
        'is_active' => true,
    ]);

    $this->guardian1 = Guardian::create([
        'school_id' => $this->school1->id,
        'user_id' => $this->guardianUser1->id,
        'name' => 'Guardian 1',
        'relationship' => 'father',
        'phone' => '081111111111',
    ]);

    // Guardian 2
    $this->guardianUser2 = User::create([
        'name' => 'Guardian 2',
        'email' => 'guardian2@gmail.com',
        'password' => Hash::make('password'),
        'role' => 'guardian',
        'school_id' => $this->school1->id,
        'is_active' => true,
    ]);

    $this->guardian2 = Guardian::create([
        'school_id' => $this->school1->id,
        'user_id' => $this->guardianUser2->id,
        'name' => 'Guardian 2',
        'relationship' => 'mother',
        'phone' => '082222222222',
    ]);
});

test('school admin can authorize school channel for own school but not other school', function () {
    $this->actingAs($this->admin1);

    $response = $this->post('/broadcasting/auth', [
        'socket_id' => '1234.5678',
        'channel_name' => "private-school.{$this->school1->id}",
    ]);
    $response->assertSuccessful();

    $crossSchool = $this->post('/broadcasting/auth', [
        'socket_id' => '1234.5678',
        'channel_name' => "private-school.{$this->school2->id}",
    ]);
    $crossSchool->assertForbidden();
});

test('homeroom teacher can authorize their assigned class channel', function () {
    $this->actingAs($this->teacher1User);

    $response = $this->post('/broadcasting/auth', [
        'socket_id' => '1234.5678',
        'channel_name' => "private-class.{$this->classGroup->id}",
    ]);
    $response->assertSuccessful();
});

test('non-homeroom teacher cannot authorize other class channel', function () {
    $this->actingAs($this->teacher2User);

    $response = $this->post('/broadcasting/auth', [
        'socket_id' => '1234.5678',
        'channel_name' => "private-class.{$this->classGroup->id}",
    ]);
    $response->assertForbidden();
});

test('guardian can only authorize their own private guardian channel', function () {
    $this->actingAs($this->guardianUser1);

    $own = $this->post('/broadcasting/auth', [
        'socket_id' => '1234.5678',
        'channel_name' => "private-guardian.{$this->guardian1->id}",
    ]);
    $own->assertSuccessful();

    $other = $this->post('/broadcasting/auth', [
        'socket_id' => '1234.5678',
        'channel_name' => "private-guardian.{$this->guardian2->id}",
    ]);
    $other->assertForbidden();
});
