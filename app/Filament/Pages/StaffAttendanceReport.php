<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffAttendanceReport extends Page
{
    use HasPageShield;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBriefcase;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.attendance');
    }

    public static function getNavigationLabel(): string
    {
        return __('attendance.reports.staff_nav');
    }

    public function getTitle(): string
    {
        return __('attendance.reports.staff_title');
    }

    public function getSubheading(): ?string
    {
        return __('attendance.reports.staff_subheading');
    }

    protected string $view = 'filament.pages.staff-attendance-report';

    protected static ?int $navigationSort = 7;

    public string $activeTab = 'summary'; // summary, daily_log, absent_list

    public string $exportLocale = 'id';

    public string $filterRole = 'all_staff'; // all_staff, teacher, staff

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
     * Metrics summary for current filter range
     *
     * @return array<string, int|float>
     */
    public function getMetricsProperty(): array
    {
        $schoolId = app(CurrentSchool::class)->get();
        $role = $this->filterRole;
        $from = $this->filterDateFrom;
        $to = $this->filterDateTo;

        return once(function () use ($schoolId, $role, $from, $to): array {
            $query = DB::table('attendance_days')
                ->where('attendance_days.school_id', $schoolId)
                ->whereBetween('attendance_days.date', [$from, $to])
                ->join('persons', 'persons.id', '=', 'attendance_days.person_id')
                ->where('persons.status', 'active')
                ->whereNull('persons.deleted_at');

            if ($role === 'teacher') {
                $query->where('persons.type', 'teacher');
            } elseif ($role === 'staff') {
                $query->where('persons.type', 'staff');
            } else {
                $query->whereIn('persons.type', ['teacher', 'staff']);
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
            ->select('attendance_days.*')
            ->with(['person']);

        if ($this->filterRole === 'teacher') {
            $query->where('persons.type', 'teacher');
        } elseif ($this->filterRole === 'staff') {
            $query->where('persons.type', 'staff');
        } else {
            $query->whereIn('persons.type', ['teacher', 'staff']);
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
            ->select('attendance_days.*')
            ->with(['person']);

        if ($this->filterRole === 'teacher') {
            $query->where('persons.type', 'teacher');
        } elseif ($this->filterRole === 'staff') {
            $query->where('persons.type', 'staff');
        } else {
            $query->whereIn('persons.type', ['teacher', 'staff']);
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
        $filename = "laporan-presensi-guru-staf-{$tab}-{$loc}-".now()->format('YmdHis').'.csv';

        return response()->streamDownload(function () use ($tab, $loc) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                $loc === 'id' ? 'Tanggal' : 'Date',
                $loc === 'id' ? 'Nama Pegawai' : 'Name',
                $loc === 'id' ? 'NIP / ID' : 'NIP / ID',
                $loc === 'id' ? 'Kategori' : 'Category',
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
                    $log->person?->type === 'teacher' ? ($loc === 'id' ? 'Guru' : 'Teacher') : ($loc === 'id' ? 'Staf TU' : 'Staff'),
                    $statusLabels[$log->status] ?? $log->status,
                    $log->in_time ? Carbon::parse($log->in_time)->format('H:i:s') : '-',
                    $log->out_time ? Carbon::parse($log->out_time)->format('H:i:s') : '-',
                    $log->late_minutes ?? 0,
                    $log->early_departure_minutes ?? 0,
                    $log->notes ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
