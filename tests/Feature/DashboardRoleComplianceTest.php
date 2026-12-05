<?php

declare(strict_types=1);

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Models\Anomaly;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Widgets\AttendanceTrendChartWidget;
use App\Filament\Widgets\DashboardWelcomeWidget;
use App\Filament\Widgets\MultiSchoolOverviewTableWidget;
use App\Filament\Widgets\OperationalAlertsWidget;
use App\Filament\Widgets\RecentGateActivityTableWidget;
use App\Filament\Widgets\SchoolStatsOverviewWidget;
use App\Filament\Widgets\TeacherClassAttendanceWatchlistWidget;
use App\Filament\Widgets\TeacherStatsOverviewWidget;
use App\Filament\Widgets\TeacherTodaySessionsWidget;
use App\Filament\Widgets\TodayAttendanceBreakdownChartWidget;
use App\Models\User;
use Database\Seeders\RoleCatalogueSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->schoolA = School::first();
    $this->schoolB = School::create([
        'name' => 'SMA Negeri 2 Surabaya',
        'code' => 'SMAN2SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    (new RoleCatalogueSeeder)->seedSchoolRoles($this->schoolB->id);

    $this->yearA = AcademicYear::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $this->gradeA = Grade::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'name' => 'Kelas 7',
        'level' => 7,
    ]);

    $this->teacherUser = User::where('email', 'guru@school.sch.id')->firstOrFail();
    $this->teacherPerson = Person::withoutSchoolScope()->where('user_id', $this->teacherUser->id)->firstOrFail();

    $this->class7A = ClassGroup::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'academic_year_id' => $this->yearA->id,
        'grade_id' => $this->gradeA->id,
        'name' => '7-A',
        'homeroom_teacher_id' => $this->teacherPerson->id,
    ]);

    $this->class7B = ClassGroup::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'academic_year_id' => $this->yearA->id,
        'grade_id' => $this->gradeA->id,
        'name' => '7-B',
        'homeroom_teacher_id' => null,
    ]);

    $this->student7A = Person::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'class_group_id' => $this->class7A->id,
        'type' => 'student',
        'identifier_number' => 'NIS-7A-01',
        'name' => 'Siswa Kelas 7A',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->student7B = Person::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'class_group_id' => $this->class7B->id,
        'type' => 'student',
        'identifier_number' => 'NIS-7B-01',
        'name' => 'Siswa Kelas 7B Rahasia',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $this->studentSchoolB = Person::withoutSchoolScope()->create([
        'school_id' => $this->schoolB->id,
        'type' => 'student',
        'identifier_number' => 'NIS-SB-01',
        'name' => 'Siswa Sekolah B',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $today = now('Asia/Jakarta')->toDateString();

    AttendanceDay::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'person_id' => $this->student7A->id,
        'academic_year_id' => $this->yearA->id,
        'date' => $today,
        'status' => 'present',
        'in_time' => now('Asia/Jakarta')->setTime(6, 40),
        'late_minutes' => 0,
    ]);

    AttendanceDay::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'person_id' => $this->student7B->id,
        'academic_year_id' => $this->yearA->id,
        'date' => $today,
        'status' => 'late',
        'in_time' => now('Asia/Jakarta')->setTime(7, 15),
        'late_minutes' => 15,
    ]);

    AttendanceDay::withoutSchoolScope()->create([
        'school_id' => $this->schoolB->id,
        'person_id' => $this->studentSchoolB->id,
        'date' => $today,
        'status' => 'present',
        'in_time' => now('Asia/Jakarta')->setTime(6, 50),
        'late_minutes' => 0,
    ]);

    $this->deviceA = Device::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'device_uuid' => 'KIOSK-A-01',
        'name' => 'Kiosk Gerbang A',
        'location' => 'Gerbang Depan',
        'type' => 'kiosk',
        'status' => 'online',
        'last_heartbeat_at' => now(),
    ]);

    AttendanceEvent::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'device_id' => $this->deviceA->id,
        'person_id' => $this->student7A->id,
        'client_event_id' => '11111111-1111-1111-1111-111111111111',
        'credential_hash' => 'hash-a1',
        'scanned_at' => now('Asia/Jakarta'),
        'received_at' => now('Asia/Jakarta'),
        'status' => 'accepted',
        'source' => 'kiosk',
    ]);

    Anomaly::withoutSchoolScope()->create([
        'school_id' => $this->schoolB->id,
        'type' => 'clock_drift',
        'severity' => 'medium',
        'status' => 'pending',
    ]);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('super_admin sees platform & school widgets and can switch active school', function () {
    $superAdmin = User::where('email', 'superadmin@platform.test')->firstOrFail();
    app(CurrentSchool::class)->set($this->schoolA->id);

    $this->actingAs($superAdmin);

    expect(DashboardWelcomeWidget::canView())->toBeTrue()
        ->and(SchoolStatsOverviewWidget::canView())->toBeTrue()
        ->and(AttendanceTrendChartWidget::canView())->toBeTrue()
        ->and(TodayAttendanceBreakdownChartWidget::canView())->toBeTrue()
        ->and(MultiSchoolOverviewTableWidget::canView())->toBeTrue()
        ->and(RecentGateActivityTableWidget::canView())->toBeTrue()
        ->and(OperationalAlertsWidget::canView())->toBeTrue()
        ->and(TeacherStatsOverviewWidget::canView())->toBeFalse()
        ->and(TeacherTodaySessionsWidget::canView())->toBeFalse()
        ->and(TeacherClassAttendanceWatchlistWidget::canView())->toBeFalse();

    $this->get('/admin')->assertSuccessful();

    Livewire::test(DashboardWelcomeWidget::class)
        ->set('selectedSchoolId', $this->schoolB->id)
        ->assertRedirect('/admin');

    expect(session('current_school_id'))->toBe($this->schoolB->id)
        ->and(app(CurrentSchool::class)->get())->toBe($this->schoolB->id);
});

