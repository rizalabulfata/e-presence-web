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
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffAttendanceReport extends Page
{
    use HasPageShield;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBriefcase;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.attendance');
    }

    protected static ?string $navigationLabel = 'Presensi Guru & Staf';

    protected static ?string $title = 'Laporan Presensi Guru & Staf';

    public function getSubheading(): ?string
    {
        return 'Pantau rekapitulasi kehadiran tenaga pendidik (guru) dan tenaga kependidikan (staf tata usaha/karyawan), daftar izin/sakit, dan log presensi harian.';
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

        $query = AttendanceDay::withoutSchoolScope()
            ->where('attendance_days.school_id', $schoolId)
            ->whereBetween('attendance_days.date', [$this->filterDateFrom, $this->filterDateTo])
            ->join('persons', 'persons.id', '=', 'attendance_days.person_id')
            ->where('persons.status', 'active');

        if ($this->filterRole === 'teacher') {
            $query->where('persons.type', 'teacher');
        } elseif ($this->filterRole === 'staff') {
            $query->where('persons.type', 'staff');
        } else {
            $query->whereIn('persons.type', ['teacher', 'staff']);
        }

        $totalRecords = (clone $query)->count();
        $presentCount = (clone $query)->where('attendance_days.status', 'present')->count();
        $lateCount = (clone $query)->where('attendance_days.status', 'late')->count();
        $sickCount = (clone $query)->where('attendance_days.status', 'sick')->count();
        $excusedCount = (clone $query)->where('attendance_days.status', 'excused')->count();
        $absentCount = (clone $query)->where('attendance_days.status', 'absent')->count();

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
