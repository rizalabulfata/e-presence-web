<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Subject;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\SessionAttendance;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentAttendanceReport extends Page
{
    use HasPageShield;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.attendance');
    }

    public static function getNavigationLabel(): string
    {
        return __('attendance.reports.student_nav');
    }

    public function getTitle(): string
    {
        return __('attendance.reports.student_title');
    }

    public function getSubheading(): ?string
    {
        return __('attendance.reports.student_subheading');
    }

    protected string $view = 'filament.pages.student-attendance-report';

    protected static ?int $navigationSort = 6;

    public string $activeTab = 'summary'; // summary, daily_log, class_recap, subject_attendance, absent_list

    public string $exportLocale = 'id';

    public ?int $filterClassGroupId = null;

    public ?int $filterSubjectId = null;

    public string $filterDateFrom = '';

    public string $filterDateTo = '';

    public string $filterStatus = 'all'; // all, present, late, excused, sick, absent

    public function mount(): void
    {
        $this->filterDateFrom = now()->startOfMonth()->toDateString();
        $this->filterDateTo = now()->toDateString();
        $this->exportLocale = app()->getLocale() ?: 'id';
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    /**
     * @return Collection<int, ClassGroup>
     */
    public function getClassGroupsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        return ClassGroup::where('school_id', $schoolId)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Subject>
     */
    public function getSubjectsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        return Subject::where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Metrics summary for current filter range
     *
     * @return array<string, int|float>
     */
    public function getMetricsProperty(): array
    {
        $schoolId = app(CurrentSchool::class)->get();
        $classGroupId = $this->filterClassGroupId;
        $from = $this->filterDateFrom;
        $to = $this->filterDateTo;

        return once(function () use ($schoolId, $classGroupId, $from, $to): array {
            $query = DB::table('attendance_days')
                ->where('attendance_days.school_id', $schoolId)
                ->whereBetween('attendance_days.date', [$from, $to])
                ->join('persons', 'persons.id', '=', 'attendance_days.person_id')
                ->where('persons.status', 'active')
                ->where('persons.type', 'student')
                ->whereNull('persons.deleted_at');

            if ($classGroupId) {
                $query->where('persons.class_group_id', $classGroupId);
            }

            $row = $query->select([
                DB::raw('COUNT(*) as total_count'),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'present' THEN 1 ELSE 0 END) as present_count"),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'late' THEN 1 ELSE 0 END) as late_count"),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'sick' THEN 1 ELSE 0 END) as sick_count"),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'excused' THEN 1 ELSE 0 END) as excused_count"),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'absent' THEN 1 ELSE 0 END) as absent_count"),
            ])->first();

            $totalRecords = (int) ($row->total_count ?? 0);
            $presentCount = (int) ($row->present_count ?? 0);
            $lateCount = (int) ($row->late_count ?? 0);
            $sickCount = (int) ($row->sick_count ?? 0);
            $excusedCount = (int) ($row->excused_count ?? 0);
            $absentCount = (int) ($row->absent_count ?? 0);

            $attendanceRate = $totalRecords > 0
                ? round((($presentCount + $lateCount) / $totalRecords) * 100, 1)
                : 0;

            return [
                'total' => $totalRecords,
                'present' => $presentCount,
                'late' => $lateCount,
                'sick' => $sickCount,
                'excused' => $excusedCount,
                'absent' => $absentCount,
                'rate' => $attendanceRate,
            ];
        });
    }

    /**
     * Detailed daily logs
     */
    public function getDailyLogsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        $query = AttendanceDay::withoutSchoolScope()
            ->where('attendance_days.school_id', $schoolId)
            ->whereBetween('attendance_days.date', [$this->filterDateFrom, $this->filterDateTo])
            ->join('persons', 'persons.id', '=', 'attendance_days.person_id')
            ->where('persons.type', 'student')
            ->select('attendance_days.*')
            ->with(['person.classGroup']);

        if ($this->filterClassGroupId) {
            $query->where('persons.class_group_id', $this->filterClassGroupId);
        }

        if ($this->filterStatus !== 'all') {
            $query->where('attendance_days.status', $this->filterStatus);
        }

        return $query->orderByDesc('attendance_days.date')
            ->orderBy('persons.name')
            ->limit(200)
            ->get();
    }

    /**
     * Subject-level session attendance logs (/scan/{code} and teacher roll-call)
     */
    public function getSubjectLogsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        $query = SessionAttendance::withoutSchoolScope()
            ->where('session_attendances.school_id', $schoolId)
            ->whereDate('session_attendances.date', '>=', $this->filterDateFrom)
            ->whereDate('session_attendances.date', '<=', $this->filterDateTo)
            ->join('timetable_sessions', 'timetable_sessions.id', '=', 'session_attendances.timetable_session_id')
            ->join('persons', 'persons.id', '=', 'session_attendances.person_id')
            ->where('persons.type', 'student')
            ->select('session_attendances.*')
            ->with(['session.subject', 'session.classGroup', 'session.teacher', 'person.classGroup', 'substituteTeacher']);

        if ($this->filterClassGroupId) {
            $query->where('timetable_sessions.class_group_id', $this->filterClassGroupId);
        }

        if ($this->filterSubjectId) {
            $query->where('timetable_sessions.subject_id', $this->filterSubjectId);
        }

        if ($this->filterStatus !== 'all') {
            $query->where('session_attendances.status', $this->filterStatus);
        }

        return $query->orderByDesc('session_attendances.date')
            ->orderBy('timetable_sessions.start_time')
            ->orderBy('persons.name')
            ->limit(200)
            ->get();
    }

    /**
     * Class Recap statistics
     */
    public function getClassRecapProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        $query = DB::table('attendance_days')
            ->join('persons', 'persons.id', '=', 'attendance_days.person_id')
            ->join('class_groups', 'class_groups.id', '=', 'persons.class_group_id')
            ->where('attendance_days.school_id', $schoolId)
            ->where('persons.type', 'student')
            ->whereBetween('attendance_days.date', [$this->filterDateFrom, $this->filterDateTo])
            ->select(
                'class_groups.name as class_name',
                DB::raw('COUNT(attendance_days.id) as total_records'),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'present' THEN 1 ELSE 0 END) as present_count"),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'late' THEN 1 ELSE 0 END) as late_count"),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'sick' THEN 1 ELSE 0 END) as sick_count"),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'excused' THEN 1 ELSE 0 END) as excused_count"),
                DB::raw("SUM(CASE WHEN attendance_days.status = 'absent' THEN 1 ELSE 0 END) as absent_count")
            )
            ->groupBy('class_groups.id', 'class_groups.name');

        if ($this->filterClassGroupId) {
            $query->where('class_groups.id', $this->filterClassGroupId);
        }

        return $query->get()
            ->map(function ($row) {
                $total = (int) $row->total_records;
                $present = (int) $row->present_count;
                $late = (int) $row->late_count;
                $rate = $total > 0 ? round((($present + $late) / $total) * 100, 1) : 0;

                return (object) [
                    'class_name' => $row->class_name,
                    'total_students' => $total,
                    'present' => $present,
                    'late' => $late,
                    'sick' => (int) $row->sick_count,
                    'excused' => (int) $row->excused_count,
                    'absent' => (int) $row->absent_count,
                    'rate' => $rate,
                ];
            })
            ->sortByDesc('rate')
            ->values();
    }

    /**
     * Absent list (sick, excused, absent)
     */
    public function getAbsentListProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        $query = AttendanceDay::withoutSchoolScope()
            ->where('attendance_days.school_id', $schoolId)
            ->whereBetween('attendance_days.date', [$this->filterDateFrom, $this->filterDateTo])
            ->whereIn('attendance_days.status', ['sick', 'excused', 'absent'])
            ->join('persons', 'persons.id', '=', 'attendance_days.person_id')
            ->where('persons.type', 'student')
            ->select('attendance_days.*')
            ->with(['person.classGroup']);

        if ($this->filterClassGroupId) {
            $query->where('persons.class_group_id', $this->filterClassGroupId);
        }

        return $query->orderByDesc('attendance_days.date')
            ->orderBy('persons.name')
            ->limit(200)
            ->get();
    }

    public function exportCsv(?string $locale = null): StreamedResponse
    {
        $tab = $this->activeTab;
        $loc = in_array($locale, ['id', 'en'], true) ? $locale : ($this->exportLocale ?: app()->getLocale() ?: 'id');
        $filename = "laporan-presensi-siswa-{$tab}-{$loc}-".now()->format('YmdHis').'.csv';

        return response()->streamDownload(function () use ($tab, $loc) {
            $handle = fopen('php://output', 'w');

            if ($tab === 'class_recap') {
                fputcsv($handle, [
                    $loc === 'id' ? 'Nama Kelas' : 'Class Name',
                    $loc === 'id' ? 'Total Catatan' : 'Total Records',
                    $loc === 'id' ? 'Hadir' : 'Present',
                    $loc === 'id' ? 'Terlambat' : 'Late',
                    $loc === 'id' ? 'Sakit' : 'Sick',
                    $loc === 'id' ? 'Izin' : 'Excused',
                    $loc === 'id' ? 'Alpa' : 'Absent',
                    $loc === 'id' ? 'Persentase Kehadiran (%)' : 'Attendance Rate (%)',
                ]);

                foreach ($this->class_recap as $row) {
                    fputcsv($handle, [
                        $row->class_name,
                        $row->total_students,
                        $row->present,
                        $row->late,
                        $row->sick,
                        $row->excused,
                        $row->absent,
                        $row->rate.'%',
                    ]);
                }
            } elseif ($tab === 'subject_attendance') {
                fputcsv($handle, [
                    $loc === 'id' ? 'Tanggal' : 'Date',
                    $loc === 'id' ? 'Mata Pelajaran' : 'Subject',
                    $loc === 'id' ? 'Kelas' : 'Class',
                    $loc === 'id' ? 'Jam Sesi' : 'Session Time',
                    $loc === 'id' ? 'Nama Siswa' : 'Student Name',
                    $loc === 'id' ? 'NIS' : 'NIS',
                    $loc === 'id' ? 'Pengajar' : 'Teacher',
                    $loc === 'id' ? 'Status' : 'Status',
                    $loc === 'id' ? 'Sumber' : 'Source',
                    $loc === 'id' ? 'Catatan' : 'Notes',
                ]);

                $statusLabels = [
                    'present' => $loc === 'id' ? 'Hadir' : 'Present',
                    'late' => $loc === 'id' ? 'Terlambat' : 'Late',
                    'sick' => $loc === 'id' ? 'Sakit' : 'Sick',
                    'excused' => $loc === 'id' ? 'Izin' : 'Excused',
                    'absent' => $loc === 'id' ? 'Alpa' : 'Absent',
                ];

                foreach ($this->subject_logs as $log) {
                    $sessionTime = $log->session
                        ? substr((string) $log->session->start_time, 0, 5).' - '.substr((string) $log->session->end_time, 0, 5)
                        : '-';
                    $teacherName = $log->substituteTeacher?->name ?? $log->session?->teacher?->name ?? '-';

                    fputcsv($handle, [
                        $log->date ? Carbon::parse($log->date)->format('Y-m-d') : '-',
                        $log->session?->subject?->name ?? '-',
                        $log->session?->classGroup?->name ?? $log->person?->classGroup?->name ?? '-',
                        $sessionTime,
                        $log->person?->name ?? '-',
                        $log->person?->identifier_number ?? '-',
                        $teacherName,
                        $statusLabels[$log->status] ?? $log->status,
                        $log->source ?? '-',
                        $log->remarks ?? '-',
                    ]);
                }
            } else {
                fputcsv($handle, [
                    $loc === 'id' ? 'Tanggal' : 'Date',
                    $loc === 'id' ? 'Nama Siswa' : 'Student Name',
                    $loc === 'id' ? 'NIS' : 'NIS',
                    $loc === 'id' ? 'Kelas' : 'Class',
                    $loc === 'id' ? 'Status' : 'Status',
                    $loc === 'id' ? 'Jam Masuk' : 'In Time',
                    $loc === 'id' ? 'Jam Pulang' : 'Out Time',
                    $loc === 'id' ? 'Menit Telat' : 'Late Minutes',
                    $loc === 'id' ? 'Menit Pulang Cepat' : 'Early Departure Minutes',
                    $loc === 'id' ? 'Catatan' : 'Notes',
                ]);

                $records = ($tab === 'absent_list') ? $this->absent_list : $this->daily_logs;

                $statusLabels = [
                    'present' => $loc === 'id' ? 'Hadir' : 'Present',
                    'late' => $loc === 'id' ? 'Terlambat' : 'Late',
                    'sick' => $loc === 'id' ? 'Sakit' : 'Sick',
                    'excused' => $loc === 'id' ? 'Izin' : 'Excused',
                    'absent' => $loc === 'id' ? 'Alpa' : 'Absent',
                ];

                foreach ($records as $log) {
                    fputcsv($handle, [
                        $log->date ? Carbon::parse($log->date)->format('Y-m-d') : '-',
                        $log->person?->name ?? '-',
                        $log->person?->identifier_number ?? '-',
                        $log->person?->classGroup?->name ?? '-',
                        $statusLabels[$log->status] ?? $log->status,
                        $log->in_time ? Carbon::parse($log->in_time)->format('H:i:s') : '-',
                        $log->out_time ? Carbon::parse($log->out_time)->format('H:i:s') : '-',
                        $log->late_minutes ?? 0,
                        $log->early_departure_minutes ?? 0,
                        $log->notes ?? '-',
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
