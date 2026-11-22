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
                    ->label('Foto')
                    ->circular()
                    ->defaultImageUrl(fn () => 'https://ui-avatars.com/api/?background=6366f1&color=fff&name=Student'),
                TextColumn::make('identifier_number')
                    ->label('NIS / NISN')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->label('Nama Lengkap')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('activeCard.card_number')
                    ->label('No. Kartu RFID')
                    ->state(function (Person $record): ?string {
                        $card = $record->activeCard;
                        if (! $card) {
                            return null;
                        }

                        return ! empty($card->card_number)
                            ? $card->card_number
                            : (! empty($card->raw_preview) ? "UID: {$card->raw_preview}" : 'Tanpa No. Fisik');
                    })
                    ->description(function (Person $record): ?string {
                        $card = $record->activeCard;
                        if ($card && ! empty($card->card_number) && ! empty($card->raw_preview)) {
                            return "UID: {$card->raw_preview}";
                        }

                        return null;
                    })
                    ->placeholder('Belum ada kartu')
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
                    ->label('Status Kartu')
                    ->badge()
                    ->state(fn (Person $record): string => $record->activeCard?->status ?? 'none')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'none' => 'Tanpa Kartu',
                        default => IdentifierStatus::tryFrom($state)?->label() ?? ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'none' => 'gray',
                        default => IdentifierStatus::tryFrom($state)?->color() ?? 'gray',
                    }),
                TextColumn::make('gender')
                    ->label('L/P')
                    ->formatStateUsing(fn (string $state): string => $state === 'male' ? 'L' : 'P')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'male' ? 'info' : 'warning'),
                TextColumn::make('classGroup.name')
                    ->label('Kelas')
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->color('primary'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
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
                    ->label('Filter Kelas'),
                SelectFilter::make('card_status')
                    ->label('Status Kartu RFID')
                    ->options([
                        'has_active' => 'Memiliki Kartu Aktif',
                        'no_card' => 'Belum Memiliki Kartu',
                        'suspended' => 'Kartu Ditangguhkan',
                        'blocked' => 'Kartu Diblokir',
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
                    ->options([
                        'active' => 'Aktif',
                        'inactive' => 'Tidak Aktif',
                        'graduated' => 'Lulus',
                        'transferred' => 'Pindah',
                    ])
                    ->label('Filter Status'),
                SelectFilter::make('gender')
                    ->options([
                        'male' => 'Laki-laki',
                        'female' => 'Perempuan',
                    ])
                    ->label('Filter Jenis Kelamin'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_block_cards')
                        ->label('Blokir Kartu Massal')
                        ->icon(Heroicon::OutlinedShieldExclamation)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Blokir Kartu Massal')
                        ->modalDescription('Semua kartu aktif milik siswa terpilih akan diblokir permanen.')
                        ->schema([
                            TextInput::make('reason')
                                ->label('Alasan Pemblokiran')
                                ->placeholder('cth. Penggantian massal / pembatalan kartu')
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
                                ->title("{$count} kartu aktif berhasil diblokir.")
                                ->danger()
                                ->send();
                        })
                        ->visible(fn (): bool => auth()->user()?->isSuperAdmin() || auth()->user()?->isSchoolAdmin() || (auth()->user()?->can('identifier.block') ?? false)),

                    BulkAction::make('bulk_retire_cards')
                        ->label('Purnatugaskan (Retire) Kartu')
                        ->icon(Heroicon::OutlinedArchiveBoxXMark)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading('Purnatugaskan Kartu Massal')
                        ->modalDescription('Semua kartu aktif milik siswa terpilih akan dinonaktifkan (retired), misalnya karena kelulusan.')
                        ->schema([
                            TextInput::make('reason')
                                ->label('Alasan Pensiun/Purnatugas')
                                ->default('Kelulusan siswa')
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
                                ->title("{$count} kartu aktif berhasil dipurnatugaskan (retired).")
                                ->success()
                                ->send();
                        })
                        ->visible(fn (): bool => auth()->user()?->isSuperAdmin() || auth()->user()?->isSchoolAdmin() || (auth()->user()?->can('identifier.retire') ?? false)),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
