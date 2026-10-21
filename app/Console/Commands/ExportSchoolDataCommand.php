<?php

namespace App\Console\Commands;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Models\Anomaly;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\CalendarDay;
use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Biometrics\Models\BiometricConsent;
use App\Domain\Communication\Models\Announcement;
use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportSchoolDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'school:export 
                            {school_id : The ID or Code of the school to export}
                            {--output= : Custom path for the output export file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export all data for a single school tenant for offboarding or backup (P4-TEN-10)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $schoolInput = $this->argument('school_id');

        $school = is_numeric($schoolInput)
            ? School::find((int) $schoolInput)
            : School::where('code', strtoupper($schoolInput))->first();

        if (! $school) {
            $this->error("Sekolah dengan ID / Kode '{$schoolInput}' tidak ditemukan.");

            return Command::FAILURE;
        }

        $this->info("Menyiapkan ekspor data untuk: {$school->name} [{$school->code}]...");

        $exportData = [
            'metadata' => [
                'exported_at' => now()->toIso8601String(),
                'export_version' => '1.0',
                'school_id' => $school->id,
                'school_code' => $school->code,
                'school_name' => $school->name,
                'timezone' => $school->timezone,
            ],
            'school' => $school->toArray(),
            'academic' => [
                'academic_years' => AcademicYear::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
                'grades' => Grade::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
                'class_groups' => ClassGroup::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
                'subjects' => Subject::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
                'timetable_sessions' => TimetableSession::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
            ],
            'roster' => [
                'persons' => Person::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
                'guardians' => Guardian::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
                // Identifiers are exported with credential hashes and previews only; raw sensitive biometrics stripped
                'identifiers' => Identifier::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->get(['id', 'school_id', 'person_id', 'type', 'credential_hash', 'raw_preview', 'status', 'assigned_at', 'revoked_at'])
                    ->toArray(),
                'biometric_consents' => BiometricConsent::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
            ],
            'devices' => Device::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->get(['id', 'school_id', 'device_uuid', 'name', 'location', 'type', 'status', 'created_at'])
                ->toArray(),
            'attendance' => [
                'schedules' => Schedule::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
                'calendar_days' => CalendarDay::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
                'attendance_days' => AttendanceDay::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
                'leave_requests' => LeaveRequest::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
                'anomalies' => Anomaly::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
            ],
            'communications' => [
                'announcements' => Announcement::withoutSchoolScope()->where('school_id', $school->id)->get()->toArray(),
            ],
        ];

        $counts = [
            'Siswa & Personil' => count($exportData['roster']['persons']),
            'Wali Murid' => count($exportData['roster']['guardians']),
            'Kredensial / Identifiers' => count($exportData['roster']['identifiers']),
            'Perangkat Scanner' => count($exportData['devices']),
            'Catatan Presensi (Hari)' => count($exportData['attendance']['attendance_days']),
            'Permohonan Izin' => count($exportData['attendance']['leave_requests']),
            'Pengumuman' => count($exportData['communications']['announcements']),
        ];

        $defaultDir = storage_path('app/exports');
        if (! File::isDirectory($defaultDir)) {
            File::makeDirectory($defaultDir, 0755, true);
        }

        $timestamp = now()->format('Ymd_His');
        $outputPath = $this->option('output') ?: "{$defaultDir}/export_school_{$school->code}_{$timestamp}.json";

        File::put($outputPath, json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $fileSizeBytes = File::size($outputPath);
        $fileSizeKb = round($fileSizeBytes / 1024, 2);

        $this->newLine();
        $this->info("✓ Ekspor data sekolah '{$school->name}' berhasil!");
        $this->table(['Entitas', 'Jumlah Rekaman'], collect($counts)->map(fn ($val, $k) => [$k, $val])->values()->all());
        $this->newLine();
        $this->info("Lokasi Berkas: {$outputPath} ({$fileSizeKb} KB)");

        return Command::SUCCESS;
    }
}
