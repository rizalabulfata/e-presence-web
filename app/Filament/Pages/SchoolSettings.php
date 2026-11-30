<?php

namespace App\Filament\Pages;

use App\Domain\Attendance\Models\Schedule;
use App\Domain\Card\Services\HashRfidUidService;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Override;

class SchoolSettings extends Page implements HasForms
{
    use HasPageShield;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    public static function getNavigationLabel(): string
    {
        return __('admin.navigation_groups.settings');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.settings');
    }

    #[Override]
    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    protected static ?string $title = 'Pengaturan Sekolah';

    protected string $view = 'filament.pages.school-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $school = app(CurrentSchool::class)->school();

        if ($school) {
            $settings = $school->settings ?? [];

            // Load weekly day schedules from schedules table
            $daysMap = [
                1 => 'Senin',
                2 => 'Selasa',
                3 => 'Rabu',
                4 => 'Kamis',
                5 => 'Jumat',
                6 => 'Sabtu',
                7 => 'Minggu',
            ];

            $existingSchedules = Schedule::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->whereNull('grade_id')
                ->whereNull('class_group_id')
                ->orderBy('day_of_week')
                ->get()
                ->keyBy('day_of_week');

            $dailySchedules = [];
            foreach ($daysMap as $dayNum => $dayName) {
                $sched = $existingSchedules->get($dayNum);
                $dailySchedules[] = [
                    'day_of_week' => $dayNum,
                    'day_name' => $dayName,
                    'is_active' => $sched ? (bool) $sched->is_active : ($dayNum <= 5),
                    'checkin_start' => $sched ? substr($sched->checkin_start, 0, 5) : '06:00',
                    'checkin_cutoff' => $sched ? substr($sched->checkin_cutoff, 0, 5) : '07:00',
                    'checkin_end' => $sched ? substr($sched->checkin_end, 0, 5) : '12:00',
                    'checkout_start' => $sched ? substr($sched->checkout_start, 0, 5) : ($dayNum === 5 ? '11:30' : '14:00'),
                    'checkout_end' => $sched ? substr($sched->checkout_end, 0, 5) : '18:00',
                ];
            }

            $this->form->fill([
                'name' => $school->name,
                'code' => $school->code,
                'timezone' => $school->timezone,
                'locale' => $school->locale,
                'reader_profile' => $settings['reader_profile'] ?? 'standard_hex',
                'debounce_minutes' => $settings['debounce_minutes'] ?? 5,
                'checkin_cutoff' => $settings['checkin_cutoff'] ?? '11:00',
                'checkout_cutoff' => $settings['checkout_cutoff'] ?? '19:00',
                'late_grace_period_minutes' => $settings['late_grace_period_minutes'] ?? 0,
                'clock_drift_threshold_seconds' => $settings['clock_drift_threshold_seconds'] ?? 120,
                'card_retire_grace_days' => $settings['card_retire_grace_days'] ?? 0,
                'tone' => $settings['tone'] ?? 'santai',
                'arrival_emojis_enabled' => $settings['arrival_emojis_enabled'] ?? true,
                'notify_guardian_card_status' => $settings['notify_guardian_card_status'] ?? true,
                'unknown_card_alert_threshold' => $settings['unknown_card_alert_threshold'] ?? 5,
                'daily_schedules' => $dailySchedules,
            ]);
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identitas Sekolah')
                    ->description('Informasi dasar profil dan zona waktu sekolah.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama Sekolah')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('code')
                                ->label('Kode Sekolah')
                                ->disabled()
                                ->dehydrated(false)
                                ->helperText('Kode identifikasi sekolah unik dalam sistem.'),
                            Select::make('timezone')
                                ->label('Zona Waktu')
                                ->options([
                                    'Asia/Jakarta' => 'WIB - Asia/Jakarta',
                                    'Asia/Makassar' => 'WITA - Asia/Makassar',
                                    'Asia/Jayapura' => 'WIT - Asia/Jayapura',
                                ])
                                ->required(),
                            Select::make('locale')
                                ->label('Bahasa / Format')
                                ->options([
                                    'id' => 'Bahasa Indonesia (ID)',
                                    'en' => 'English (US)',
                                ])
                                ->required(),
                        ]),
                    ]),

                Section::make('Aturan Presensi Harian & Jadwal Gerbang')
                    ->description('Tabel penyesuaian aturan jam masuk, batas telat, dan jam kepulangan scanner gerbang menyesuaikan hari.')
                    ->schema([
                        Repeater::make('daily_schedules')
                            ->label('Jadwal Presensi Mingguan')
                            ->schema([
                                TextInput::make('day_name')
                                    ->label('Hari')
                                    ->disabled()
                                    ->dehydrated(true)
                                    ->extraAttributes(['class' => 'font-bold']),
                                Toggle::make('is_active')
                                    ->label('Hari Sekolah Aktif')
                                    ->default(true),
                                TimePicker::make('checkin_start')
                                    ->label('Mulai Masuk')
                                    ->default('06:00')
                                    ->required(),
                                TimePicker::make('checkin_cutoff')
                                    ->label('Batas Tepat Waktu (Telat)')
                                    ->default('07:00')
                                    ->required(),
                                TimePicker::make('checkin_end')
                                    ->label('Batas Akhir Masuk')
                                    ->default('12:00')
                                    ->required(),
                                TimePicker::make('checkout_start')
                                    ->label('Mulai Pulang')
                                    ->default('14:00')
                                    ->required(),
                                TimePicker::make('checkout_end')
                                    ->label('Batas Akhir Pulang')
                                    ->default('18:00')
                                    ->required(),
                            ])
                            ->columns(7)
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->columnSpanFull(),
                    ]),

                Section::make('Parameter Scanner & Anomali')
                    ->description('Konfigurasi toleransi keterlambatan, filter debounce, dan ambang batas anomali clock drift perangkat.')
                    ->schema([
                        Grid::make(2)->schema([
                            TimePicker::make('checkin_cutoff')
                                ->label('Batas Jam Masuk Global (Fallback)')
                                ->required()
                                ->helperText('Digunakan bila tidak ada jadwal harian khusus.'),
                            TimePicker::make('checkout_cutoff')
                                ->label('Batas Jam Pulang Global (Fallback)')
                                ->required()
                                ->helperText('Digunakan bila tidak ada jadwal harian khusus.'),
                            TextInput::make('late_grace_period_minutes')
                                ->label('Toleransi Keterlambatan (Menit)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(60)
                                ->required(),
                            TextInput::make('debounce_minutes')
                                ->label('Debounce Tap Duplikat (Menit)')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(60)
                                ->required()
                                ->helperText('Abaikan tap beruntun pada rentang menit ini.'),
                            TextInput::make('clock_drift_threshold_seconds')
                                ->label('Ambang Clock Drift Perangkat (Detik)')
                                ->numeric()
                                ->minValue(10)
                                ->maxValue(600)
                                ->required()
                                ->helperText('Jika deviasi jam scanner melebihi nilai ini, event ditandai clock_drift_detected.'),
                            TextInput::make('card_retire_grace_days')
                                ->label('Toleransi Hari Purnatugas Kartu (Hari)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(365)
                                ->default(0)
                                ->required()
                                ->helperText('Jumlah hari sebelum kartu siswa lulus / staf keluar otomatis dipensiunkan (retired).'),
                        ]),
                    ]),

                Section::make('Profil Reader Kartu RFID')
                    ->description('Konfigurasi normalisasi pembacaan kartu RFID (CRD-R5, CRD-13).')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('reader_profile')
                                ->label('Profil Format Reader')
                                ->options([
                                    'standard_hex' => 'Standard Hexadecimal (cth. E004010203040506)',
                                    'reverse_hex' => 'Reverse Byte Hexadecimal (Little-Endian USB Reader)',
                                    'decimal_10' => '10-Digit Decimal Integer (Keyboard Wedge)',
                                ])
                                ->default('standard_hex')
                                ->required()
                                ->live(),

                            TextInput::make('test_scan')
                                ->label('Uji Baca Scanner (Test Field)')
                                ->placeholder('Tempelkan kartu ke reader USB...')
                                ->helperText('Preview saja (tidak disimpan ke database).')
                                ->live(onBlur: false)
                                ->dehydrated(false)
                                ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                    if (empty($state)) {
                                        $set('normalized_preview', '');

                                        return;
                                    }
                                    $profile = $get('reader_profile') ?? 'standard_hex';
                                    $set('normalized_preview', app(HashRfidUidService::class)->normalizeUid((string) $state, $profile));
                                }),

                            TextInput::make('normalized_preview')
                                ->label('Hasil Normalisasi Server')
                                ->disabled()
                                ->dehydrated(false)
                                ->placeholder('Hasil muncul saat kartu dipindai'),
                        ]),
                    ]),

                Section::make('Bahasa, Gaya Bahasa & Notifikasi Wali')
                    ->description('Konfigurasi gaya bahasa (tone) aplikasi orang tua, penggunaan emoji, dan preferensi notifikasi.')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('tone')
                                ->label('Gaya Bahasa Aplikasi & Notifikasi (Voice & Tone)')
                                ->options([
                                    'santai' => 'Santai & Hangat (Default - Pendekatan Personal)',
                                    'resmi' => 'Resmi / Formal (Bahasa Baku Institusi)',
                                ])
                                ->default('santai')
                                ->required()
                                ->helperText('Mengatur gaya bahasa pada notifikasi push dan teks antarmuka aplikasi orang tua.'),

                            TextInput::make('unknown_card_alert_threshold')
                                ->label('Ambang Batas Peringatan Kartu Tak Dikenal')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(100)
                                ->default(5)
                                ->required()
                                ->helperText('Jumlah tap kartu tak terdaftar sebelum sistem mengirim alert ke admin absensi.'),

                            Toggle::make('arrival_emojis_enabled')
                                ->label('Tampilkan Emoji pada Pesan Kehadiran')
                                ->helperText('Menyertakan emoji ramah (cth. ✨/👋) pada notifikasi kehadiran siswa.')
                                ->default(true),

                            Toggle::make('notify_guardian_card_status')
                                ->label('Notifikasi Perubahan Kartu ke Wali Murid')
                                ->helperText('Otomatis mengirimkan pemberitahuan ke wali saat kartu siswa diganti, diblokir, atau dipulihkan.')
                                ->default(true),
                        ]),
                    ]),
            ]);
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Pengaturan')
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }

    public function save(): void
    {
        $school = app(CurrentSchool::class)->school();

        if (! $school) {
            Notification::make()
                ->title('Gagal menemukan konteks sekolah.')
                ->danger()
                ->send();

            return;
        }

        $state = $this->form->getState();

        $settings = $school->settings ?? [];
        $settings['reader_profile'] = $state['reader_profile'] ?? 'standard_hex';
        $settings['debounce_minutes'] = (int) ($state['debounce_minutes'] ?? 5);
        $settings['checkin_cutoff'] = $this->formatTime($state['checkin_cutoff'] ?? null, '11:00:00');
        $settings['checkout_cutoff'] = $this->formatTime($state['checkout_cutoff'] ?? null, '19:00:00');
        $settings['late_grace_period_minutes'] = (int) ($state['late_grace_period_minutes'] ?? 0);
        $settings['clock_drift_threshold_seconds'] = (int) ($state['clock_drift_threshold_seconds'] ?? 120);
        $settings['card_retire_grace_days'] = (int) ($state['card_retire_grace_days'] ?? 0);
        $settings['tone'] = $state['tone'] ?? 'santai';
        $settings['arrival_emojis_enabled'] = (bool) ($state['arrival_emojis_enabled'] ?? true);
        $settings['notify_guardian_card_status'] = (bool) ($state['notify_guardian_card_status'] ?? true);
        $settings['unknown_card_alert_threshold'] = (int) ($state['unknown_card_alert_threshold'] ?? 5);

        $school->name = $state['name'];
        $school->timezone = $state['timezone'];
        $school->locale = $state['locale'];
        $school->settings = $settings;
        $school->save();

        // Save daily schedules to database
        if (! empty($state['daily_schedules']) && is_array($state['daily_schedules'])) {
            foreach ($state['daily_schedules'] as $item) {
                $dayOfWeek = (int) ($item['day_of_week'] ?? 0);
                if ($dayOfWeek >= 1 && $dayOfWeek <= 7) {
                    Schedule::withoutSchoolScope()->updateOrCreate(
                        [
                            'school_id' => $school->id,
                            'day_of_week' => $dayOfWeek,
                            'grade_id' => null,
                            'class_group_id' => null,
                        ],
                        [
                            'name' => 'Jadwal Reguler '.$item['day_name'],
                            'is_active' => (bool) ($item['is_active'] ?? true),
                            'checkin_start' => $this->formatTime($item['checkin_start'] ?? null, '06:00:00'),
                            'checkin_cutoff' => $this->formatTime($item['checkin_cutoff'] ?? null, '07:00:00'),
                            'checkin_end' => $this->formatTime($item['checkin_end'] ?? null, '12:00:00'),
                            'checkout_start' => $this->formatTime($item['checkout_start'] ?? null, '14:00:00'),
                            'checkout_end' => $this->formatTime($item['checkout_end'] ?? null, '18:00:00'),
                        ]
                    );
                }
            }
        }

        Notification::make()
            ->title('Pengaturan sekolah dan aturan presensi harian berhasil diperbarui.')
            ->success()
            ->send();
    }

    protected function formatTime(?string $time, string $default = '00:00:00'): string
    {
        if (blank($time)) {
            return $default;
        }

        $parts = explode(':', trim($time));
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        $s = (int) ($parts[2] ?? 0);

        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }
}
