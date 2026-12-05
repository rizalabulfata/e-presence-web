<?php

declare(strict_types=1);

namespace App\Filament\Resources\CardReports;

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Models\CardReport;
use App\Domain\Card\Services\CardService;
use App\Filament\Resources\CardReports\Pages\ListCardReports;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CardReportResource extends Resource
{
    protected static ?string $model = CardReport::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedExclamationCircle;

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return __('card.loss_report.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('card.loss_report.label');
    }

    public static function getNavigationLabel(): string
    {
        return __('card.loss_report.label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.roster');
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
                    ->label(__('card.loss_report.col_date'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('identifier.person.name')
                    ->label(__('card.loss_report.col_student'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('identifier.card_number')
                    ->label(__('card.loss_report.col_card_number'))
                    ->badge()
                    ->color('gray')
                    ->placeholder(__('card.loss_report.no_label')),

                TextColumn::make('guardian.name')
                    ->label(__('card.loss_report.col_reporter'))
                    ->searchable(),

                TextColumn::make('reason')
                    ->label(__('card.loss_report.col_reason'))
                    ->limit(45)
                    ->tooltip(fn (CardReport $record): ?string => $record->reason),

                TextColumn::make('status')
                    ->label(__('card.loss_report.col_status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'danger',
                        'resolved' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open' => __('card.loss_report.status_open'),
                        'resolved' => __('card.loss_report.status_resolved'),
                        default => $state,
                    }),

                TextColumn::make('resolver.name')
                    ->label(__('card.loss_report.col_resolver'))
                    ->placeholder('-'),

                TextColumn::make('resolved_at')
                    ->label(__('card.loss_report.col_resolved_at'))
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('card.loss_report.filter_status'))
                    ->options([
                        'open' => __('card.loss_report.status_open'),
                        'resolved' => __('card.loss_report.status_resolved'),
                    ]),
            ])
            ->recordActions([
                Action::make('reinstate')
                    ->label(__('card.loss_report.action_reinstate'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('card.loss_report.modal_reinstate_heading'))
                    ->modalDescription(__('card.loss_report.modal_reinstate_desc'))
                    ->visible(fn (CardReport $record): bool => $record->status === 'open' && ($record->identifier?->isSuspended() ?? false) && (auth()->user()?->can('identifier.reinstate') ?? true))
                    ->action(function (CardReport $record, CardService $cardService): void {
                        if ($record->identifier) {
                            $cardService->reinstate($record->identifier, CardChannel::Admin, auth()->user());
                        }

                        $record->update([
                            'status' => 'resolved',
                            'resolved_by' => auth()->id(),
                            'resolved_at' => now(),
                        ]);

                        Notification::make()
                            ->title(__('card.loss_report.notif_reinstated_title'))
                            ->success()
                            ->send();
                    }),

                Action::make('resolve')
                    ->label(__('card.loss_report.action_resolve'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading(__('card.loss_report.modal_resolve_heading'))
                    ->modalDescription(__('card.loss_report.modal_resolve_desc'))
                    ->visible(fn (CardReport $record): bool => $record->status === 'open')
                    ->action(function (CardReport $record): void {
                        $record->update([
                            'status' => 'resolved',
                            'resolved_by' => auth()->id(),
                            'resolved_at' => now(),
                        ]);

                        Notification::make()
                            ->title(__('card.loss_report.notif_resolved_title'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCardReports::route('/'),
        ];
    }
}
