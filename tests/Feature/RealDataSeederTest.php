<?php

declare(strict_types=1);

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Semester;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Models\Anomaly;
use App\Domain\Attendance\Models\AttendanceAdjustment;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\CalendarDay;
use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Attendance\Models\SessionAttendance;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Biometrics\Models\BiometricConsent;
use App\Domain\Card\Models\CardBatch;
use App\Domain\Card\Models\CardReport;
use App\Domain\Card\Models\IdentifierStatusHistory;
use App\Domain\Communication\Models\Announcement;
use App\Domain\Communication\Models\AnnouncementRead;
use App\Domain\Device\Models\Device;
use App\Domain\Notification\Models\NotificationLog;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Sync\Models\SyncChange;
use App\Domain\Tenancy\Models\School;
use Database\Seeders\RealDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('RealDataSeeder seeds 100 students, 100 unique guardians, grades 7-9 classes, 15 subjects, name-hashed RFIDs, and all statuses idempotently', function () {
    $this->seed(RealDataSeeder::class);
    // Run a second time to verify idempotency
    $this->seed(RealDataSeeder::class);

    $school = School::where('code', 'SMPN1SBY')->firstOrFail();

    // 1. 100 students covering all student statuses (active, graduated, transferred, inactive)
    $students = Person::withoutSchoolScope()
        ->where('school_id', $school->id)
        ->where('type', 'student')
        ->get();

    expect($students)->toHaveCount(100);
    expect($students->pluck('status')->unique()->sort()->values()->all())
        ->toBe(['active', 'graduated', 'inactive', 'transferred']);

    // 2. 100 unique guardians, 1-to-1 covering every student
    $guardians = Guardian::withoutSchoolScope()
        ->where('school_id', $school->id)
        ->get();

    expect($guardians)->toHaveCount(100);
    expect($guardians->pluck('phone')->unique())->toHaveCount(100);
    expect($guardians->pluck('email')->unique())->toHaveCount(100);

    foreach ($students as $student) {
        expect($student->guardians()->count())->toBe(1);
    }

    // 3. Normal classes for Grades 7, 8, and 9 (7-A..7-C, 8-A..8-C, 9-A..9-C)
    $grades = Grade::withoutSchoolScope()->where('school_id', $school->id)->orderBy('level')->pluck('level')->all();
    expect($grades)->toBe([7, 8, 9]);

    $classNames = ClassGroup::withoutSchoolScope()
        ->where('school_id', $school->id)
        ->orderBy('name')
        ->pluck('name')
        ->all();
    expect($classNames)->toBe(['7-A', '7-B', '7-C', '8-A', '8-B', '8-C', '9-A', '9-B', '9-C']);

    // 4. 15 subjects (mata pelajaran)
    $subjects = Subject::withoutSchoolScope()->where('school_id', $school->id)->get();
    expect($subjects)->toHaveCount(15);

    // 5. RFID credential hash matches Person name for students, teachers, and staff
    $activeStudentWithCard = Person::withoutSchoolScope()
        ->where('school_id', $school->id)
        ->where('type', 'student')
        ->where('status', 'active')
        ->whereHas('activeCard')
        ->firstOrFail();

    expect($activeStudentWithCard->activeCard->credential_hash)
        ->toBe(Identifier::hashCredential($activeStudentWithCard->name, $school->rfid_pepper));

    $activeTeacher = Person::withoutSchoolScope()
        ->where('school_id', $school->id)
        ->where('type', 'teacher')
        ->where('status', 'active')
        ->firstOrFail();

    expect($activeTeacher->activeCard)->not->toBeNull()
        ->and($activeTeacher->activeCard->credential_hash)
        ->toBe(Identifier::hashCredential($activeTeacher->name, $school->rfid_pepper));

    $activeStaff = Person::withoutSchoolScope()
        ->where('school_id', $school->id)
        ->where('type', 'staff')
        ->where('status', 'active')
        ->firstOrFail();

    expect($activeStaff->activeCard)->not->toBeNull()
        ->and($activeStaff->activeCard->credential_hash)
        ->toBe(Identifier::hashCredential($activeStaff->name, $school->rfid_pepper));

    // 6. All identifier statuses, device statuses, attendance statuses, leave statuses, anomaly statuses, announcements, etc.
    $identifierStatuses = Identifier::withoutSchoolScope()
        ->where('school_id', $school->id)
        ->where('type', 'rfid_card')
        ->pluck('status')
        ->unique()
        ->sort()
        ->values()
        ->all();
    expect($identifierStatuses)->toBe(['active', 'blocked', 'replaced', 'retired', 'suspended', 'unassigned']);

    $deviceStatuses = Device::withoutSchoolScope()->where('school_id', $school->id)->pluck('status')->unique()->sort()->values()->all();
    expect($deviceStatuses)->toBe(['maintenance', 'offline', 'online']);

    $attendanceStatuses = AttendanceDay::withoutSchoolScope()->where('school_id', $school->id)->pluck('status')->unique()->sort()->values()->all();
    expect($attendanceStatuses)->toBe(['absent', 'excused', 'late', 'present', 'sick']);

    $leaveStatuses = LeaveRequest::withoutSchoolScope()->where('school_id', $school->id)->pluck('status')->unique()->sort()->values()->all();
    expect($leaveStatuses)->toBe(['approved', 'pending', 'rejected']);

    $anomalyStatuses = Anomaly::withoutSchoolScope()->where('school_id', $school->id)->pluck('status')->unique()->sort()->values()->all();
    expect($anomalyStatuses)->toBe(['dismissed', 'investigating', 'pending', 'resolved']);

    $announcementStatuses = Announcement::withoutSchoolScope()->where('school_id', $school->id)->pluck('status')->unique()->sort()->values()->all();
    expect($announcementStatuses)->toBe(['cancelled', 'draft', 'scheduled', 'sent']);

    expect(AcademicYear::withoutSchoolScope()->where('school_id', $school->id)->count())->toBe(2)
        ->and(Semester::withoutSchoolScope()->where('school_id', $school->id)->count())->toBe(4)
        ->and(TimetableSession::withoutSchoolScope()->where('school_id', $school->id)->count())->toBeGreaterThan(100)
        ->and(CardBatch::withoutSchoolScope()->where('school_id', $school->id)->count())->toBe(2)
        ->and(CardReport::withoutSchoolScope()->where('school_id', $school->id)->count())->toBe(4)
        ->and(IdentifierStatusHistory::withoutSchoolScope()->where('school_id', $school->id)->count())->toBeGreaterThan(0)
        ->and(BiometricConsent::withoutSchoolScope()->where('school_id', $school->id)->count())->toBe(4)
        ->and(Schedule::withoutSchoolScope()->where('school_id', $school->id)->count())->toBe(8)
        ->and(CalendarDay::withoutSchoolScope()->where('school_id', $school->id)->count())->toBe(4)
        ->and(AttendanceEvent::withoutSchoolScope()->where('school_id', $school->id)->count())->toBeGreaterThan(100)
        ->and(AttendanceAdjustment::withoutSchoolScope()->where('school_id', $school->id)->count())->toBeGreaterThan(0)
        ->and(SessionAttendance::withoutSchoolScope()->where('school_id', $school->id)->count())->toBeGreaterThan(0)
        ->and(AnnouncementRead::count())->toBeGreaterThan(0)
        ->and(PushToken::withoutSchoolScope()->where('school_id', $school->id)->count())->toBe(5)
        ->and(NotificationLog::withoutSchoolScope()->where('school_id', $school->id)->count())->toBe(5)
        ->and(SyncChange::withoutSchoolScope()->where('school_id', $school->id)->count())->toBeGreaterThan(0)
        ->and(AuditLog::withoutSchoolScope()->where('school_id', $school->id)->count())->toBeGreaterThan(0)
        ->and(School::count())->toBe(2);
});
