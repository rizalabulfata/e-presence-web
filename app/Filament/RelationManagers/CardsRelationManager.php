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

class CardsRelationManager extends RelationManager
{
    protected static string $relationship = 'cards';

    protected static ?string $title = 'Kartu Akses (RFID)';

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
                    ->label('Nomor Kartu')
                    ->state(fn (Identifier $record): string => ! empty($record->card_number)
                        ? $record->card_number
                        : (! empty($record->raw_preview) ? "UID: {$record->raw_preview}" : 'Tanpa Nomor')
                    )
                    ->description(fn (Identifier $record): ?string => (! empty($record->card_number) && ! empty($record->raw_preview))
                        ? "UID: {$record->raw_preview}"
                        : null
                    )
                    ->placeholder('Tanpa Nomor')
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
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(function (string $state): string {
                        return IdentifierStatus::tryFrom($state)?->label() ?? $state;
                    })
                    ->color(function (string $state): string {
                        return IdentifierStatus::tryFrom($state)?->color() ?? 'gray';
                    }),

                TextColumn::make('assigned_at')
                    ->label('Diterbitkan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('registration_channel')
                    ->label('Jalur')
                    ->badge()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status_reason')
                    ->label('Catatan Status')
                    ->limit(40)
                    ->placeholder('-'),

                TextColumn::make('status_changed_at')
                    ->label('Waktu Perubahan')
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('assigned_at', 'desc')
            ->headerActions([
                Action::make('assign')
                    ->label('Tugaskan Kartu')
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->color('primary')
                    ->visible(fn () => auth()->user()?->can('identifier.assign') ?? false)
                    ->schema([
                        TextInput::make('card_number')
                            ->label('Nomor Fisik Kartu (Opsional)')
                            ->placeholder('cth. CRD-00123')
                            ->maxLength(100),

                        TextInput::make('raw_uid')
                            ->label('Pindai Kartu RFID (Scan Input)')
                            ->required()
                            ->autofocus()
                            ->helperText('Tempelkan kartu pada scanner reader USB atau ketik UID kartu.'),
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
                                ->title('Kartu Berhasil Ditugaskan')
                                ->success()
                                ->send();
                        } catch (DuplicateCardException $e) {
                            $canLookupOwner = auth()->user()?->can('identifier.lookup_owner') ?? false;
                            $message = $canLookupOwner
                                ? $e->getMessage()
                                : 'Kartu fisik ini sudah aktif atau terdaftar untuk pengguna lain.';

                            Notification::make()
                                ->title('Gagal Menugaskan Kartu')
                                ->body($message)
                                ->danger()
                                ->send();
                        } catch (ActiveCardLimitExceededException|InvalidCardStateException $e) {
                            Notification::make()
                                ->title('Gagal Menugaskan Kartu')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->recordActions([
                Action::make('replace')
                    ->label('Ganti Kartu')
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
                            ->label('Alasan Penggantian')
                            ->required()
                            ->placeholder('cth. Kartu hilang, kartu patah/rusak fisik')
                            ->maxLength(255),

                        TextInput::make('raw_uid')
                            ->label('Pindai Kartu Baru')
                            ->required()
                            ->autofocus()
                            ->helperText('Tempelkan kartu pengganti pada reader.'),

                        TextInput::make('card_number')
                            ->label('Nomor Fisik Kartu Baru (Opsional)')
                            ->placeholder('cth. CRD-00124')
                            ->maxLength(100),

                        Select::make('new_old_status')
                            ->label('Status Kartu Lama')
                            ->options([
                                IdentifierStatus::Replaced->value => 'Diganti (Tidak Aktif)',
                                IdentifierStatus::Blocked->value => 'Diblokir Permanen (Hilang/Dicuri)',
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
                                ->title('Kartu Berhasil Diganti')
                                ->success()
                                ->send();
                        } catch (DuplicateCardException $e) {
                            $canLookupOwner = auth()->user()?->can('identifier.lookup_owner') ?? false;
                            $message = $canLookupOwner
                                ? $e->getMessage()
                                : 'Kartu fisik pengganti sudah aktif atau terdaftar untuk pengguna lain.';

                            Notification::make()
                                ->title('Gagal Mengganti Kartu')
                                ->body($message)
                                ->danger()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal Mengganti Kartu')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('suspend')
                    ->label('Tangguhkan')
                    ->icon(Heroicon::OutlinedPauseCircle)
                    ->color('warning')
                    ->visible(fn (Identifier $record) => $record->isActive() && (auth()->user()?->can('identifier.block') ?? false))
                    ->schema([
                        TextInput::make('reason')
                            ->label('Alasan Penangguhan')
                            ->required()
                            ->placeholder('cth. Laporan kartu tertinggal / hilang sementara')
                            ->maxLength(255),
                    ])
                    ->action(function (Identifier $record, array $data, CardService $cardService): void {
                        $cardService->suspend($record, $data['reason'], CardChannel::Admin, auth()->user());
                        Notification::make()->title('Kartu Ditangguhkan')->warning()->send();
                    }),

                Action::make('reinstate')
                    ->label('Aktifkan Kembali')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Identifier $record) => $record->isSuspended() && (auth()->user()?->can('identifier.reinstate') ?? false))
                    ->requiresConfirmation()
                    ->action(function (Identifier $record, CardService $cardService): void {
                        $cardService->reinstate($record, CardChannel::Admin, auth()->user());
                        Notification::make()->title('Kartu Diaktifkan Kembali')->success()->send();
                    }),

                Action::make('block')
                    ->label('Blokir Permanen')
                    ->icon(Heroicon::OutlinedShieldExclamation)
                    ->color('danger')
                    ->visible(function (Identifier $record): bool {
                        $canBlock = auth()->user()?->can('identifier.block') ?? false;

                        return $canBlock && ($record->isActive() || $record->isSuspended());
                    })
                    ->schema([
                        TextInput::make('reason')
                            ->label('Alasan Pemblokiran')
                            ->required()
                            ->placeholder('cth. Kartu hilang permanen / dicuri')
                            ->maxLength(255),
                    ])
                    ->action(function (Identifier $record, array $data, CardService $cardService): void {
                        $cardService->block($record, $data['reason'], CardChannel::Admin, auth()->user());
                        Notification::make()->title('Kartu Berhasil Diblokir Permanen')->danger()->send();
                    }),

                Action::make('retire')
                    ->label('Pensiunkan')
                    ->icon(Heroicon::OutlinedArchiveBoxXMark)
                    ->color('gray')
                    ->visible(fn (Identifier $record) => ! $record->isRetired() && (auth()->user()?->can('identifier.retire') ?? false))
                    ->schema([
                        TextInput::make('reason')
                            ->label('Alasan Pensiun')
                            ->required()
                            ->placeholder('cth. Siswa lulus / staf mutasi')
                            ->maxLength(255),
                    ])
                    ->action(function (Identifier $record, array $data, CardService $cardService): void {
                        $cardService->retire($record, $data['reason'], CardChannel::Admin, auth()->user());
                        Notification::make()->title('Kartu Berhasil Dipensiunkan')->info()->send();
                    }),
            ]);
    }
}