test('foundation user sees aggregate multi-school monitoring widgets without school write links', function () {
    $foundation = User::where('email', 'yayasan@platform.test')->firstOrFail();

    $this->actingAs($foundation);

    expect(DashboardWelcomeWidget::canView())->toBeTrue()
        ->and(SchoolStatsOverviewWidget::canView())->toBeTrue()
        ->and(MultiSchoolOverviewTableWidget::canView())->toBeTrue()
        ->and(OperationalAlertsWidget::canView())->toBeTrue()
        ->and(RecentGateActivityTableWidget::canView())->toBeFalse()
        ->and(TeacherStatsOverviewWidget::canView())->toBeFalse();

    $metrics = app(DashboardMetricsService::class);
    expect($metrics->isMultiSchoolAggregate($foundation))->toBeTrue();

    $stats = $metrics->getSchoolStats($foundation);
    // 3 total students across School A (2) + School B (1), all 3 attended today (2 present + 1 late)
    expect($stats['active_schools'])->toBe(2)
        ->and($stats['total_students'])->toBe(3)
        ->and($stats['students_attended'])->toBe(3)
        ->and($stats['open_anomalies'])->toBe(1);

    $this->get('/admin')
        ->assertSuccessful()
        ->assertSee($this->schoolA->name)
        ->assertSee($this->schoolB->name)
        ->assertDontSee(__('dashboard.tables.action_switch_school', [], 'id'));
});

test('school_admin sees own school widgets and isolated school metrics', function () {
    $schoolAdmin = User::where('email', 'admin@school.sch.id')->firstOrFail();
    app(CurrentSchool::class)->set($this->schoolA->id);

    $this->actingAs($schoolAdmin);

    expect(SchoolStatsOverviewWidget::canView())->toBeTrue()
        ->and(RecentGateActivityTableWidget::canView())->toBeTrue()
        ->and(OperationalAlertsWidget::canView())->toBeTrue()
        ->and(MultiSchoolOverviewTableWidget::canView())->toBeFalse()
        ->and(TeacherStatsOverviewWidget::canView())->toBeFalse();

    $stats = app(DashboardMetricsService::class)->getSchoolStats($schoolAdmin);
    expect($stats['total_students'])->toBe(2)
        ->and($stats['students_present'])->toBe(1)
        ->and($stats['students_late'])->toBe(1)
        ->and($stats['open_anomalies'])->toBe(0);

    $this->get('/admin')
        ->assertSuccessful()
        ->assertSee($this->schoolA->name)
        ->assertDontSee($this->schoolB->name);
});

