<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Services;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Semester;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Models\Anomaly;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\CalendarDay;
use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Authorization\Services\DataScope;
use App\Domain\Card\Models\CardReport;
use App\Domain\Communication\Models\Announcement;
use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    public function __construct(
        private readonly DataScope $dataScope,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function primaryRole(User $user): RoleEnum
    {
        if ($user->isSuperAdmin()) {
            return RoleEnum::SuperAdmin;
        }

        if ($user->isFoundation()) {
            return RoleEnum::Foundation;
        }

        if ($user->isSchoolAdmin()) {
            return RoleEnum::SchoolAdmin;
        }

        if ($user->isOperator()) {
            return RoleEnum::Staff;
        }

        if ($user->isTeacher()) {
            return RoleEnum::HomeroomTeacher;
        }

        return RoleEnum::tryFrom((string) $user->role) ?? RoleEnum::Staff;
    }

    public function isTeacherScoped(User $user): bool
    {
        return ! $this->dataScope->isWholeSchool($user)
            && $this->dataScope->resolve($user) === DataScope::SCOPE_OWN_CLASSES;
    }

    public function isMultiSchoolAggregate(User $user): bool
    {
        return $user->isFoundation() && ! $user->isSuperAdmin() && $user->school_id === null;
    }

    /**
     * Resolve the active school IDs in scope for the given user.
     *
     * @return array<int>
     */
    public function scopedSchoolIds(User $user): array
    {
        if ($this->isMultiSchoolAggregate($user)) {
            return School::query()
                ->where('is_active', true)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        $schoolId = $this->currentSchool->get() ?? $user->school_id;

        return $schoolId !== null ? [(int) $schoolId] : [];
    }

    public function resolveToday(User $user): CarbonImmutable
    {
        if ($this->isMultiSchoolAggregate($user)) {
            return CarbonImmutable::now(config('app.timezone', 'Asia/Jakarta'));
        }

        return tenant_now();
    }

    /**
     * @return array{
     *     school: School|null,
     *     academic_year: AcademicYear|null,
     *     semester: Semester|null,
     *     today_schedule: Schedule|null,
     *     calendar_day: CalendarDay|null,
     *     active_schools_count: int,
     *     homeroom_classes: array<int, string>,
     *     teaching_class_count: int,
     *     primary_subject_code: string|null
     * }
     */
    public function getWelcomeContext(User $user): array
    {
        $school = $this->isMultiSchoolAggregate($user) ? null : $this->currentSchool->school();
        $today = $this->resolveToday($user);
        $todayDate = $today->toDateString();

        return once(function () use ($user, $school, $today, $todayDate): array {

            $academicYear = null;
            $semester = null;
            $todaySchedule = null;
            $calendarDay = null;

            if ($school !== null) {
                $academicYear = AcademicYear::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->where('is_active', true)
                    ->first();

                if ($academicYear !== null) {
                    $semester = Semester::withoutSchoolScope()
                        ->where('school_id', $school->id)
                        ->where('academic_year_id', $academicYear->id)
                        ->where('is_active', true)
                        ->first();
                }

                $calendarDay = CalendarDay::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->whereDate('date', $todayDate)
                    ->first();

                if ($calendarDay !== null && $calendarDay->custom_schedule_id !== null) {
                    $todaySchedule = Schedule::withoutSchoolScope()
                        ->where('school_id', $school->id)
                        ->find($calendarDay->custom_schedule_id);
                }

                if ($todaySchedule === null) {
                    $todaySchedule = Schedule::withoutSchoolScope()
                        ->where('school_id', $school->id)
                        ->whereNull('grade_id')
                        ->whereNull('class_group_id')
                        ->where('day_of_week', $today->dayOfWeekIso)
                        ->where('is_active', true)
                        ->first();
                }
            }

            $homeroomClasses = [];
            $teachingClassCount = 0;
            $primarySubjectCode = null;

            if ($this->isTeacherScoped($user)) {
                $homeroomIds = $this->dataScope->getHomeroomClassGroupIds($user);
                if ($homeroomIds !== []) {
                    $homeroomClasses = ClassGroup::withoutSchoolScope()
                        ->whereIn('id', $homeroomIds)
                        ->orderBy('name')
                        ->pluck('name')
                        ->all();
                }

                $teachingClassCount = count($this->dataScope->getTeachingClassGroupIds($user));
                $person = $this->dataScope->getPerson($user);
                if ($person !== null) {
                    $primarySubjectCode = TimetableSession::withoutSchoolScope()
                        ->where('teacher_id', $person->id)
                        ->where('is_active', true)
                        ->with('subject:id,unique_code')
                        ->get()
                        ->pluck('subject.unique_code')
                        ->filter()
                        ->first();
                }
            }

            return [
                'school' => $school,
                'academic_year' => $academicYear,
                'semester' => $semester,
                'today_schedule' => $todaySchedule,
                'calendar_day' => $calendarDay,
                'active_schools_count' => School::query()->where('is_active', true)->count(),
                'homeroom_classes' => $homeroomClasses,
                'teaching_class_count' => $teachingClassCount,
                'primary_subject_code' => $primarySubjectCode,
            ];
        });
    }

    /**
     * Whole-school or multi-school aggregate KPI metrics for today.
     *
     * @return array{
     *     total_students: int,
     *     students_present: int,
     *     students_late: int,
     *     students_sick: int,
     *     students_excused: int,
     *     students_absent: int,
     *     students_attended: int,
     *     students_not_scanned: int,
     *     student_rate: float,
     *     total_staff: int,
     *     staff_attended: int,
     *     staff_rate: float,
     *     open_anomalies: int,
     *     open_card_reports: int,
     *     pending_leaves: int,
     *     online_devices: int,
     *     total_devices: int,
     *     active_schools: int,
     *     active_cards: int,
     *     unassigned_stock: int,
     *     students_without_card: int,
     *     sparkline: array<int, int>
     * }
     */
    public function getSchoolStats(User $user): array
    {
        $schoolIds = $this->scopedSchoolIds($user);
        $today = $this->resolveToday($user);
        $todayDate = $today->toDateString();

        if ($schoolIds === []) {
            return $this->emptySchoolStats();
        }

        return once(function () use ($user, $schoolIds, $todayDate): array {
            $shared = $this->getSharedSchoolCounts($schoolIds);

            $totalStudents = $shared['total_students'];
            $studentCounts = $this->countAttendanceStatusesForDate($schoolIds, 'student', $todayDate);
            $studentsAttended = $studentCounts['present'] + $studentCounts['late'];
            $recordedStudents = $studentsAttended + $studentCounts['sick'] + $studentCounts['excused'] + $studentCounts['absent'];
            $studentsNotScanned = max(0, $totalStudents - $recordedStudents);
            $studentRate = $totalStudents > 0 ? round(($studentsAttended / $totalStudents) * 100, 1) : 0.0;

            $totalStaff = $shared['total_staff'];
            $staffPresentCount = DB::table('attendance_days')
                ->whereIn('attendance_days.school_id', $schoolIds)
                ->whereDate('attendance_days.date', $todayDate)
                ->whereIn('attendance_days.status', ['present', 'late'])
                ->join('persons', 'persons.id', '=', 'attendance_days.person_id')
                ->whereIn('persons.type', ['teacher', 'staff'])
                ->where('persons.status', 'active')
                ->whereNull('persons.deleted_at')
                ->count();
            $staffRate = $totalStaff > 0 ? round(($staffPresentCount / $totalStaff) * 100, 1) : 0.0;

            $trend = $this->getAttendanceTrend($user, 7);
            $sparkline = array_map(
                static fn (int $p, int $l): int => $p + $l,
                $trend['present'],
                $trend['late'],
            );

            return [
                'total_students' => $totalStudents,
                'students_present' => $studentCounts['present'],
                'students_late' => $studentCounts['late'],
                'students_sick' => $studentCounts['sick'],
                'students_excused' => $studentCounts['excused'],
                'students_absent' => $studentCounts['absent'],
                'students_attended' => $studentsAttended,
                'students_not_scanned' => $studentsNotScanned,
                'student_rate' => $studentRate,
                'total_staff' => $totalStaff,
                'staff_attended' => $staffPresentCount,
                'staff_rate' => $staffRate,
                'open_anomalies' => $shared['open_anomalies'],
                'open_card_reports' => $shared['open_card_reports'],
                'pending_leaves' => $shared['pending_leaves'],
                'online_devices' => $shared['online_devices'],
                'total_devices' => $shared['total_devices'],
                'active_schools' => count($schoolIds),
                'active_cards' => $shared['active_cards'],
                'unassigned_stock' => $shared['unassigned_stock'],
                'students_without_card' => $shared['students_without_card'],
                'sparkline' => $sparkline,
            ];
        });
    }

    /**
     * Class-scoped KPI metrics for homeroom/subject teachers.
     *
     * @return array{
     *     class_count: int,
     *     homeroom_count: int,
     *     total_students: int,
     *     students_present: int,
     *     students_late: int,
     *     students_sick: int,
     *     students_excused: int,
     *     students_absent: int,
     *     students_attended: int,
     *     students_not_scanned: int,
     *     student_rate: float,
     *     today_sessions: int,
     *     active_subjects: int,
     *     pending_leaves: int,
     *     sparkline: array<int, int>
     * }
     */
    public function getTeacherStats(User $user): array
    {
        $schoolIds = $this->scopedSchoolIds($user);
        $allowedClassGroupIds = $this->dataScope->getAllowedClassGroupIds($user);
        $homeroomCount = count($this->dataScope->getHomeroomClassGroupIds($user));
        $person = $this->dataScope->getPerson($user);
        $today = $this->resolveToday($user);
        $todayDate = $today->toDateString();

        if ($schoolIds === [] || $allowedClassGroupIds === []) {
            return [
                'class_count' => 0,
                'homeroom_count' => $homeroomCount,
                'total_students' => 0,
                'students_present' => 0,
                'students_late' => 0,
                'students_sick' => 0,
                'students_excused' => 0,
                'students_absent' => 0,
                'students_attended' => 0,
                'students_not_scanned' => 0,
                'student_rate' => 0.0,
                'today_sessions' => 0,
                'active_subjects' => 0,
                'pending_leaves' => 0,
                'sparkline' => [0, 0, 0, 0, 0, 0, 0],
            ];
        }

        return once(function () use ($user, $schoolIds, $allowedClassGroupIds, $homeroomCount, $person, $today, $todayDate): array {

            $totalStudents = Person::withoutSchoolScope()
                ->whereIn('school_id', $schoolIds)
                ->where('type', 'student')
                ->where('status', 'active')
                ->whereIn('class_group_id', $allowedClassGroupIds)
                ->count();

            $counts = $this->countAttendanceStatusesForDate($schoolIds, 'student', $todayDate, $allowedClassGroupIds);
            $attended = $counts['present'] + $counts['late'];
            $recorded = $attended + $counts['sick'] + $counts['excused'] + $counts['absent'];
            $notScanned = max(0, $totalStudents - $recorded);
            $rate = $totalStudents > 0 ? round(($attended / $totalStudents) * 100, 1) : 0.0;

            $todaySessions = $this->dataScope->scopeTimetableSessions(
                TimetableSession::withoutSchoolScope()->whereIn('school_id', $schoolIds)->where('is_active', true),
                $user
            )->where('day_of_week', $today->dayOfWeekIso)->count();

            $activeSubjects = $person !== null
                ? TimetableSession::withoutSchoolScope()
                    ->whereIn('school_id', $schoolIds)
                    ->where('teacher_id', $person->id)
                    ->where('is_active', true)
                    ->distinct('subject_id')
                    ->count('subject_id')
                : 0;

            $pendingLeaves = $this->dataScope->scopeLeaveRequests(
                LeaveRequest::withoutSchoolScope()->whereIn('school_id', $schoolIds)->where('status', 'pending'),
                $user
            )->count();

            $trend = $this->getAttendanceTrend($user, 7);
            $sparkline = array_map(
                static fn (int $p, int $l): int => $p + $l,
                $trend['present'],
                $trend['late'],
            );

            return [
                'class_count' => count($allowedClassGroupIds),
                'homeroom_count' => $homeroomCount,
                'total_students' => $totalStudents,
                'students_present' => $counts['present'],
                'students_late' => $counts['late'],
                'students_sick' => $counts['sick'],
                'students_excused' => $counts['excused'],
                'students_absent' => $counts['absent'],
                'students_attended' => $attended,
                'students_not_scanned' => $notScanned,
                'student_rate' => $rate,
                'today_sessions' => $todaySessions,
                'active_subjects' => $activeSubjects,
                'pending_leaves' => $pendingLeaves,
                'sparkline' => $sparkline,
            ];
        });
    }

    /**
     * Multi-day student attendance trend series for ChartWidget.
     *
     * @return array{labels: array<int, string>, present: array<int, int>, late: array<int, int>, absent_leave: array<int, int>}
     */
    public function getAttendanceTrend(User $user, int $days = 7): array
    {
        $days = max(1, min(30, $days));
        $schoolIds = $this->scopedSchoolIds($user);
        $classGroupIds = $this->isTeacherScoped($user)
            ? $this->dataScope->getAllowedClassGroupIds($user)
            : null;

        $today = $this->resolveToday($user)->startOfDay();
        $locale = app()->getLocale();

        return once(function () use ($days, $schoolIds, $classGroupIds, $today, $locale): array {
            $startDate = $today->subDays($days - 1);

            $dateKeys = [];
            $labels = [];
            for ($i = 0; $i < $days; $i++) {
                $d = $startDate->addDays($i);
                $dateKeys[] = $d->toDateString();
                $localized = $d->locale($locale);
                $labels[] = $localized instanceof CarbonImmutable
                    ? $localized->translatedFormat('d M')
                    : $d->translatedFormat('d M');
            }

            if ($schoolIds === [] || ($classGroupIds !== null && $classGroupIds === [])) {
                $zeros = array_fill(0, $days, 0);

                return [
                    'labels' => $labels,
                    'present' => $zeros,
                    'late' => $zeros,
                    'absent_leave' => $zeros,
                ];
            }

            $query = DB::table('attendance_days')
                ->whereIn('attendance_days.school_id', $schoolIds)
                ->whereBetween('attendance_days.date', [$startDate->toDateString(), $today->toDateString()])
                ->join('persons', 'persons.id', '=', 'attendance_days.person_id')
                ->where('persons.type', 'student')
                ->where('persons.status', 'active')
                ->whereNull('persons.deleted_at');

            if ($classGroupIds !== null) {
                $query->whereIn('persons.class_group_id', $classGroupIds);
            }

            $rows = $query->select([
                DB::raw('DATE(attendance_days.date) as day_key'),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'present' THEN 1 ELSE 0 END) as present_count"),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'late' THEN 1 ELSE 0 END) as late_count"),
                DB::raw("SUM(CASE WHEN attendance_days.status IN ('absent', 'sick', 'excused') THEN 1 ELSE 0 END) as absent_leave_count"),
            ])
                ->groupBy(DB::raw('DATE(attendance_days.date)'))
                ->get()
                ->keyBy('day_key');

            $present = [];
            $late = [];
            $absentLeave = [];

            foreach ($dateKeys as $dateKey) {
                $row = $rows->get($dateKey);
                $present[] = $row ? (int) $row->present_count : 0;
                $late[] = $row ? (int) $row->late_count : 0;
                $absentLeave[] = $row ? (int) $row->absent_leave_count : 0;
            }

            return [
                'labels' => $labels,
                'present' => $present,
                'late' => $late,
                'absent_leave' => $absentLeave,
            ];
        });
    }

    /**
     * Today's student attendance status breakdown for Doughnut ChartWidget.
     *
     * @return array{present: int, late: int, sick: int, excused: int, absent: int, not_scanned: int}
     */
    public function getTodayBreakdown(User $user): array
    {
        if ($this->isTeacherScoped($user)) {
            $stats = $this->getTeacherStats($user);
        } else {
            $stats = $this->getSchoolStats($user);
        }

        return [
            'present' => $stats['students_present'],
            'late' => $stats['students_late'],
            'sick' => $stats['students_sick'],
            'excused' => $stats['students_excused'],
            'absent' => $stats['students_absent'],
            'not_scanned' => $stats['students_not_scanned'],
        ];
    }

    /**
     * Operations & device health summary for school/staff/foundation/super_admin.
     *
     * @return array{
     *     open_anomalies: int,
     *     open_card_reports: int,
     *     unassigned_scans: int,
     *     students_without_card: int,
     *     pending_leaves: int,
     *     scheduled_announcements: int,
     *     devices: Collection<int, Device>
     * }
     */
    public function getOperationsHealth(User $user): array
    {
        $schoolIds = $this->scopedSchoolIds($user);

        if ($schoolIds === []) {
            return [
                'open_anomalies' => 0,
                'open_card_reports' => 0,
                'unassigned_scans' => 0,
                'students_without_card' => 0,
                'pending_leaves' => 0,
                'scheduled_announcements' => 0,
                'devices' => collect(),
            ];
        }

        return once(function () use ($schoolIds): array {
            $shared = $this->getSharedSchoolCounts($schoolIds);

            $unassignedScans = AttendanceEvent::withoutSchoolScope()
                ->whereIn('school_id', $schoolIds)
                ->where('status', 'rejected')
                ->whereIn('reject_reason', ['unrecognized_credential', 'card_unassigned'])
                ->distinct('credential_hash')
                ->count('credential_hash');

            $scheduledAnnouncements = Announcement::withoutSchoolScope()
                ->whereIn('school_id', $schoolIds)
                ->whereIn('status', ['draft', 'scheduled'])
                ->count();

            $devices = Device::withoutSchoolScope()
                ->whereIn('school_id', $schoolIds)
                ->orderByRaw("CASE status WHEN 'offline' THEN 0 WHEN 'maintenance' THEN 1 ELSE 2 END")
                ->orderByDesc('last_heartbeat_at')
                ->limit(6)
                ->get();

            return [
                'open_anomalies' => $shared['open_anomalies'],
                'open_card_reports' => $shared['open_card_reports'],
                'unassigned_scans' => $unassignedScans,
                'students_without_card' => $shared['students_without_card'],
                'pending_leaves' => $shared['pending_leaves'],
                'scheduled_announcements' => $scheduledAnnouncements,
                'devices' => $devices,
            ];
        });
    }

    /**
     * Batch-compute summary metrics for multiple schools using grouped queries.
     *
     * @param  Collection<int, School>  $schools
     * @return array<int, array{
     *     active_students: int,
     *     attended_today: int,
     *     late_today: int,
     *     rate_today: float,
     *     online_devices: int,
     *     total_devices: int,
     *     open_anomalies: int
     * }>
     */
    public function getMultiSchoolSummaries(Collection $schools): array
    {
        if ($schools->isEmpty()) {
            return [];
        }

        $schoolIds = $schools->pluck('id')->map(fn ($id): int => (int) $id)->all();

        return once(function () use ($schools, $schoolIds): array {

            $studentCounts = DB::table('persons')
                ->whereIn('school_id', $schoolIds)
                ->where('type', 'student')
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->select(['school_id', DB::raw('COUNT(*) as total')])
                ->groupBy('school_id')
                ->pluck('total', 'school_id');

            $deviceCounts = DB::table('devices')
                ->whereIn('school_id', $schoolIds)
                ->whereNull('deleted_at')
                ->select([
                    'school_id',
                    DB::raw('COUNT(*) as total'),
                    DB::raw("SUM(CASE WHEN status = 'online' THEN 1 ELSE 0 END) as online_total"),
                ])
                ->groupBy('school_id')
                ->get()
                ->keyBy('school_id');

            $anomalyCounts = DB::table('anomalies')
                ->whereIn('school_id', $schoolIds)
                ->whereIn('status', ['pending', 'investigating'])
                ->select(['school_id', DB::raw('COUNT(*) as total')])
                ->groupBy('school_id')
                ->pluck('total', 'school_id');

            $todayBySchool = [];
            foreach ($schools as $school) {
                $todayBySchool[(int) $school->id] = CarbonImmutable::now(
                    $school->timezone ?: config('app.timezone', 'Asia/Jakarta')
                )->toDateString();
            }

            $uniqueDates = array_values(array_unique(array_values($todayBySchool)));

            $attendanceRows = DB::table('attendance_days')
                ->whereIn('attendance_days.school_id', $schoolIds)
                ->whereIn(DB::raw('DATE(attendance_days.date)'), $uniqueDates)
                ->whereIn('attendance_days.status', ['present', 'late'])
                ->join('persons', 'persons.id', '=', 'attendance_days.person_id')
                ->where('persons.type', 'student')
                ->where('persons.status', 'active')
                ->whereNull('persons.deleted_at')
                ->select([
                    'attendance_days.school_id',
                    DB::raw('DATE(attendance_days.date) as day_key'),
                    DB::raw('COUNT(*) as attended_total'),
                    DB::raw("SUM(CASE WHEN attendance_days.status = 'late' THEN 1 ELSE 0 END) as late_total"),
                ])
                ->groupBy('attendance_days.school_id', DB::raw('DATE(attendance_days.date)'))
                ->get();

            $attendanceMap = [];
            foreach ($attendanceRows as $row) {
                $attendanceMap[(int) $row->school_id.'|'.$row->day_key] = $row;
            }

            $summaries = [];
            foreach ($schools as $school) {
                $sid = (int) $school->id;
                $activeStudents = (int) ($studentCounts[$sid] ?? 0);
                $attRow = $attendanceMap[$sid.'|'.$todayBySchool[$sid]] ?? null;
                $attended = $attRow ? (int) $attRow->attended_total : 0;
                $late = $attRow ? (int) $attRow->late_total : 0;
                $rate = $activeStudents > 0 ? round(($attended / $activeStudents) * 100, 1) : 0.0;
                $devRow = $deviceCounts->get($sid);

                $summaries[$sid] = [
                    'active_students' => $activeStudents,
                    'attended_today' => $attended,
                    'late_today' => $late,
                    'rate_today' => $rate,
                    'online_devices' => $devRow ? (int) $devRow->online_total : 0,
                    'total_devices' => $devRow ? (int) $devRow->total : 0,
                    'open_anomalies' => (int) ($anomalyCounts[$sid] ?? 0),
                ];
            }

            return $summaries;
        });
    }

    /**
     * @param  array<int>  $schoolIds
     * @return array{
     *     total_students: int,
     *     total_staff: int,
     *     active_cards: int,
     *     unassigned_stock: int,
     *     total_devices: int,
     *     online_devices: int,
     *     open_anomalies: int,
     *     open_card_reports: int,
     *     pending_leaves: int,
     *     students_without_card: int
     * }
     */
    private function getSharedSchoolCounts(array $schoolIds): array
    {
        return once(function () use ($schoolIds): array {

            $personCounts = DB::table('persons')
                ->whereIn('school_id', $schoolIds)
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->select([
                    DB::raw("SUM(CASE WHEN type = 'student' THEN 1 ELSE 0 END) as student_total"),
                    DB::raw("SUM(CASE WHEN type IN ('teacher', 'staff') THEN 1 ELSE 0 END) as staff_total"),
                ])
                ->first();

            $cardCounts = DB::table('identifiers')
                ->whereIn('school_id', $schoolIds)
                ->where('type', 'rfid_card')
                ->whereNull('deleted_at')
                ->select([
                    DB::raw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_total"),
                    DB::raw("SUM(CASE WHEN status = 'unassigned' THEN 1 ELSE 0 END) as unassigned_total"),
                ])
                ->first();

            $deviceCounts = DB::table('devices')
                ->whereIn('school_id', $schoolIds)
                ->whereNull('deleted_at')
                ->select([
                    DB::raw('COUNT(*) as total'),
                    DB::raw("SUM(CASE WHEN status = 'online' THEN 1 ELSE 0 END) as online_total"),
                ])
                ->first();

            $openAnomalies = Anomaly::withoutSchoolScope()
                ->whereIn('school_id', $schoolIds)
                ->whereIn('status', ['pending', 'investigating'])
                ->count();

            $openCardReports = CardReport::withoutSchoolScope()
                ->whereIn('school_id', $schoolIds)
                ->where('status', 'open')
                ->count();

            $pendingLeaves = LeaveRequest::withoutSchoolScope()
                ->whereIn('school_id', $schoolIds)
                ->where('status', 'pending')
                ->count();

            $studentsWithoutCard = Person::withoutSchoolScope()
                ->whereIn('school_id', $schoolIds)
                ->where('type', 'student')
                ->where('status', 'active')
                ->whereDoesntHave('activeCard')
                ->count();

            return [
                'total_students' => (int) ($personCounts->student_total ?? 0),
                'total_staff' => (int) ($personCounts->staff_total ?? 0),
                'active_cards' => (int) ($cardCounts->active_total ?? 0),
                'unassigned_stock' => (int) ($cardCounts->unassigned_total ?? 0),
                'total_devices' => (int) ($deviceCounts->total ?? 0),
                'online_devices' => (int) ($deviceCounts->online_total ?? 0),
                'open_anomalies' => $openAnomalies,
                'open_card_reports' => $openCardReports,
                'pending_leaves' => $pendingLeaves,
                'students_without_card' => $studentsWithoutCard,
            ];
        });
    }

    /**
     * Per-school summary metrics for MultiSchoolOverviewTableWidget.
     *
     * @return array{
     *     active_students: int,
     *     attended_today: int,
     *     late_today: int,
     *     rate_today: float,
     *     online_devices: int,
     *     total_devices: int,
     *     open_anomalies: int
     * }
     */
    public function getPerSchoolSummary(School $school): array
    {
        $today = CarbonImmutable::now($school->timezone ?: config('app.timezone', 'Asia/Jakarta'))->toDateString();

        $activeStudents = Person::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('type', 'student')
            ->where('status', 'active')
            ->count();

        $counts = $this->countAttendanceStatusesForDate([$school->id], 'student', $today);
        $attended = $counts['present'] + $counts['late'];
        $rate = $activeStudents > 0 ? round(($attended / $activeStudents) * 100, 1) : 0.0;

        $totalDevices = Device::withoutSchoolScope()->where('school_id', $school->id)->count();
        $onlineDevices = Device::withoutSchoolScope()->where('school_id', $school->id)->where('status', 'online')->count();
        $openAnomalies = Anomaly::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->whereIn('status', ['pending', 'investigating'])
            ->count();

        return [
            'active_students' => $activeStudents,
            'attended_today' => $attended,
            'late_today' => $counts['late'],
            'rate_today' => $rate,
            'online_devices' => $onlineDevices,
            'total_devices' => $totalDevices,
            'open_anomalies' => $openAnomalies,
        ];
    }

    /**
     * @param  array<int>  $schoolIds
     * @param  array<int>|null  $classGroupIds
     * @return array{present: int, late: int, sick: int, excused: int, absent: int}
     */
    private function countAttendanceStatusesForDate(
        array $schoolIds,
        string $personType,
        string $date,
        ?array $classGroupIds = null
    ): array {
        $query = DB::table('attendance_days')
            ->whereIn('attendance_days.school_id', $schoolIds)
            ->whereDate('attendance_days.date', $date)
            ->join('persons', 'persons.id', '=', 'attendance_days.person_id')
            ->where('persons.type', $personType)
            ->where('persons.status', 'active')
            ->whereNull('persons.deleted_at');

        if ($classGroupIds !== null) {
            $query->whereIn('persons.class_group_id', $classGroupIds);
        }

        $row = $query->select([
            DB::raw("SUM(CASE WHEN attendance_days.status = 'present' THEN 1 ELSE 0 END) as present_count"),
            DB::raw("SUM(CASE WHEN attendance_days.status = 'late' THEN 1 ELSE 0 END) as late_count"),
            DB::raw("SUM(CASE WHEN attendance_days.status = 'sick' THEN 1 ELSE 0 END) as sick_count"),
            DB::raw("SUM(CASE WHEN attendance_days.status = 'excused' THEN 1 ELSE 0 END) as excused_count"),
            DB::raw("SUM(CASE WHEN attendance_days.status = 'absent' THEN 1 ELSE 0 END) as absent_count"),
        ])->first();

        return [
            'present' => (int) ($row->present_count ?? 0),
            'late' => (int) ($row->late_count ?? 0),
            'sick' => (int) ($row->sick_count ?? 0),
            'excused' => (int) ($row->excused_count ?? 0),
            'absent' => (int) ($row->absent_count ?? 0),
        ];
    }

    /**
     * @return array{
     *     total_students: int,
     *     students_present: int,
     *     students_late: int,
     *     students_sick: int,
     *     students_excused: int,
     *     students_absent: int,
     *     students_attended: int,
     *     students_not_scanned: int,
     *     student_rate: float,
     *     total_staff: int,
     *     staff_attended: int,
     *     staff_rate: float,
     *     open_anomalies: int,
     *     open_card_reports: int,
     *     pending_leaves: int,
     *     online_devices: int,
     *     total_devices: int,
     *     active_schools: int,
     *     active_cards: int,
     *     unassigned_stock: int,
     *     students_without_card: int,
     *     sparkline: array<int, int>
     * }
     */
    private function emptySchoolStats(): array
    {
        return [
            'total_students' => 0,
            'students_present' => 0,
            'students_late' => 0,
            'students_sick' => 0,
            'students_excused' => 0,
            'students_absent' => 0,
            'students_attended' => 0,
            'students_not_scanned' => 0,
            'student_rate' => 0.0,
            'total_staff' => 0,
            'staff_attended' => 0,
            'staff_rate' => 0.0,
            'open_anomalies' => 0,
            'open_card_reports' => 0,
            'pending_leaves' => 0,
            'online_devices' => 0,
            'total_devices' => 0,
            'active_schools' => 0,
            'active_cards' => 0,
            'unassigned_stock' => 0,
            'students_without_card' => 0,
            'sparkline' => [0, 0, 0, 0, 0, 0, 0],
        ];
    }

    /**
     * Expose scoped student query for widgets needing student lists.
     *
     * @return Builder<Person>
     */
    public function scopedActiveStudentsQuery(User $user): Builder
    {
        $schoolIds = $this->scopedSchoolIds($user);

        $query = Person::withoutSchoolScope()
            ->whereIn('school_id', $schoolIds === [] ? [0] : $schoolIds)
            ->where('type', 'student')
            ->where('status', 'active');

        if ($this->isTeacherScoped($user)) {
            $classGroupIds = $this->dataScope->getAllowedClassGroupIds($user);
            if ($classGroupIds === []) {
                return $query->whereRaw('1 = 0');
            }

            $query->whereIn('class_group_id', $classGroupIds);
        }

        return $query;
    }
}
