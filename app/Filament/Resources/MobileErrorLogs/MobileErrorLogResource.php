<?php

declare(strict_types=1);

namespace App\Filament\Resources\MobileErrorLogs;

use App\Domain\Mobile\Models\MobileErrorLog;
use App\Filament\Resources\MobileErrorLogs\Pages\ManageMobileErrorLogs;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class MobileErrorLogResource extends Resource
{
    protected static ?string $model = MobileErrorLog::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBugAnt;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('mobile_ops.errors.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('mobile_ops.errors.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('mobile_ops.errors.nav');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.platform');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', 'open')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['user:id,name,email,phone', 'school:id,name', 'resolvedBy:id,name']);
        $user = auth()->user();

        if ($user && ! $user->isSuperAdmin()) {
            $query->where('school_id', $user->school_id);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('mobile_ops.errors.sections.summary'))
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('reference_code')
                                    ->label(__('mobile_ops.errors.columns.reference_code'))
                                    ->badge()
                                    ->color('primary')
                                    ->copyable(),
                                TextEntry::make('severity')
                                    ->label(__('mobile_ops.errors.columns.severity'))
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => __('mobile_ops.errors.severity.'.$state))
                                    ->color(fn (string $state): string => match ($state) {
                                        'fatal', 'error' => 'danger',
                                        'warning' => 'warning',
                                        default => 'info',
                                    }),
                                TextEntry::make('status')
                                    ->label(__('mobile_ops.errors.columns.status'))
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => __('mobile_ops.errors.status.'.$state))
                                    ->color(fn (string $state): string => match ($state) {
                                        'resolved' => 'success',
                                        'investigating' => 'warning',
                                        'ignored' => 'gray',
                                        default => 'danger',
                                    }),
                                TextEntry::make('occurrence_count')
                                    ->label(__('mobile_ops.errors.columns.occurrence_count'))
                                    ->formatStateUsing(fn (int $state): string => 'x'.$state)
                                    ->badge()
                                    ->color('gray'),
                            ]),
                        TextEntry::make('message')
                            ->label(__('mobile_ops.errors.columns.message'))
                            ->columnSpanFull()
                            ->copyable(),
                        TextEntry::make('user_notes')
                            ->label(__('mobile_ops.errors.columns.user_notes'))
                            ->visible(fn (?MobileErrorLog $record): bool => ! empty($record?->user_notes))
                            ->columnSpanFull(),
                    ]),

                Section::make(__('mobile_ops.errors.sections.environment'))
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('source')
                                    ->label(__('mobile_ops.errors.columns.source'))
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => __('mobile_ops.errors.source.'.$state)),
                                TextEntry::make('app_version')
                                    ->label(__('mobile_ops.errors.columns.app_version'))
                                    ->formatStateUsing(fn (string $state, MobileErrorLog $record): string => 'v'.$state.($record->app_version_code ? " ({$record->app_version_code})" : '')),
                                TextEntry::make('platform')
                                    ->label(__('mobile_ops.errors.columns.platform'))
                                    ->formatStateUsing(fn (string $state, MobileErrorLog $record): string => trim(ucfirst($state).' '.($record->os_version ?? ''))),
                                TextEntry::make('device_model')
                                    ->label(__('mobile_ops.errors.columns.device'))
                                    ->placeholder(__('mobile_ops.errors.placeholders.none')),
                                TextEntry::make('user.name')
                                    ->label(__('mobile_ops.errors.columns.user'))
                                    ->placeholder(__('mobile_ops.errors.placeholders.guest')),
                                TextEntry::make('school.name')
                                    ->label(__('mobile_ops.errors.columns.school'))
                                    ->placeholder(__('mobile_ops.errors.placeholders.global')),
                                TextEntry::make('route_name')
                                    ->label(__('mobile_ops.errors.columns.route'))
                                    ->formatStateUsing(fn (?string $state, MobileErrorLog $record): string => $state ?? $record->screen_url ?? '-'),
                                TextEntry::make('first_seen_at')
                                    ->label(__('mobile_ops.errors.columns.first_seen_at'))
                                    ->dateTime('d M Y H:i:s'),
                                TextEntry::make('last_seen_at')
                                    ->label(__('mobile_ops.errors.columns.last_seen_at'))
                                    ->dateTime('d M Y H:i:s'),
                            ]),
                    ]),

                Section::make(__('mobile_ops.errors.sections.diagnostics'))
                    ->collapsed(false)
                    ->schema([
                        TextEntry::make('exception_class')
                            ->label(__('mobile_ops.errors.columns.exception_class'))
                            ->placeholder('-')
                            ->copyable(),
                        TextEntry::make('stack_trace')
                            ->label(__('mobile_ops.errors.columns.stack_trace'))
                            ->placeholder('-')
                            ->copyable()
                            ->formatStateUsing(fn (?string $state): ?string => $state)
                            ->extraAttributes(['class' => 'font-mono text-xs whitespace-pre-wrap break-all'])
                            ->columnSpanFull(),
                        TextEntry::make('context')
                            ->label(__('mobile_ops.errors.columns.context'))
                            ->placeholder('-')
                            ->formatStateUsing(fn (mixed $state): string => is_array($state) ? (json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '-') : (string) $state)
                            ->extraAttributes(['class' => 'font-mono text-xs whitespace-pre-wrap break-all'])
                            ->columnSpanFull(),
                        TextEntry::make('breadcrumbs')
                            ->label(__('mobile_ops.errors.columns.breadcrumbs'))
                            ->placeholder('-')
                            ->formatStateUsing(fn (mixed $state): string => is_array($state) ? (json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '-') : (string) $state)
                            ->extraAttributes(['class' => 'font-mono text-xs whitespace-pre-wrap break-all'])
                            ->columnSpanFull(),
                    ]),

                Section::make(__('mobile_ops.errors.sections.resolution'))
                    ->visible(fn (?MobileErrorLog $record): bool => $record !== null && ($record->resolved_at !== null || ! empty($record->resolution_notes)))
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('resolvedBy.name')
                                    ->label(__('mobile_ops.errors.columns.resolved_by'))
                                    ->placeholder('-'),
                                TextEntry::make('resolved_at')
                                    ->label(__('mobile_ops.errors.columns.last_seen_at'))
                                    ->dateTime('d M Y H:i:s')
                                    ->placeholder('-'),
                            ]),
                        TextEntry::make('resolution_notes')
                            ->label(__('mobile_ops.errors.columns.resolution_notes'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference_code')
                    ->label(__('mobile_ops.errors.columns.reference_code'))
                    ->badge()
                    ->color('primary')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('severity')
                    ->label(__('mobile_ops.errors.columns.severity'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('mobile_ops.errors.severity.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'fatal', 'error' => 'danger',
                        'warning' => 'warning',
                        default => 'info',
                    }),
                TextColumn::make('source')
                    ->label(__('mobile_ops.errors.columns.source'))
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => __('mobile_ops.errors.source.'.$state)),
                TextColumn::make('message')
                    ->label(__('mobile_ops.errors.columns.message'))
                    ->limit(55)
                    ->tooltip(fn (MobileErrorLog $record): string => $record->message)
                    ->searchable(),
                TextColumn::make('app_version')
                    ->label(__('mobile_ops.errors.columns.app_version'))
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => 'v'.$state)
                    ->sortable(),
                TextColumn::make('occurrence_count')
                    ->label(__('mobile_ops.errors.columns.occurrence_count'))
                    ->badge()
                    ->color(fn (int $state): string => $state >= 10 ? 'danger' : ($state >= 3 ? 'warning' : 'gray'))
                    ->formatStateUsing(fn (int $state): string => 'x'.$state)
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(__('mobile_ops.errors.columns.user'))
                    ->placeholder(__('mobile_ops.errors.placeholders.guest'))
                    ->searchable(),
                TextColumn::make('school.name')
                    ->label(__('mobile_ops.errors.columns.school'))
                    ->placeholder(__('mobile_ops.errors.placeholders.global'))
                    ->visible(fn (): bool => (bool) auth()->user()?->isSuperAdmin()),
                TextColumn::make('status')
                    ->label(__('mobile_ops.errors.columns.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('mobile_ops.errors.status.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'resolved' => 'success',
                        'investigating' => 'warning',
                        'ignored' => 'gray',
                        default => 'danger',
                    }),
                TextColumn::make('last_seen_at')
                    ->label(__('mobile_ops.errors.columns.last_seen_at'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('last_seen_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('mobile_ops.errors.columns.status'))
                    ->options(fn (): array => __('mobile_ops.errors.status')),
                SelectFilter::make('severity')
                    ->label(__('mobile_ops.errors.columns.severity'))
                    ->options(fn (): array => __('mobile_ops.errors.severity')),
                SelectFilter::make('source')
                    ->label(__('mobile_ops.errors.columns.source'))
                    ->options(fn (): array => __('mobile_ops.errors.source')),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label(__('mobile_ops.errors.actions.view')),
                Action::make('investigate')
                    ->label(__('mobile_ops.errors.actions.investigate'))
                    ->icon('heroicon-o-magnifying-glass')
                    ->color('warning')
                    ->visible(fn (MobileErrorLog $record): bool => $record->status === 'open')
                    ->action(function (MobileErrorLog $record): void {
                        $record->update(['status' => 'investigating']);

                        Notification::make()
                            ->warning()
                            ->title(__('mobile_ops.errors.notifications.investigating'))
                            ->send();
                    }),
                Action::make('resolve')
                    ->label(__('mobile_ops.errors.actions.resolve'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (MobileErrorLog $record): bool => in_array($record->status, ['open', 'investigating'], true))
                    ->schema([
                        Textarea::make('resolution_notes')
                            ->label(__('mobile_ops.errors.actions.resolution_notes_label'))
                            ->placeholder(__('mobile_ops.errors.actions.resolution_notes_placeholder'))
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (MobileErrorLog $record, array $data): void {
                        $record->update([
                            'status' => 'resolved',
                            'resolution_notes' => $data['resolution_notes'],
                            'resolved_by_user_id' => auth()->id(),
                            'resolved_at' => now(),
                        ]);

                        Notification::make()
                            ->success()
                            ->title(__('mobile_ops.errors.notifications.resolved'))
                            ->send();
                    }),
                Action::make('ignore')
                    ->label(__('mobile_ops.errors.actions.ignore'))
                    ->icon('heroicon-o-eye-slash')
                    ->color('gray')
                    ->visible(fn (MobileErrorLog $record): bool => in_array($record->status, ['open', 'investigating'], true))
                    ->requiresConfirmation()
                    ->action(function (MobileErrorLog $record): void {
                        $record->update([
                            'status' => 'ignored',
                            'resolved_by_user_id' => auth()->id(),
                            'resolved_at' => now(),
                        ]);

                        Notification::make()
                            ->info()
                            ->title(__('mobile_ops.errors.notifications.ignored'))
                            ->send();
                    }),
                Action::make('reopen')
                    ->label(__('mobile_ops.errors.actions.reopen'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->visible(fn (MobileErrorLog $record): bool => in_array($record->status, ['resolved', 'ignored'], true))
                    ->requiresConfirmation()
                    ->action(function (MobileErrorLog $record): void {
                        $record->update([
                            'status' => 'open',
                            'resolved_by_user_id' => null,
                            'resolved_at' => null,
                        ]);

                        Notification::make()
                            ->warning()
                            ->title(__('mobile_ops.errors.notifications.reopened'))
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkResolve')
                        ->label(__('mobile_ops.errors.actions.bulk_resolve'))
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(fn (MobileErrorLog $record) => $record->update([
                                'status' => 'resolved',
                                'resolved_by_user_id' => auth()->id(),
                                'resolved_at' => now(),
                            ]));
                        }),
                    BulkAction::make('bulkIgnore')
                        ->label(__('mobile_ops.errors.actions.bulk_ignore'))
                        ->icon('heroicon-o-eye-slash')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(fn (MobileErrorLog $record) => $record->update([
                                'status' => 'ignored',
                                'resolved_by_user_id' => auth()->id(),
                                'resolved_at' => now(),
                            ]));
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMobileErrorLogs::route('/'),
        ];
    }
}
