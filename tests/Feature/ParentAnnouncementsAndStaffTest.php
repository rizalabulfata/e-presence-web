<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Communication\Models\Announcement;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP Test',
        'code' => 'SMPTEST',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->academicYear = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $this->grade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 8',
        'level' => 8,
    ]);

    $this->classGroup = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'grade_id' => $this->grade->id,
        'name' => '8-A',
    ]);

    $this->student = Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $this->classGroup->id,
        'type' => 'student',
        'identifier_number' => 'NIS-888',
        'name' => 'Ahmad Santoso',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->guardian = Guardian::create([
        'school_id' => $this->school->id,
        'name' => 'Bapak Santoso',
        'relationship' => 'father',
        'phone' => '081299990000',
        'email' => 'santoso@example.com',
    ]);

    $this->guardian->persons()->attach($this->student->id);

    $this->guardianUser = User::create([
        'name' => 'Bapak Santoso',
        'email' => 'santoso@example.com',
        'password' => Hash::make('secret123'),
        'role' => 'parent',
        'school_id' => $this->school->id,
    ]);

    $this->parentToken = $this->guardianUser->createToken('test', ['parent:access'])->plainTextToken;
});

test('parent can fetch announcements scoped to their school and child targets', function () {
    // 1. Sent announcement targeting all
    $ann1 = Announcement::create([
        'school_id' => $this->school->id,
        'title' => 'Libur Nasional',
        'content' => 'Besok libur nasional',
        'target_type' => 'all',
        'status' => 'sent',
        'published_at' => now(),
    ]);

    // 2. Sent announcement targeting Grade 8
    $ann2 = Announcement::create([
        'school_id' => $this->school->id,
        'title' => 'Ujian Tengah Semester Kelas 8',
        'content' => 'Jadwal UTS kelas 8',
        'target_type' => 'grade',
        'target_id' => $this->grade->id,
        'status' => 'sent',
        'published_at' => now(),
    ]);

    // 3. Sent announcement targeting another Grade 9 (should not be included)
    $otherGrade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 9',
        'level' => 9,
    ]);
    Announcement::create([
        'school_id' => $this->school->id,
        'title' => 'Wisuda Kelas 9',
        'content' => 'Info kelulusan',
        'target_type' => 'grade',
        'target_id' => $otherGrade->id,
        'status' => 'sent',
        'published_at' => now(),
    ]);

    // 4. Draft announcement (should not be included)
    Announcement::create([
        'school_id' => $this->school->id,
        'title' => 'Draft Rencana',
        'content' => 'Masih draft',
        'target_type' => 'all',
        'status' => 'draft',
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson('/api/v1/parent/announcements');

    $response->assertStatus(200);
    $data = $response->json('data');
    expect($data)->toHaveCount(2);

    $ids = collect($data)->pluck('id')->all();
    expect($ids)->toContain($ann1->id)
        ->and($ids)->toContain($ann2->id);
});

test('parent can mark announcement as read', function () {
    $ann = Announcement::create([
        'school_id' => $this->school->id,
        'title' => 'Pengumuman Rapat',
        'content' => 'Rapat wali murid',
        'target_type' => 'all',
        'status' => 'sent',
        'published_at' => now(),
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->postJson("/api/v1/parent/announcements/{$ann->id}/read");

    $response->assertStatus(200)
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('announcement_reads', [
        'announcement_id' => $ann->id,
        'guardian_id' => $this->guardian->id,
    ]);

    // Fetch announcements again; is_read should be true
    $fetchResponse = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson('/api/v1/parent/announcements');

    $fetchResponse->assertStatus(200);
    $item = collect($fetchResponse->json('data'))->firstWhere('id', $ann->id);
    expect($item['is_read'])->toBeTrue();
});

test('teacher can view their own attendance records via staff attendance endpoint', function () {
    $teacherUser = User::create([
        'name' => 'Ibu Guru Ani',
        'email' => 'ani@guru.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'teacher',
        'school_id' => $this->school->id,
    ]);

    $teacherPerson = Person::create([
        'school_id' => $this->school->id,
        'user_id' => $teacherUser->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP-19800101',
        'name' => 'Ibu Guru Ani',
        'gender' => 'female',
        'status' => 'active',
    ]);

    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $teacherPerson->id,
        'date' => now()->toDateString(),
        'status' => 'present',
        'in_time' => now()->setTime(6, 45),
        'late_minutes' => 0,
    ]);

    $token = $teacherUser->createToken('staff-token')->plainTextToken;

    $response = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/staff/attendance');

    $response->assertStatus(200)
        ->assertJsonPath('person.name', 'Ibu Guru Ani')
        ->assertJsonPath('person.identifier_number', 'NIP-19800101')
        ->assertJsonPath('today.status', 'present');

    expect($response->json('history'))->toHaveCount(1);
});
