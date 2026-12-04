<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Exceptions\ActiveCardLimitExceededException;
use App\Domain\Card\Exceptions\DuplicateCardException;
use App\Domain\Card\Exceptions\InvalidCardStateException;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CardsRelationManager extends RelationManager
{
    protected static string $relationship = 'cards';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('card.relation.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        /** @var Person $person */
        $person = $this->getOwnerRecord();

        return $table
            ->recordTitleAttribute('card_number')
            ->columns([
                TextColumn::make('card_number')
                    ->label(__('card.relation.col_card_number'))
                    ->state(fn (Identifier $record): string => ! empty($record->card_number)
                        ? $record->card_number
                        : (! empty($record->raw_preview) ? "UID: {$record->raw_preview}" : __('card.relation.no_number_placeholder'))
                    )
                    ->description(fn (Identifier $record): ?string => (! empty($record->card_number) && ! empty($record->raw_preview))
                        ? "UID: {$record->raw_preview}"
                        : null
                    )
                    ->placeholder(__('card.relation.no_number_placeholder'))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search) {
                            $q->where('card_number', 'like', "%{$search}%")
                                ->orWhere('raw_preview', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderByRaw("COALESCE(card_number, raw_preview) {$direction}");
                    }),

                TextColumn::make('status')
                    ->label(__('card.relation.col_status'))
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        return IdentifierStatus::tryFrom($state)?->label() ?? $state;
                    })
                    ->color(function (string $state): string {
                        return IdentifierStatus::tryFrom($state)?->color() ?? 'gray';
                    }),

                TextColumn::make('assigned_at')
                    ->label(__('card.relation.col_issued'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('registration_channel')
                    ->label(__('card.relation.col_channel'))
                    ->badge()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status_reason')
                    ->label(__('card.relation.col_reason'))
                    ->limit(40)
                    ->placeholder('-'),

                TextColumn::make('status_changed_at')
                    ->label(__('card.relation.col_changed_at'))
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('assigned_at', 'desc')
            ->headerActions([
                Action::make('assign')
                    ->label(__('card.relation.assign_label'))
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->color('primary')
                    ->visible(fn () => auth()->user()?->can('identifier.assign') ?? false)
                    ->schema([
                        TextInput::make('card_number')
                            ->label(__('card.relation.field_card_number_opt'))
                            ->placeholder(__('card.relation.field_card_number_placeholder'))
                            ->maxLength(100),

                        TextInput::make('raw_uid')
                            ->label(__('card.relation.field_scan_label'))
                            ->required()
                            ->autofocus()
                            ->helperText(__('card.relation.field_scan_help')),
                    ])
                    ->action(function (array $data, CardService $cardService) use ($person): void {
                        try {
                            $cardService->assign(
                                $person,
                                $data['raw_uid'],
                                ! empty($data['card_number']) ? $data['card_number'] : null,
                                CardChannel::Admin,
                                auth()->user()
                            );

                            Notification::make()
                                ->title(__('card.relation.notif_assigned_title'))
                                ->success()
                                ->send();
                        } catch (DuplicateCardException $e) {
                            $canLookupOwner = auth()->user()?->can('identifier.lookup_owner') ?? false;
                            $message = $canLookupOwner
                                ? $e->getMessage()
                                : __('card.rapid.err_duplicate_fallback');

                            Notification::make()
                                ->title(__('card.relation.notif_assigned_failed'))
                                ->body($message)
                                ->danger()
                                ->send();
                        } catch (ActiveCardLimitExceededException|InvalidCardStateException $e) {
                            Notification::make()
                                ->title(__('card.relation.notif_assigned_failed'))
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->recordActions([
                Action::make('replace')
                    ->label(__('card.relation.replace_label'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(function (Identifier $record): bool {
                        $canReplace = auth()->user()?->can('identifier.replace') ?? false;

                        return $canReplace && in_array($record->status, [
                            IdentifierStatus::Active->value,
                            IdentifierStatus::Suspended->value,
                            IdentifierStatus::Blocked->value,
                        ], true);
                    })
                    ->schema([
                        TextInput::make('reason')
                            ->label(__('card.relation.field_replace_reason'))
                            ->required()
                            ->placeholder(__('card.relation.field_replace_reason_placeholder'))
                            ->maxLength(255),

                        TextInput::make('raw_uid')
                            ->label(__('card.relation.field_scan_new'))
                            ->required()
                            ->autofocus()
                            ->helperText(__('card.relation.field_scan_new_help')),

                        TextInput::make('card_number')
                            ->label(__('card.relation.field_new_card_number_opt'))
                            ->placeholder(__('card.relation.field_new_card_number_placeholder'))
                            ->maxLength(100),

                        Select::make('new_old_status')
                            ->label(__('card.relation.field_old_status'))
                            ->options([
                                IdentifierStatus::Replaced->value => __('card.relation.old_status_replaced'),
                                IdentifierStatus::Blocked->value => __('card.relation.old_status_blocked'),
                            ])
                            ->default(IdentifierStatus::Replaced->value)
                            ->required(),
                    ])
                    ->action(function (Identifier $record, array $data, CardService $cardService): void {
                        try {
                            $newOldStatus = IdentifierStatus::from($data['new_old_status']);

                            $cardService->replace(
                                oldIdentifier: $record,
                                newRawUid: $data['raw_uid'],
                                reason: $data['reason'],
                                newCardNumber: ! empty($data['card_number']) ? $data['card_number'] : null,
                                channel: CardChannel::Admin,
                                actor: auth()->user(),
                                newOldStatus: $newOldStatus,
                            );

                            Notification::make()
                                ->title(__('card.relation.notif_replaced_title'))
                                ->success()
                                ->send();
                        } catch (DuplicateCardException $e) {
                            $canLookupOwner = auth()->user()?->can('identifier.lookup_owner') ?? false;
                            $message = $canLookupOwner
                                ? $e->getMessage()
                                : __('card.relation.err_duplicate_replace');

                            Notification::make()
                                ->title(__('card.relation.notif_replaced_failed'))
                                ->body($message)
                                ->danger()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title(__('card.relation.notif_replaced_failed'))
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('suspend')
                    ->label(__('card.relation.suspend_label'))
                    ->icon(Heroicon::OutlinedPauseCircle)
                    ->color('warning')
                    ->visible(fn (Identifier $record) => $record->isActive() && (auth()->user()?->can('identifier.block') ?? false))
                    ->schema([
                        TextInput::make('reason')
                            ->label(__('card.relation.field_suspend_reason'))
                            ->required()
                            ->placeholder(__('card.relation.field_suspend_reason_placeholder'))
                            ->maxLength(255),
                    ])
                    ->action(function (Identifier $record, array $data, CardService $cardService): void {
                        $cardService->suspend($record, $data['reason'], CardChannel::Admin, auth()->user());
                        Notification::make()->title(__('card.relation.notif_suspended_title'))->warning()->send();
                    }),

                Action::make('reinstate')
                    ->label(__('card.relation.reinstate_label'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Identifier $record) => $record->isSuspended() && (auth()->user()?->can('identifier.reinstate') ?? false))
                    ->requiresConfirmation()
                    ->action(function (Identifier $record, CardService $cardService): void {
                        $cardService->reinstate($record, CardChannel::Admin, auth()->user());
                        Notification::make()->title(__('card.relation.notif_reinstated_title'))->success()->send();
                    }),

                Action::make('block')
                    ->label(__('card.relation.block_label'))
                    ->icon(Heroicon::OutlinedShieldExclamation)
                    ->color('danger')
                    ->visible(function (Identifier $record): bool {
                        $canBlock = auth()->user()?->can('identifier.block') ?? false;

                        return $canBlock && ($record->isActive() || $record->isSuspended());
                    })
                    ->schema([
                        TextInput::make('reason')
                            ->label(__('card.relation.field_block_reason'))
                            ->required()
                            ->placeholder(__('card.relation.field_block_reason_placeholder'))
                            ->maxLength(255),
                    ])
                    ->action(function (Identifier $record, array $data, CardService $cardService): void {
                        $cardService->block($record, $data['reason'], CardChannel::Admin, auth()->user());
                        Notification::make()->title(__('card.relation.notif_blocked_title'))->danger()->send();
                    }),

                Action::make('retire')
                    ->label(__('card.relation.retire_label'))
                    ->icon(Heroicon::OutlinedArchiveBoxXMark)
                    ->color('gray')
                    ->visible(fn (Identifier $record) => ! $record->isRetired() && (auth()->user()?->can('identifier.retire') ?? false))
                    ->schema([
                        TextInput::make('reason')
                            ->label(__('card.relation.field_retire_reason'))
                            ->required()
                            ->placeholder(__('card.relation.field_retire_reason_placeholder'))
                            ->maxLength(255),
                    ])
                    ->action(function (Identifier $record, array $data, CardService $cardService): void {
                        $cardService->retire($record, $data['reason'], CardChannel::Admin, auth()->user());
                        Notification::make()->title(__('card.relation.notif_retired_title'))->info()->send();
                    }),
            ]);
    }
}
