<?php

namespace App\Filament\Resources\Students\Tables;

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Services\CardService;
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
                    ->placeholder('Belum ada kartu')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('activeCard.status')
                    ->label('Status Kartu')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? (IdentifierStatus::tryFrom($state)?->label() ?? $state) : 'Tanpa Kartu')
                    ->color(fn ($state) => $state ? (IdentifierStatus::tryFrom($state)?->color() ?? 'gray') : 'danger'),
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
