<?php

namespace App\Filament\Resources\TimetableSessions\Pages;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Services\SessionAttendanceService;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\TimetableSessions\TimetableSessionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageTimetableSessions extends ManageRecords
{
    protected static string $resource = TimetableSessionResource::class;

    protected function getHeaderActions(): array
    {
        $schoolId = app(CurrentSchool::class)->get();

        return [
            CreateAction::make()
                ->label('Tambah Sesi Jadwal'),

            Action::make('import_timetable')
                ->label('Impor Jadwal CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalHeading('Impor Jadwal Pelajaran dari CSV')
                ->modalDescription('Unggah file CSV untuk mengimpor jadwal pelajaran secara massal. Pastikan nama kelas dan kode mata pelajaran sudah terdaftar pada tahun ajaran yang dipilih.')
                ->schema([
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran')
                        ->options(fn () => AcademicYear::query()->orderBy('start_date', 'desc')->pluck('name', 'id'))
                        ->default(fn () => AcademicYear::query()->where('is_active', true)->value('id'))
                        ->required()
                        ->searchable(),

                    FileUpload::make('file')
                        ->label('File CSV Jadwal')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->required()
                        ->disk('local')
                        ->directory('temp-timetable-imports')
                        ->helperText('Kolom CSV yang dibutuhkan: class_name, subject_code, teacher_nip_or_name (opsional), day_of_week (1-7 atau Senin-Minggu), start_time (HH:MM), end_time (HH:MM), room (opsional).'),
                ])
                ->action(function (array $data) use ($schoolId): void {
                    $this->processTimetableImport($data, (int) $schoolId);
                }),

            Action::make('download_template')
                ->label('Unduh Template CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->downloadTemplate()),

            Action::make('derive_all_gate')
                ->label('Tarik Presensi Gerbang Hari Ini')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->schema([
                    DatePicker::make('date')
                        ->label('Pilih Tanggal Presensi')
                        ->default(now()->toDateString())
                        ->required(),
                ])
                ->action(function (array $data, SessionAttendanceService $service): void {
                    $school = auth()->user()?->school;
                    if (! $school) {
                        Notification::make()
                            ->title('Gagal')
                            ->body('Sekolah pengguna tidak ditemukan.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $results = $service->deriveForDate($school, $data['date']);

                    Notification::make()
                        ->title('Presensi Gerbang Berhasil Ditarik')
                        ->body("Total {$results->count()} data presensi sesi berhasil disinkronkan dari gerbang.")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['class_name', 'subject_code', 'teacher_nip_or_name', 'day_of_week', 'start_time', 'end_time', 'room']);
            fputcsv($handle, ['7-A', 'MTK', 'NIP-198501012010011001', '1', '07:30', '09:00', 'Ruang 7A']);
            fputcsv($handle, ['7-A', 'IPA', 'NIP-198802022012012002', 'Senin', '09:15', '10:45', 'Lab IPA']);
            fputcsv($handle, ['7-B', 'BIN', '', 'Selasa', '07:30', '09:00', 'Ruang 7B']);
            fclose($handle);
        }, 'template-jadwal-pelajaran.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function processTimetableImport(array $data, int $schoolId): void
    {
        $filePath = $data['file'] ?? null;
        $academicYearId = (int) $data['academic_year_id'];

        if (! $filePath || ! Storage::disk('local')->exists($filePath)) {
            Notification::make()->title('File CSV tidak ditemukan')->danger()->send();

            return;
        }

        $fullPath = Storage::disk('local')->path($filePath);
        $handle = fopen($fullPath, 'r');

        if (! $handle) {
            Storage::disk('local')->delete($filePath);
            Notification::make()->title('Gagal membaca file CSV')->danger()->send();

            return;
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            Storage::disk('local')->delete($filePath);
            Notification::make()->title('File CSV kosong')->warning()->send();

            return;
        }

        $headerMap = [];
        foreach ($header as $idx => $col) {
            $colClean = strtolower(trim($col, " \t\n\r\0\x0B\"'"));
            $headerMap[$colClean] = $idx;
        }

        $daysMap = [
            'senin' => 1,
            'monday' => 1,
            '1' => 1,
            'selasa' => 2,
            'tuesday' => 2,
            '2' => 2,
            'rabu' => 3,
            'wednesday' => 3,
            '3' => 3,
            'kamis' => 4,
            'thursday' => 4,
            '4' => 4,
            'jumat' => 5,
            'friday' => 5,
            '5' => 5,
            'sabtu' => 6,
            'saturday' => 6,
            '6' => 6,
            'minggu' => 7,
            'sunday' => 7,
            '7' => 7,
        ];

        $successCount = 0;
        $errors = [];
        $rowNum = 1;

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) {
                    continue;
                }

                $className = trim((string) ($row[$headerMap['class_name'] ?? 0] ?? ''));
                $subjectCode = trim((string) ($row[$headerMap['subject_code'] ?? 1] ?? ''));
                $teacherIdent = trim((string) ($row[$headerMap['teacher_nip_or_name'] ?? 2] ?? ''));
                $dayRaw = strtolower(trim((string) ($row[$headerMap['day_of_week'] ?? 3] ?? '')));
                $startTime = trim((string) ($row[$headerMap['start_time'] ?? 4] ?? ''));
                $endTime = trim((string) ($row[$headerMap['end_time'] ?? 5] ?? ''));
                $room = trim((string) ($row[$headerMap['room'] ?? 6] ?? ''));

                if (empty($className) || empty($subjectCode) || empty($dayRaw) || empty($startTime) || empty($endTime)) {
                    $errors[] = "Baris {$rowNum}: Kolom kelas, mapel, hari, jam mulai, dan jam selesai wajib diisi.";

                    continue;
                }

                $classGroup = ClassGroup::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->where('academic_year_id', $academicYearId)
                    ->where('name', $className)
                    ->first();

                if (! $classGroup) {
                    $errors[] = "Baris {$rowNum}: Kelas '{$className}' tidak ditemukan pada tahun ajaran ini.";

                    continue;
                }

                $subject = Subject::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->where(function ($q) use ($subjectCode) {
                        $q->where('code', $subjectCode)
                            ->orWhere('name', $subjectCode);
                    })
                    ->first();

                if (! $subject) {
                    $errors[] = "Baris {$rowNum}: Mata pelajaran dengan kode/nama '{$subjectCode}' tidak ditemukan.";

                    continue;
                }

                $teacherId = null;
                if (! empty($teacherIdent)) {
                    $teacher = Person::withoutSchoolScope()
                        ->where('school_id', $schoolId)
                        ->where(function ($q) use ($teacherIdent) {
                            $q->where('identifier_number', $teacherIdent)
                                ->orWhere('name', 'like', "%{$teacherIdent}%");
                        })
                        ->first();
                    $teacherId = $teacher?->id;
                }

                $dayOfWeek = $daysMap[$dayRaw] ?? (int) $dayRaw;
                if ($dayOfWeek < 1 || $dayOfWeek > 7) {
                    $errors[] = "Baris {$rowNum}: Hari '{$dayRaw}' tidak valid.";

                    continue;
                }

                TimetableSession::create([
                    'school_id' => $schoolId,
                    'academic_year_id' => $academicYearId,
                    'class_group_id' => $classGroup->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacherId,
                    'day_of_week' => $dayOfWeek,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'room' => $room ?: null,
                    'is_active' => true,
                ]);

                $successCount++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            Storage::disk('local')->delete($filePath);

            Notification::make()
                ->title('Gagal Memproses Impor')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return;
        }

        fclose($handle);
        Storage::disk('local')->delete($filePath);

        if (count($errors) > 0) {
            Notification::make()
                ->title("Impor Selesai dengan Catatan: {$successCount} Berhasil, ".count($errors).' Gagal')
                ->body(implode("\n", array_slice($errors, 0, 5)))
                ->warning()
                ->persistent()
                ->send();
        } else {
            Notification::make()
                ->title("Impor Berhasil: {$successCount} Sesi Jadwal Ditambahkan")
                ->success()
                ->send();
        }
    }
}
