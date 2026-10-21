<?php

namespace App\Filament\Pages;

use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SchoolSettings extends Page implements HasForms
{
    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static UnitEnum|string|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan Sekolah';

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
                'debounce_minutes' => $settings['debounce_minutes'] ?? 5,
                'checkin_cutoff' => $settings['checkin_cutoff'] ?? '11:00',
                'checkout_cutoff' => $settings['checkout_cutoff'] ?? '19:00',
                'late_grace_period_minutes' => $settings['late_grace_period_minutes'] ?? 0,
                'clock_drift_threshold_seconds' => $settings['clock_drift_threshold_seconds'] ?? 120,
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
        $settings['debounce_minutes'] = (int) ($state['debounce_minutes'] ?? 5);
        $settings['checkin_cutoff'] = $state['checkin_cutoff'] ?? '11:00';
        $settings['checkout_cutoff'] = $state['checkout_cutoff'] ?? '19:00';
        $settings['late_grace_period_minutes'] = (int) ($state['late_grace_period_minutes'] ?? 0);
        $settings['clock_drift_threshold_seconds'] = (int) ($state['clock_drift_threshold_seconds'] ?? 120);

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
