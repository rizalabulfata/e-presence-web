<?php

namespace App\Filament\Resources\TimetableSessions;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Services\SessionAttendanceService;
use App\Domain\Authorization\Services\DataScope;
use App\Domain\Roster\Models\Person;
use App\Filament\Resources\TimetableSessions\Pages\ManageTimetableSessions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TimetableSessionResource extends Resource
{
    protected static ?string $model = TimetableSession::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('admin.resources.timetable_session');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.timetable_sessions');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.timetable_sessions');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.academic');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->options(fn () => AcademicYear::query()->orderBy('start_date', 'desc')->pluck('name', 'id'))
                    ->default(fn () => AcademicYear::query()->where('is_active', true)->value('id'))
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (callable $set) => $set('class_group_id', null)),
                Select::make('class_group_id')
                    ->label('Kelas / Rombel')
                    ->options(function (callable $get) {
                        $academicYearId = $get('academic_year_id');
                        if (! $academicYearId) {
                            return [];
                        }

                        return ClassGroup::query()
                            ->where('academic_year_id', $academicYearId)
                            ->orderBy('name')
                            ->pluck('name', 'id');
                    })
                    ->placeholder(fn (callable $get) => empty($get('academic_year_id')) ? 'Pilih tahun ajaran terlebih dahulu' : 'Pilih kelas')
                    ->required()
                    ->searchable(),
                Select::make('subject_id')
                    ->label('Mata Pelajaran')
                    ->options(fn () => Subject::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Select::make('teacher_id')
                    ->label('Guru Pengampu')
                    ->options(fn () => Person::query()
                        ->whereIn('type', ['teacher', 'staff'])
                        ->where('status', 'active')
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->nullable()
                    ->searchable(),
                Select::make('day_of_week')
                    ->label('Hari')
                    ->options([
                        1 => 'Senin',
                        2 => 'Selasa',
                        3 => 'Rabu',
                        4 => 'Kamis',
                        5 => 'Jumat',
                        6 => 'Sabtu',
                        7 => 'Minggu',
                    ])
                    ->required(),
                TimePicker::make('start_time')
                    ->label('Jam Mulai')
                    ->required(),
                TimePicker::make('end_time')
                    ->label('Jam Selesai')
                    ->required(),
                TextInput::make('room')
                    ->label('Ruangan / Lokasi')
                    ->placeholder('Contoh: Ruang 7A, Lab Komputer 2')
                    ->maxLength(100),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('day_of_week')
                    ->label('Hari')
                    ->formatStateUsing(fn (int $state): string => match ($state) {
                        1 => 'Senin',
                        2 => 'Selasa',
                        3 => 'Rabu',
                        4 => 'Kamis',
                        5 => 'Jumat',
                        6 => 'Sabtu',
                        7 => 'Minggu',
                        default => (string) $state,
                    })
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        1, 2, 3, 4 => 'primary',
                        5 => 'success',
                        6 => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('time_window')
                    ->label('Waktu')
                    ->state(fn (TimetableSession $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5))
                    ->sortable(query: fn ($query, $direction) => $query->orderBy('start_time', $direction)),
                TextColumn::make('classGroup.name')
                    ->label('Kelas')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('subject.name')
                    ->label('Mata Pelajaran')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('teacher.name')
                    ->label('Guru Pengampu')
                    ->placeholder('Belum Ditugaskan')
                    ->searchable(),
                TextColumn::make('room')
                    ->label('Ruangan')
                    ->placeholder('-'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('day_of_week')
                    ->label('Filter Hari')
                    ->options([
                        1 => 'Senin',
                        2 => 'Selasa',
                        3 => 'Rabu',
                        4 => 'Kamis',
                        5 => 'Jumat',
                        6 => 'Sabtu',
                        7 => 'Minggu',
                    ]),
                SelectFilter::make('class_group_id')
                    ->label('Filter Kelas')
                    ->options(fn () => ClassGroup::query()->orderBy('name')->pluck('name', 'id')),
            ])
            ->recordActions([
                Action::make('open_scan')
                    ->label('Scan Mapel')
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->url(fn (TimetableSession $record): string => url("/scan/{$record->subject?->unique_code}"))
                    ->openUrlInNewTab(),
                Action::make('mark_student')
                    ->label('Presensi Siswa')
                    ->icon('heroicon-o-check-circle')
                    ->color('primary')
                    ->schema([
                        DatePicker::make('date')
                            ->label('Tanggal Presensi')
                            ->default(now()->toDateString())
                            ->required(),
                        Select::make('person_id')
                            ->label('Nama Siswa')
                            ->options(fn (TimetableSession $record) => $record->classGroup?->students()
                                ->where('status', 'active')
                                ->orderBy('name')
                                ->pluck('name', 'id') ?? [])
                            ->required()
                            ->searchable(),
                        Select::make('status')
                            ->label('Status Kehadiran')
                            ->options([
                                'present' => 'Hadir',
                                'late' => 'Terlambat',
                                'sick' => 'Sakit',
                                'excused' => 'Izin',
                                'absent' => 'Alpa / Tidak Hadir',
                            ])
                            ->default('present')
                            ->required(),
                        TextInput::make('remarks')
                            ->label('Catatan (Opsional)')
                            ->placeholder('Contoh: Terlambat karena dipanggil konseling'),
                    ])
                    ->action(function (TimetableSession $record, array $data, SessionAttendanceService $service): void {
                        $service->recordTeacherRollCall(
                            $record,
                            $data['date'],
                            [
                                [
                                    'person_id' => (int) $data['person_id'],
                                    'status' => $data['status'],
                                    'remarks' => $data['remarks'] ?? null,
                                ],
                            ],
                            auth()->user()
                        );

                        Notification::make()
                            ->title('Presensi Tersimpan')
                            ->body('Status presensi siswa berhasil dicatat.')
                            ->success()
                            ->send();
                    }),
                Action::make('sync_gate')
                    ->label('Tarik Gerbang')
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->schema([
                        DatePicker::make('date')
                            ->label('Tanggal Presensi')
                            ->default(now()->toDateString())
                            ->required(),
                    ])
                    ->action(function (TimetableSession $record, array $data, SessionAttendanceService $service): void {
                        $school = $record->school ?? auth()->user()?->school;
                        if (! $school) {
                            return;
                        }

                        $service->deriveForDate($school, $data['date']);

                        Notification::make()
                            ->title('Sinkronisasi Selesai')
                            ->body('Presensi kelas ini telah disinkronkan dari presensi gerbang.')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return app(DataScope::class)
            ->scopeTimetableSessions(parent::getEloquentQuery());
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTimetableSessions::route('/'),
        ];
    }
}
