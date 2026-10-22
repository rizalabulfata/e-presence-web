<?php

namespace App\Filament\Pages;

use App\Domain\Card\Services\HashRfidUidService;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use Filament\Actions\Action;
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
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class SchoolSettings extends Page implements HasForms
{
    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    public static function getNavigationLabel(): string
    {
        return __('admin.navigation_groups.settings');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.settings');
    }

    protected static ?string $title = 'Pengaturan Sekolah';

    protected string $view = 'filament.pages.school-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && in_array($user->role, ['superadmin', 'school_admin'], true);
    }

    public function mount(): void
    {
        $school = app(CurrentSchool::class)->school();

        if ($school) {
            $settings = $school->settings ?? [];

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

                Section::make('Aturan Presensi & Parameter Scanner')
                    ->description('Konfigurasi cutoff presensi, toleransi keterlambatan, dan ambang batas anomali clock drift perangkat.')
                    ->schema([
                        Grid::make(2)->schema([
                            TimePicker::make('checkin_cutoff')
                                ->label('Batas Jam Masuk (Check-in Cutoff)')
                                ->required()
                                ->helperText('Tap sebelum jam ini dikategorikan presensi masuk.'),
                            TimePicker::make('checkout_cutoff')
                                ->label('Batas Jam Pulang (Check-out Cutoff)')
                                ->required()
                                ->helperText('Tap setelah batas masuk hingga jam ini dikategorikan presensi pulang.'),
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
        $settings['checkin_cutoff'] = $state['checkin_cutoff'] ?? '11:00';
        $settings['checkout_cutoff'] = $state['checkout_cutoff'] ?? '19:00';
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

        Notification::make()
            ->title('Pengaturan sekolah berhasil diperbarui.')
            ->success()
            ->send();
    }
}
