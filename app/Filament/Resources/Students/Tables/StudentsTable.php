<?php

namespace App\Filament\Resources\Students\Tables;

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')
                    ->label(__('roster.students.col_photo'))
                    ->circular()
                    ->defaultImageUrl(fn () => 'https://ui-avatars.com/api/?background=6366f1&color=fff&name=Student'),
                TextColumn::make('identifier_number')
                    ->label(__('roster.students.col_id'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->label(__('roster.students.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('activeCard.card_number')
                    ->label(__('roster.students.col_card_number'))
                    ->state(function (Person $record): ?string {
                        $card = $record->activeCard;
                        if (! $card) {
                            return null;
                        }

                        return ! empty($card->card_number)
                            ? $card->card_number
                            : (! empty($card->raw_preview) ? "UID: {$card->raw_preview}" : __('roster.students.no_physical_number'));
                    })
                    ->description(function (Person $record): ?string {
                        $card = $record->activeCard;
                        if ($card && ! empty($card->card_number) && ! empty($card->raw_preview)) {
                            return "UID: {$card->raw_preview}";
                        }

                        return null;
                    })
                    ->placeholder(__('roster.students.no_card_placeholder'))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('activeCard', function (Builder $q) use ($search) {
                            $q->where('card_number', 'like', "%{$search}%")
                                ->orWhere('raw_preview', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy(
                            Identifier::selectRaw('COALESCE(card_number, raw_preview)')
                                ->whereColumn('person_id', 'persons.id')
                                ->where('type', 'rfid_card')
                                ->where('status', 'active')
                                ->whereNull('deleted_at')
                                ->limit(1),
                            $direction
                        );
                    }),
                TextColumn::make('activeCard.status')
                    ->label(__('roster.students.col_card_status'))
                    ->badge()
                    ->state(fn (Person $record): string => $record->activeCard?->status ?? 'none')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'none' => __('roster.students.no_card_badge'),
                        default => IdentifierStatus::tryFrom($state)?->label() ?? ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'none' => 'gray',
                        default => IdentifierStatus::tryFrom($state)?->color() ?? 'gray',
                    }),
                TextColumn::make('gender')
                    ->label(__('roster.students.col_gender_short'))
                    ->formatStateUsing(fn (string $state): string => $state === 'male' ? __('roster.students.gender_short_male') : __('roster.students.gender_short_female'))
                    ->badge()
                    ->color(fn (string $state): string => $state === 'male' ? 'info' : 'warning'),
                TextColumn::make('classGroup.name')
                    ->label(__('roster.students.col_class'))
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->color('primary'),
                TextColumn::make('status')
                    ->label(__('admin.common.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('roster.status.'.$state) !== 'roster.status.'.$state ? __('roster.status.'.$state) : ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'gray',
                        'graduated' => 'info',
                        'transferred' => 'warning',
                        default => 'secondary',
                    }),
            ])
            ->filters([
                SelectFilter::make('class_group_id')
                    ->relationship('classGroup', 'name')
                    ->label(__('roster.students.filter_class')),
                SelectFilter::make('card_status')
                    ->label(__('roster.students.filter_card_status'))
                    ->options([
                        'has_active' => __('roster.students.card_has_active'),
                        'no_card' => __('roster.students.card_none'),
                        'suspended' => __('roster.students.card_suspended'),
                        'blocked' => __('roster.students.card_blocked'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'has_active' => $query->whereHas('cards', fn ($q) => $q->where('status', 'active')),
                            'no_card' => $query->whereDoesntHave('cards', fn ($q) => $q->where('status', 'active')),
                            'suspended' => $query->whereHas('cards', fn ($q) => $q->where('status', 'suspended')),
                            'blocked' => $query->whereHas('cards', fn ($q) => $q->where('status', 'blocked')),
                            default => $query,
                        };
                    }),
                SelectFilter::make('status')
                    ->options(fn (): array => __('roster.status'))
                    ->label(__('roster.students.filter_status')),
                SelectFilter::make('gender')
                    ->options(fn (): array => __('roster.gender'))
                    ->label(__('roster.students.filter_gender')),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_block_cards')
                        ->label(__('roster.students.bulk_block_label'))
                        ->icon(Heroicon::OutlinedShieldExclamation)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading(__('roster.students.bulk_block_heading'))
                        ->modalDescription(__('roster.students.bulk_block_desc'))
                        ->schema([
                            TextInput::make('reason')
                                ->label(__('roster.students.block_reason_label'))
                                ->placeholder(__('roster.students.block_reason_placeholder'))
                                ->required()
                                ->maxLength(255),
                        ])
                        ->action(function (Collection $records, array $data, CardService $cardService): void {
                            $count = 0;
                            foreach ($records as $person) {
                                $activeCard = $person->cards()->where('status', IdentifierStatus::Active->value)->first();
                                if ($activeCard) {
                                    $cardService->block($activeCard, $data['reason'], CardChannel::Admin, auth()->user());
                                    $count++;
                                }
                            }
                            Notification::make()
                                ->title(__('roster.students.bulk_block_done', ['count' => $count]))
                                ->danger()
                                ->send();
                        })
                        ->visible(fn (): bool => auth()->user()?->isSuperAdmin() || auth()->user()?->isSchoolAdmin() || (auth()->user()?->can('identifier.block') ?? false)),

                    BulkAction::make('bulk_retire_cards')
                        ->label(__('roster.students.bulk_retire_label'))
                        ->icon(Heroicon::OutlinedArchiveBoxXMark)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading(__('roster.students.bulk_retire_heading'))
                        ->modalDescription(__('roster.students.bulk_retire_desc'))
                        ->schema([
                            TextInput::make('reason')
                                ->label(__('roster.students.retire_reason_label'))
                                ->default(fn (): string => __('roster.students.retire_reason_default'))
                                ->required()
                                ->maxLength(255),
                        ])
                        ->action(function (Collection $records, array $data, CardService $cardService): void {
                            $count = 0;
                            foreach ($records as $person) {
                                $activeCard = $person->cards()->where('status', IdentifierStatus::Active->value)->first();
                                if ($activeCard) {
                                    $cardService->retire($activeCard, $data['reason'], CardChannel::Admin, auth()->user());
                                    $count++;
                                }
                            }
                            Notification::make()
                                ->title(__('roster.students.bulk_retire_done', ['count' => $count]))
                                ->success()
                                ->send();
                        })
                        ->visible(fn (): bool => auth()->user()?->isSuperAdmin() || auth()->user()?->isSchoolAdmin() || (auth()->user()?->can('identifier.retire') ?? false)),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
