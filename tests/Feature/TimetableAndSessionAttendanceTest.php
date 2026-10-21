<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\SessionAttendance;
use App\Domain\Attendance\Services\SessionAttendanceService;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP Bintang',
        'code' => 'SMPBTG',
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
        'name' => 'Kelas 7',
        'level' => 7,
    ]);

    $this->classGroup = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'grade_id' => $this->grade->id,
        'name' => '7-B',
    ]);

    $this->subject = Subject::create([
        'school_id' => $this->school->id,
        'code' => 'IPA',
        'name' => 'Ilmu Pengetahuan Alam',
        'is_active' => true,
    ]);

    $this->teacherUser = User::create([
        'name' => 'Pak Guru Budi',
        'email' => 'budi.guru@smp.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'teacher',
        'school_id' => $this->school->id,
    ]);

    $this->teacherPerson = Person::create([
        'school_id' => $this->school->id,
        'user_id' => $this->teacherUser->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP-12345',
        'name' => 'Pak Guru Budi',
        'gender' => 'male',
        'status' => 'active',
    ]);

    // Create 3 students in 7-B
    $this->student1 = Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $this->classGroup->id,
        'type' => 'student',
        'identifier_number' => 'NIS-001',
        'name' => 'Andi',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->student2 = Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $this->classGroup->id,
        'type' => 'student',
        'identifier_number' => 'NIS-002',
        'name' => 'Bintang',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->student3 = Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $this->classGroup->id,
        'type' => 'student',
        'identifier_number' => 'NIS-003',
        'name' => 'Citra',
        'gender' => 'female',
        'status' => 'active',
    ]);

    // Timetable Session: Monday (day_of_week = 1), 07:30 to 09:00
    $this->session = TimetableSession::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'class_group_id' => $this->classGroup->id,
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->teacherPerson->id,
        'day_of_week' => 1,
        'start_time' => '07:30:00',
        'end_time' => '09:00:00',
        'room' => 'Lab IPA 1',
        'is_active' => true,
    ]);
});

test('SessionAttendanceService derives session status from gate attendance and does not overwrite teacher marks', function () {
    $service = app(SessionAttendanceService::class);
    // Use a Monday date: 2026-10-19 is a Monday
    $monday = '2026-10-19';

    // Student 1: Checked in at gate at 07:00 (present)
    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student1->id,
        'date' => $monday,
        'status' => 'present',
        'in_time' => Carbon::parse("{$monday} 07:00:00"),
        'late_minutes' => 0,
    ]);

    // Student 2: Checked in at gate at 08:00 (late because session starts at 07:30)
    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student2->id,
        'date' => $monday,
        'status' => 'late',
        'in_time' => Carbon::parse("{$monday} 08:00:00"),
        'late_minutes' => 30,
    ]);

    // Student 3: Teacher already manually marked as 'sick'
    SessionAttendance::create([
        'school_id' => $this->school->id,
        'timetable_session_id' => $this->session->id,
        'person_id' => $this->student3->id,
        'date' => $monday,
        'status' => 'sick',
        'source' => 'teacher_mark',
        'remarks' => 'Izin di UKS',
    ]);

    $results = $service->deriveForDate($this->school, $monday);

    expect($results)->toHaveCount(3);

    $rec1 = SessionAttendance::where('timetable_session_id', $this->session->id)
        ->where('person_id', $this->student1->id)
        ->whereDate('date', $monday)
        ->first();
    expect($rec1->status)->toBe('present')
        ->and($rec1->source)->toBe('derived_gate');

    $rec2 = SessionAttendance::where('timetable_session_id', $this->session->id)
        ->where('person_id', $this->student2->id)
        ->whereDate('date', $monday)
        ->first();
    expect($rec2->status)->toBe('late')
        ->and($rec2->source)->toBe('derived_gate');

    $rec3 = SessionAttendance::where('timetable_session_id', $this->session->id)
        ->where('person_id', $this->student3->id)
        ->whereDate('date', $monday)
        ->first();
    // Preserved teacher manual roll-call!
    expect($rec3->status)->toBe('sick')
        ->and($rec3->source)->toBe('teacher_mark')
        ->and($rec3->remarks)->toBe('Izin di UKS');
});

test('teacher can fetch sessions, roster, and record roll-call via API', function () {
    $token = $this->teacherUser->createToken('teacher-token')->plainTextToken;
    $monday = '2026-10-19';

    // 1. Get Teacher Sessions on Monday
    $sessionsResponse = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("/api/v1/teacher/sessions?date={$monday}");

    $sessionsResponse->assertStatus(200)
        ->assertJsonPath('teacher.id', $this->teacherPerson->id);
    expect($sessionsResponse->json('sessions'))->toHaveCount(1)
        ->and($sessionsResponse->json('sessions.0.subject.code'))->toBe('IPA');

    // 2. Get Roster for the session
    $rosterResponse = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("/api/v1/teacher/sessions/{$this->session->id}/roster?date={$monday}");

    $rosterResponse->assertStatus(200);
    expect($rosterResponse->json('roster'))->toHaveCount(3);

    // 3. Submit Roll Call for Student 1 and Student 2
    $rollCallResponse = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("/api/v1/teacher/sessions/{$this->session->id}/roll-call", [
            'date' => $monday,
            'records' => [
                [
                    'person_id' => $this->student1->id,
                    'status' => 'present',
                    'remarks' => 'Hadir aktif di kelas',
                ],
                [
                    'person_id' => $this->student2->id,
                    'status' => 'absent',
                    'remarks' => 'Membolos jam pelajaran IPA',
                ],
            ],
        ]);

    $rollCallResponse->assertStatus(200)
        ->assertJson(['success' => true, 'updated_count' => 2]);

    $this->assertDatabaseHas('session_attendances', [
        'timetable_session_id' => $this->session->id,
        'person_id' => $this->student2->id,
        'status' => 'absent',
        'source' => 'teacher_mark',
        'remarks' => 'Membolos jam pelajaran IPA',
        'marked_by_user_id' => $this->teacherUser->id,
    ]);
});

test('admin can access subjects and timetable sessions in filament', function () {
    $admin = User::create([
        'name' => 'Admin Sekolah',
        'email' => 'admin@smpbtg.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'school_admin',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $this->actingAs($admin);

    $this->get('/admin/subjects')->assertSuccessful();
    $this->get('/admin/timetable-sessions')->assertSuccessful();
});
