<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Events\AttendanceRecorded;
use App\Domain\Attendance\Models\SessionAttendance;
use App\Domain\Notification\Jobs\SendPushNotificationJob;
use App\Domain\Notification\Listeners\SendAttendancePushNotificationListener;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Pages\StudentAttendanceReport;
use App\Models\User;
use Database\Seeders\RoleCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function setupSchoolWithSubjectSession(): array
{
    $school = School::create([
        'name' => 'SMA Negeri 1 Test',
        'code' => 'SMAN1TST',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    Artisan::call('permissions:sync');
    (new RoleCatalogueSeeder)->seedSchoolRoles($school->id);
    app(CurrentSchool::class)->set($school->id);

    $year = AcademicYear::create([
        'school_id' => $school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $grade = Grade::create(['school_id' => $school->id, 'name' => 'Kelas 7', 'level' => 7]);
    $classGroup = ClassGroup::create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'grade_id' => $grade->id,
        'name' => '7-A',
    ]);

    $teacher = Person::create([
        'school_id' => $school->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP-001',
        'name' => 'Guru MTK',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $student = Person::create([
        'school_id' => $school->id,
        'class_group_id' => $classGroup->id,
        'type' => 'student',
        'identifier_number' => 'NIS-001',
        'name' => 'Siswa Satu',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $subject = Subject::create([
        'school_id' => $school->id,
        'code' => 'MTK',
        'unique_code' => 'mtk-test-1',
        'name' => 'Matematika',
        'default_teacher_id' => $teacher->id,
        'is_active' => true,
    ]);

    $now = Carbon::now('Asia/Jakarta');
    $session = TimetableSession::create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'class_group_id' => $classGroup->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'day_of_week' => $now->dayOfWeekIso,
        'start_time' => '08:00:00',
        'end_time' => '09:30:00',
        'room' => 'R. 101',
        'is_active' => true,
    ]);

    return compact('school', 'year', 'classGroup', 'teacher', 'student', 'subject', 'session', 'now');
}

test('parent today, schedule, and updates endpoints include subject attendances', function () {
    $ctx = setupSchoolWithSubjectSession();

    $guardianUser = User::factory()->create([
        'school_id' => $ctx['school']->id,
        'role' => 'guardian',
        'is_active' => true,
    ]);
    $guardianUser->assignRole('guardian');

    $guardian = Guardian::create([
        'school_id' => $ctx['school']->id,
        'user_id' => $guardianUser->id,
        'name' => 'Wali Satu',
        'relationship' => 'father',
        'phone' => '081200001111',
    ]);
    $guardian->persons()->attach($ctx['student']->id, ['is_primary' => true]);

    SessionAttendance::create([
        'school_id' => $ctx['school']->id,
        'timetable_session_id' => $ctx['session']->id,
        'person_id' => $ctx['student']->id,
        'date' => $ctx['now']->toDateString(),
        'status' => 'present',
        'source' => 'teacher_mark',
    ]);

    Sanctum::actingAs($guardianUser, ['parent:access']);

    $this->getJson("/api/v1/parent/children/{$ctx['student']->id}/today")
        ->assertOk()
        ->assertJsonPath('subject_attendances.0.subject_code', 'MTK')
        ->assertJsonPath('subject_attendances.0.status', 'present')
        ->assertJsonPath('subject_attendances.0.source', 'teacher_mark');

    $this->getJson("/api/v1/parent/children/{$ctx['student']->id}/schedule")
        ->assertOk()
        ->assertJsonPath('child.class_group.name', '7-A')
        ->assertJsonPath('sessions.0.subject_name', 'Matematika')
        ->assertJsonPath('sessions.0.today_status', 'present');

    $this->getJson('/api/v1/parent/updates')
        ->assertOk()
        ->assertJsonPath('subject_attendances.0.subject_code', 'MTK')
        ->assertJsonPath('subject_attendances.0.status', 'present');
});

test('parent schedule endpoint denies access to unlinked child', function () {
    $ctx = setupSchoolWithSubjectSession();

    $otherStudent = Person::create([
        'school_id' => $ctx['school']->id,
        'class_group_id' => $ctx['classGroup']->id,
        'type' => 'student',
        'identifier_number' => 'NIS-999',
        'name' => 'Siswa Lain',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $guardianUser = User::factory()->create([
        'school_id' => $ctx['school']->id,
        'role' => 'guardian',
        'is_active' => true,
    ]);
    $guardianUser->assignRole('guardian');

    Guardian::create([
        'school_id' => $ctx['school']->id,
        'user_id' => $guardianUser->id,
        'name' => 'Wali Satu',
        'relationship' => 'father',
        'phone' => '081200001111',
    ]);

    Sanctum::actingAs($guardianUser, ['parent:access']);

    $this->getJson("/api/v1/parent/children/{$otherStudent->id}/schedule")
        ->assertForbidden();
});

test('student attendance report exposes subject logs from session_attendances', function () {
    $ctx = setupSchoolWithSubjectSession();

    SessionAttendance::create([
        'school_id' => $ctx['school']->id,
        'timetable_session_id' => $ctx['session']->id,
        'person_id' => $ctx['student']->id,
        'date' => $ctx['now']->toDateString(),
        'status' => 'late',
        'source' => 'subject_scan',
    ]);

    $page = new StudentAttendanceReport;
    $page->filterDateFrom = $ctx['now']->toDateString();
    $page->filterDateTo = $ctx['now']->toDateString();
    $page->filterSubjectId = $ctx['subject']->id;

    $logs = $page->subject_logs;

    expect($logs)->toHaveCount(1)
        ->and($logs->first()->status)->toBe('late')
        ->and($logs->first()->session->subject->code)->toBe('MTK');
});

test('push notification listener handles check_in late and check_out types accurately', function () {
    Queue::fake();
    $ctx = setupSchoolWithSubjectSession();

    $guardian = Guardian::create([
        'school_id' => $ctx['school']->id,
        'name' => 'Wali Notif',
        'relationship' => 'mother',
        'phone' => '081299990000',
    ]);
    $guardian->persons()->attach($ctx['student']->id, ['is_primary' => true]);

    PushToken::create([
        'school_id' => $ctx['school']->id,
        'tokenable_type' => Guardian::class,
        'tokenable_id' => $guardian->id,
        'token' => 'fcm-test-token-123',
        'platform' => 'android',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $listener = new SendAttendancePushNotificationListener;

    // 1. Late check-in
    $listener->handle(new AttendanceRecorded(
        schoolId: $ctx['school']->id,
        eventId: 101,
        clientEventId: 'evt-late-1',
        personId: $ctx['student']->id,
        personName: $ctx['student']->name,
        personType: 'student',
        classGroupId: $ctx['classGroup']->id,
        guardianIds: [$guardian->id],
        attendanceType: 'check_in',
        dayStatus: 'late',
        lateMinutes: 195,
        scannedAt: $ctx['now']->copy()->setTime(10, 15, 0)->toIso8601String(),
    ));

    Queue::assertPushed(SendPushNotificationJob::class, function (SendPushNotificationJob $job) {
        return $job->title === 'Presensi Masuk (Terlambat)';
    });

    // 2. Check-out (type = 'check_out')
    $listener->handle(new AttendanceRecorded(
        schoolId: $ctx['school']->id,
        eventId: 102,
        clientEventId: 'evt-out-1',
        personId: $ctx['student']->id,
        personName: $ctx['student']->name,
        personType: 'student',
        classGroupId: $ctx['classGroup']->id,
        guardianIds: [$guardian->id],
        attendanceType: 'check_out',
        dayStatus: 'late',
        lateMinutes: 0,
        scannedAt: $ctx['now']->copy()->setTime(14, 15, 0)->toIso8601String(),
    ));

    Queue::assertPushed(SendPushNotificationJob::class, function (SendPushNotificationJob $job) {
        return $job->title === 'Presensi Pulang';
    });
});
