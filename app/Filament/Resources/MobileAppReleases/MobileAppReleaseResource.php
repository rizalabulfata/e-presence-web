<?php

declare(strict_types=1);

namespace App\Filament\Resources\MobileAppReleases;

use App\Domain\Mobile\Models\MobileAppRelease;
use App\Domain\Notification\Contracts\PushNotificationService;
use App\Domain\Notification\Models\PushToken;
use App\Filament\Resources\MobileAppReleases\Pages\ManageMobileAppReleases;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MobileAppReleaseResource extends Resource
{
    protected static ?string $model = MobileAppRelease::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('mobile_ops.releases.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('mobile_ops.releases.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('mobile_ops.releases.nav');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.platform');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('mobile_ops.releases.sections.versioning'))
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('platform')
                                    ->label(__('mobile_ops.releases.fields.platform'))
                                    ->options(fn (): array => __('mobile_ops.releases.platforms'))
                                    ->default('android')
                                    ->required(),
                                TextInput::make('version_name')
                                    ->label(__('mobile_ops.releases.fields.version_name'))
                                    ->helperText(__('mobile_ops.releases.fields.version_name_help'))
                                    ->placeholder('1.1.0')
                                    ->required()
                                    ->maxLength(32),
                                TextInput::make('version_code')
                                    ->label(__('mobile_ops.releases.fields.version_code'))
                                    ->numeric()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),
                                TextInput::make('min_supported_version')
                                    ->label(__('mobile_ops.releases.fields.min_supported_version'))
                                    ->helperText(__('mobile_ops.releases.fields.min_supported_version_help'))
                                    ->placeholder('1.0.0')
                                    ->maxLength(32),
                            ]),
                    ]),

                Section::make(__('mobile_ops.releases.sections.notes_and_distribution'))
                    ->schema([
                        TextInput::make('title')
                            ->label(__('mobile_ops.releases.fields.title'))
                            ->placeholder(__('mobile_ops.releases.fields.title_placeholder'))
                            ->required()
                            ->maxLength(160),
                        Textarea::make('release_notes')
                            ->label(__('mobile_ops.releases.fields.release_notes'))
                            ->placeholder(__('mobile_ops.releases.fields.release_notes_placeholder'))
                            ->rows(5),
                        TextInput::make('download_url')
                            ->label(__('mobile_ops.releases.fields.download_url'))
                            ->placeholder(__('mobile_ops.releases.fields.download_url_placeholder'))
                            ->url()
                            ->maxLength(500),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('file_size_mb')
                                    ->label(__('mobile_ops.releases.fields.file_size_mb'))
                                    ->placeholder(__('mobile_ops.releases.fields.file_size_mb_placeholder'))
                                    ->maxLength(24),
                                TextInput::make('sha256_checksum')
                                    ->label(__('mobile_ops.releases.fields.sha256_checksum'))
                                    ->maxLength(64),
                            ]),
                    ]),

                Section::make(__('mobile_ops.releases.sections.rollout'))
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Toggle::make('is_mandatory')
                                    ->label(__('mobile_ops.releases.fields.is_mandatory'))
                                    ->helperText(__('mobile_ops.releases.fields.is_mandatory_help'))
                                    ->default(false),
                                Toggle::make('is_active')
                                    ->label(__('mobile_ops.releases.fields.is_active'))
                                    ->default(true),
                            ]),
                        DateTimePicker::make('published_at')
                            ->label(__('mobile_ops.releases.fields.published_at'))
                            ->default(now()),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version_name')
                    ->label(__('mobile_ops.releases.columns.version'))
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn (string $state): string => 'v'.$state)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('version_code')
                    ->label(__('mobile_ops.releases.columns.version_code'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('platform')
                    ->label(__('mobile_ops.releases.columns.platform'))
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => __('mobile_ops.releases.platforms.'.$state)),
                TextColumn::make('title')
                    ->label(__('mobile_ops.releases.columns.title'))
                    ->searchable()
                    ->limit(40),
                IconColumn::make('is_mandatory')
                    ->label(__('mobile_ops.releases.columns.is_mandatory'))
                    ->boolean()
                    ->trueIcon('heroicon-o-shield-exclamation')
                    ->trueColor('warning')
                    ->falseIcon('heroicon-o-minus')
                    ->falseColor('gray'),
                IconColumn::make('is_active')
                    ->label(__('mobile_ops.releases.columns.is_active'))
                    ->boolean(),
                TextColumn::make('push_sent_at')
                    ->label(__('mobile_ops.releases.columns.push_sent_at'))
                    ->dateTime('d M Y H:i')
                    ->placeholder(__('mobile_ops.releases.placeholders.not_sent')),
                TextColumn::make('push_sent_count')
                    ->label(__('mobile_ops.releases.columns.push_sent_count'))
                    ->numeric(),
                TextColumn::make('published_at')
                    ->label(__('mobile_ops.releases.columns.published_at'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('version_code', 'desc')
            ->filters([
                SelectFilter::make('platform')
                    ->label(__('mobile_ops.releases.columns.platform'))
                    ->options(fn (): array => __('mobile_ops.releases.platforms')),
            ])
            ->recordActions([
                Action::make('pushNotification')
                    ->label(__('mobile_ops.releases.actions.push_notification'))
                    ->icon('heroicon-o-megaphone')
                    ->color('success')
                    ->visible(fn (MobileAppRelease $record): bool => (bool) $record->is_active)
                    ->requiresConfirmation()
                    ->modalHeading(__('mobile_ops.releases.actions.push_confirm_heading'))
                    ->modalDescription(__('mobile_ops.releases.actions.push_confirm_description'))
                    ->action(function (MobileAppRelease $record, PushNotificationService $pushService): void {
                        $tokensQuery = PushToken::withoutSchoolScope()->active();
                        if ($record->platform !== 'all') {
                            $tokensQuery->where('platform', $record->platform);
                        }

                        $user = auth()->user();
                        if ($user && ! $user->isSuperAdmin() && $user->school_id !== null) {
                            $tokensQuery->where('school_id', $user->school_id);
                        }

                        $tokens = $tokensQuery->get();

                        if ($tokens->isEmpty()) {
                            $record->update([
                                'push_sent_at' => now(),
                                'push_sent_count' => 0,
                            ]);

                            Notification::make()
                                ->info()
                                ->title(__('mobile_ops.releases.notifications.no_tokens_title'))
                                ->body(__('mobile_ops.releases.notifications.no_tokens_body'))
                                ->send();

                            return;
                        }

                        $sent = $pushService->sendMultiple(
                            $tokens,
                            $record->title,
                            mb_substr(strip_tags((string) ($record->release_notes ?: $record->title)), 0, 180),
                            [
                                'type' => 'app_update',
                                'version_name' => $record->version_name,
                                'version_code' => (string) $record->version_code,
                                'is_mandatory' => $record->is_mandatory ? '1' : '0',
                                'download_url' => (string) ($record->download_url ?? ''),
                            ],
                        );

                        $record->update([
                            'push_sent_at' => now(),
                            'push_sent_count' => $sent,
                        ]);

                        Notification::make()
                            ->success()
                            ->title(__('mobile_ops.releases.notifications.push_sent_title'))
                            ->body(__('mobile_ops.releases.notifications.push_sent_body', [
                                'version' => $record->version_name,
                                'sent' => $sent,
                                'total' => $tokens->count(),
                            ]))
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMobileAppReleases::route('/'),
        ];
    }
}
