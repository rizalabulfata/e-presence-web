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

    public function getTitle(): string
    {
        return __('admin.school_settings.title');
    }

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
            $daysMap = __('admin.school_settings.days');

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
                Section::make(__('admin.school_settings.sections.identity'))
                    ->description(__('admin.school_settings.sections.identity_desc'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label(__('admin.school_settings.fields.name'))
                                ->required()
                                ->maxLength(255),
                            TextInput::make('code')
                                ->label(__('admin.school_settings.fields.code'))
                                ->disabled()
                                ->dehydrated(false)
                                ->helperText(__('admin.school_settings.fields.code_help')),
                            Select::make('timezone')
                                ->label(__('admin.school_settings.fields.timezone'))
                                ->options([
                                    'Asia/Jakarta' => __('admin.school_settings.options.tz_wib'),
                                    'Asia/Makassar' => __('admin.school_settings.options.tz_wita'),
                                    'Asia/Jayapura' => __('admin.school_settings.options.tz_wit'),
                                ])
                                ->required(),
                            Select::make('locale')
                                ->label(__('admin.school_settings.fields.locale'))
                                ->options([
                                    'id' => __('admin.school_settings.options.locale_id'),
                                    'en' => __('admin.school_settings.options.locale_en'),
                                ])
                                ->required(),
                        ]),
                    ]),

                Section::make(__('admin.school_settings.sections.schedules'))
                    ->description(__('admin.school_settings.sections.schedules_desc'))
                    ->schema([
                        Repeater::make('daily_schedules')
                            ->label(__('admin.school_settings.fields.daily_schedules'))
                            ->schema([
                                TextInput::make('day_name')
                                    ->label(__('admin.school_settings.fields.day_name'))
                                    ->disabled()
                                    ->dehydrated(true)
                                    ->extraAttributes(['class' => 'font-bold']),
                                Toggle::make('is_active')
                                    ->label(__('admin.school_settings.fields.is_active'))
                                    ->default(true),
                                TimePicker::make('checkin_start')
                                    ->label(__('admin.school_settings.fields.checkin_start'))
                                    ->default('06:00')
                                    ->required(),
                                TimePicker::make('checkin_cutoff')
                                    ->label(__('admin.school_settings.fields.checkin_cutoff'))
                                    ->default('07:00')
                                    ->required(),
                                TimePicker::make('checkin_end')
                                    ->label(__('admin.school_settings.fields.checkin_end'))
                                    ->default('12:00')
                                    ->required(),
                                TimePicker::make('checkout_start')
                                    ->label(__('admin.school_settings.fields.checkout_start'))
                                    ->default('14:00')
                                    ->required(),
                                TimePicker::make('checkout_end')
                                    ->label(__('admin.school_settings.fields.checkout_end'))
                                    ->default('18:00')
                                    ->required(),
                            ])
                            ->columns(7)
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->columnSpanFull(),
                    ]),

                Section::make(__('admin.school_settings.sections.scanner'))
                    ->description(__('admin.school_settings.sections.scanner_desc'))
                    ->schema([
                        Grid::make(2)->schema([
                            TimePicker::make('checkin_cutoff')
                                ->label(__('admin.school_settings.fields.global_checkin_cutoff'))
                                ->required()
                                ->helperText(__('admin.school_settings.fields.global_fallback_help')),
                            TimePicker::make('checkout_cutoff')
                                ->label(__('admin.school_settings.fields.global_checkout_cutoff'))
                                ->required()
                                ->helperText(__('admin.school_settings.fields.global_fallback_help')),
                            TextInput::make('late_grace_period_minutes')
                                ->label(__('admin.school_settings.fields.late_grace'))
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(60)
                                ->required(),
                            TextInput::make('debounce_minutes')
                                ->label(__('admin.school_settings.fields.debounce'))
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(60)
                                ->required()
                                ->helperText(__('admin.school_settings.fields.debounce_help')),
                            TextInput::make('clock_drift_threshold_seconds')
                                ->label(__('admin.school_settings.fields.clock_drift'))
                                ->numeric()
                                ->minValue(10)
                                ->maxValue(600)
                                ->required()
                                ->helperText(__('admin.school_settings.fields.clock_drift_help')),
                            TextInput::make('card_retire_grace_days')
                                ->label(__('admin.school_settings.fields.retire_grace'))
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(365)
                                ->default(0)
                                ->required()
                                ->helperText(__('admin.school_settings.fields.retire_grace_help')),
                        ]),
                    ]),

                Section::make(__('admin.school_settings.sections.reader'))
                    ->description(__('admin.school_settings.sections.reader_desc'))
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('reader_profile')
                                ->label(__('admin.school_settings.fields.reader_profile'))
                                ->options([
                                    'standard_hex' => __('admin.school_settings.options.reader_standard_hex'),
                                    'reverse_hex' => __('admin.school_settings.options.reader_reverse_hex'),
                                    'decimal_10' => __('admin.school_settings.options.reader_decimal_10'),
                                ])
                                ->default('standard_hex')
                                ->required()
                                ->live(),

                            TextInput::make('test_scan')
                                ->label(__('admin.school_settings.fields.test_scan'))
                                ->placeholder(__('admin.school_settings.fields.test_scan_placeholder'))
                                ->helperText(__('admin.school_settings.fields.test_scan_help'))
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
                                ->label(__('admin.school_settings.fields.normalized_preview'))
                                ->disabled()
                                ->dehydrated(false)
                                ->placeholder(__('admin.school_settings.fields.normalized_placeholder')),
                        ]),
                    ]),

                Section::make(__('admin.school_settings.sections.tone'))
                    ->description(__('admin.school_settings.sections.tone_desc'))
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('tone')
                                ->label(__('admin.school_settings.fields.tone'))
                                ->options([
                                    'santai' => __('admin.school_settings.options.tone_santai'),
                                    'resmi' => __('admin.school_settings.options.tone_resmi'),
                                ])
                                ->default('santai')
                                ->required()
                                ->helperText(__('admin.school_settings.fields.tone_help')),

                            TextInput::make('unknown_card_alert_threshold')
                                ->label(__('admin.school_settings.fields.unknown_threshold'))
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(100)
                                ->default(5)
                                ->required()
                                ->helperText(__('admin.school_settings.fields.unknown_threshold_help')),

                            Toggle::make('arrival_emojis_enabled')
                                ->label(__('admin.school_settings.fields.arrival_emojis'))
                                ->helperText(__('admin.school_settings.fields.arrival_emojis_help'))
                                ->default(true),

                            Toggle::make('notify_guardian_card_status')
                                ->label(__('admin.school_settings.fields.notify_guardian_card'))
                                ->helperText(__('admin.school_settings.fields.notify_guardian_card_help'))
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
                ->label(__('admin.school_settings.save_button'))
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }

    public function save(): void
    {
        $school = app(CurrentSchool::class)->school();

        if (! $school) {
            Notification::make()
                ->title(__('admin.school_settings.school_not_found'))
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
                            'name' => __('admin.school_settings.regular_schedule_prefix', ['day' => $item['day_name']]),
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
            ->title(__('admin.school_settings.saved_success'))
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
