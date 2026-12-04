<?php

namespace App\Filament\Resources\Anomalies;

use App\Domain\Attendance\Models\Anomaly;
use App\Filament\Resources\Anomalies\Pages\ManageAnomalies;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AnomalyResource extends Resource
{
    protected static ?string $model = Anomaly::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('admin.resources.anomaly');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.anomalies');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.anomalies');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.attendance');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('anomaly.columns.created_at'))
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('anomaly.columns.type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('anomaly.types.'.$state) !== 'anomaly.types.'.$state ? __('anomaly.types.'.$state) : ucfirst(str_replace('_', ' ', $state)))
                    ->color(fn (string $state): string => match ($state) {
                        'impossible_travel' => 'danger',
                        'clock_drift' => 'warning',
                        'unknown_credential' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('severity')
                    ->label(__('anomaly.columns.severity'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('anomaly.severity.'.$state) !== 'anomaly.severity.'.$state ? __('anomaly.severity.'.$state) : ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'critical' => 'danger',
                        'high' => 'warning',
                        'medium' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('device.name')
                    ->label(__('anomaly.columns.device'))
                    ->placeholder('-'),
                TextColumn::make('person.name')
                    ->label(__('anomaly.columns.person'))
                    ->placeholder(__('anomaly.columns.unidentified'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('anomaly.columns.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('anomaly.status.'.$state) !== 'anomaly.status.'.$state ? __('anomaly.status.'.$state) : ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'resolved' => 'success',
                        'investigating' => 'warning',
                        'dismissed' => 'gray',
                        default => 'danger',
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(fn (): array => __('anomaly.status')),
                SelectFilter::make('severity')
                    ->options(fn (): array => __('anomaly.severity')),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label(__('anomaly.actions.resolve'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Anomaly $record): bool => $record->status === 'pending' || $record->status === 'investigating')
                    ->schema([
                        Textarea::make('resolution_notes')
                            ->label(__('anomaly.actions.resolution_notes'))
                            ->required(),
                    ])
                    ->action(function (Anomaly $record, array $data): void {
                        $record->update([
                            'status' => 'resolved',
                            'resolution_notes' => $data['resolution_notes'],
                            'resolved_by_user_id' => auth()->id(),
                            'resolved_at' => now(),
                        ]);
                    }),
                Action::make('dismiss')
                    ->label(__('anomaly.actions.dismiss'))
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->visible(fn (Anomaly $record): bool => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->action(function (Anomaly $record): void {
                        $record->update([
                            'status' => 'dismissed',
                            'resolved_by_user_id' => auth()->id(),
                            'resolved_at' => now(),
                        ]);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAnomalies::route('/'),
        ];
    }
}