test('staff user sees operational dashboard without multi-school or teacher-only widgets', function () {
    $staff = User::where('email', 'tu@school.sch.id')->firstOrFail();
    app(CurrentSchool::class)->set($this->schoolA->id);

    $this->actingAs($staff);

    expect(DashboardWelcomeWidget::canView())->toBeTrue()
        ->and(SchoolStatsOverviewWidget::canView())->toBeTrue()
        ->and(RecentGateActivityTableWidget::canView())->toBeTrue()
        ->and(OperationalAlertsWidget::canView())->toBeTrue()
        ->and(MultiSchoolOverviewTableWidget::canView())->toBeFalse()
        ->and(TeacherStatsOverviewWidget::canView())->toBeFalse();

    $this->get('/admin')
        ->assertSuccessful()
        ->assertSee(__('dashboard.stats.card_operations_title', [], 'id'))
        ->assertDontSee(__('dashboard.quick_actions.schools', [], 'id'));
});

test('homeroom_teacher sees only own class widgets and data strictly scoped by DataScope', function () {
    app(CurrentSchool::class)->set($this->schoolA->id);
    setPermissionsTeamId($this->schoolA->id);

    $subject = Subject::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'code' => 'MAT-7',
        'unique_code' => 'MAT7A01',
        'name' => 'Matematika',
        'default_teacher_id' => $this->teacherPerson->id,
        'is_active' => true,
    ]);

    TimetableSession::withoutSchoolScope()->create([
        'school_id' => $this->schoolA->id,
        'academic_year_id' => $this->yearA->id,
        'class_group_id' => $this->class7A->id,
        'subject_id' => $subject->id,
        'teacher_id' => $this->teacherPerson->id,
        'day_of_week' => now('Asia/Jakarta')->dayOfWeekIso,
        'start_time' => '07:30:00',
        'end_time' => '09:00:00',
        'room' => 'Ruang 7A',
        'is_active' => true,
    ]);

    $this->actingAs($this->teacherUser);

    expect(DashboardWelcomeWidget::canView())->toBeTrue()
        ->and(TeacherStatsOverviewWidget::canView())->toBeTrue()
        ->and(AttendanceTrendChartWidget::canView())->toBeTrue()
        ->and(TodayAttendanceBreakdownChartWidget::canView())->toBeTrue()
        ->and(TeacherTodaySessionsWidget::canView())->toBeTrue()
        ->and(TeacherClassAttendanceWatchlistWidget::canView())->toBeTrue()
        ->and(SchoolStatsOverviewWidget::canView())->toBeFalse()
        ->and(MultiSchoolOverviewTableWidget::canView())->toBeFalse()
        ->and(RecentGateActivityTableWidget::canView())->toBeFalse()
        ->and(OperationalAlertsWidget::canView())->toBeFalse();

    $stats = app(DashboardMetricsService::class)->getTeacherStats($this->teacherUser);
    expect($stats['total_students'])->toBe(1)
        ->and($stats['students_present'])->toBe(1)
        ->and($stats['students_late'])->toBe(0)
        ->and($stats['today_sessions'])->toBe(1);

    $this->get('/admin')
        ->assertSuccessful()
        ->assertSee('7-A')
        ->assertSee('Siswa Kelas 7A')
        ->assertSee('Matematika')
        ->assertDontSee('Siswa Kelas 7B Rahasia');

    Livewire::test(TeacherClassAttendanceWatchlistWidget::class)
        ->assertSee('Siswa Kelas 7A')
        ->assertDontSee('Siswa Kelas 7B Rahasia');
});

test('homeroom_teacher without linked person or classes renders dashboard cleanly', function () {
    app(CurrentSchool::class)->set($this->schoolA->id);
    setPermissionsTeamId($this->schoolA->id);

    $unlinkedTeacher = User::create([
        'school_id' => $this->schoolA->id,
        'name' => 'Guru Baru',
        'email' => 'gurubaru@school.sch.id',
        'password' => Hash::make('password123'),
        'role' => RoleEnum::HomeroomTeacher->value,
        'locale' => 'id',
        'is_active' => true,
    ]);
    $unlinkedTeacher->assignRole(RoleEnum::HomeroomTeacher->value);

    $this->actingAs($unlinkedTeacher);

    $this->get('/admin')
        ->assertSuccessful()
        ->assertSee(__('dashboard.context.no_classes_assigned', [], 'id'));
});
