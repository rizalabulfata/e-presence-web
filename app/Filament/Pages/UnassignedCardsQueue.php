<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Models\IdentifierStatusHistory;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Sync\Models\SyncChange;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UnassignedCardsQueue extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedInboxStack;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.roster');
    }

    protected static ?string $navigationLabel = 'Antrean Kartu Belum Terdaftar';

    protected static ?string $title = 'Antrean Kartu Belum Terdaftar';

    public function getSubheading(): ?string
    {
        return 'Daftar scan kartu RFID yang belum terdaftar di sistem. Anda dapat langsung menugaskannya ke siswa atau staf.';
    }

    protected string $view = 'filament.pages.unassigned-cards-queue';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && ($user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.assign'));
    }

    public function table(Table $table): Table
    {
        $schoolId = app(CurrentSchool::class)->get();

        return $table
            ->query(
                AttendanceEvent::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->whereIn('reject_reason', ['unrecognized_credential', 'card_unassigned'])
                    ->where(function ($q) {
                        $q->whereNull('raw_payload->ignored')
                            ->orWhere('raw_payload->ignored', false);
                    })
                    ->select([
                        DB::raw('max(id) as id'),
                        'credential_hash',
                        DB::raw('count(*) as scan_count'),
                        DB::raw('min(scanned_at) as first_seen_at'),
                        DB::raw('max(scanned_at) as last_seen_at'),
                        DB::raw('max(device_id) as device_id'),
                    ])
                    ->groupBy('credential_hash')
                    ->orderByDesc('last_seen_at')
            )
            ->recordKey(fn ($record) => $record->credential_hash)
            ->columns([
                TextColumn::make('credential_hash')
                    ->label('Hash Kredensial')
                    ->fontFamily(FontFamily::Mono)
                    ->formatStateUsing(fn (string $state): string => substr($state, 0, 16).'...')
                    ->tooltip(fn (string $state): string => $state)
                    ->copyable()
                    ->copyMessage('Hash kartu disalin')
                    ->searchable(),

                TextColumn::make('scan_count')
                    ->label('Jumlah Scan')
                    ->badge()
                    ->color('warning')
                    ->sortable(),

                TextColumn::make('first_seen_at')
                    ->label('Pertama Dilihat')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('last_seen_at')
                    ->label('Terakhir Dilihat')
                    ->dateTime('d M Y H:i')
                    ->since()
                    ->sortable(),

                TextColumn::make('device_id')
                    ->label('Terminal Kiosk')
                    ->badge()
                    ->color('gray'),
            ])
            ->recordActions([
                Action::make('assign')
                    ->label('Tugaskan Pemilik')
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->modalHeading('Tugaskan Kartu ke Siswa atau Staf')
                    ->modalDescription(fn ($record) => 'Menugaskan kartu dengan hash '.substr($record->credential_hash, 0, 16).'... (telah discan '.$record->scan_count.' kali).')
                    ->modalWidth('lg')
                    ->form([
                        Select::make('person_id')
                            ->label('Pilih Siswa atau Staf')
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search) use ($schoolId) {
                                return Person::withoutSchoolScope()
                                    ->where('school_id', $schoolId)
                                    ->where('status', 'active')
                                    ->where(function ($q) use ($search) {
                                        $q->where('name', 'like', "%{$search}%")
                                            ->orWhere('identifier_number', 'like', "%{$search}%");
                                    })
                                    ->limit(30)
                                    ->get()
                                    ->mapWithKeys(function ($p) {
                                        $role = $p->type === 'student' ? ($p->classGroup?->name ?? 'Siswa') : 'Staf/Guru';
                                        $nis = $p->identifier_number ? " ({$p->identifier_number})" : '';

                                        return [$p->id => "{$p->name}{$nis} - {$role}"];
                                    })
                                    ->toArray();
                            })
                            ->getOptionLabelUsing(function ($value) {
                                $p = Person::withoutSchoolScope()->find($value);

                                return $p ? "{$p->name} ({$p->identifier_number})" : null;
                            })
                            ->required(),

                        TextInput::make('card_number')
                            ->label('Nomor Fisik Kartu (Label)')
                            ->placeholder('Opsional (misal: 10045)')
                            ->maxLength(50),
                    ])
                    ->action(function (array $data, AttendanceEvent $record) use ($schoolId): void {
                        $this->executeAssign($record->credential_hash, (int) $data['person_id'], $data['card_number'] ?? null, $schoolId);
                    }),

                Action::make('ignore')
                    ->label('Abaikan')
                    ->icon('heroicon-o-eye-slash')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Abaikan Kartu Ini?')
                    ->modalDescription('Kartu ini akan disembunyikan dari antrean dan tidak akan ditampilkan lagi.')
                    ->action(function (AttendanceEvent $record) use ($schoolId): void {
                        $this->executeIgnore($record->credential_hash, $schoolId);
                    }),
            ])
            ->emptyStateHeading('Antrean Kosong')
            ->emptyStateDescription('Tidak ada scan kartu yang belum terdaftar saat ini. Semua kartu yang discan di gerbang telah dikenali.')
            ->emptyStateIcon('heroicon-o-check-circle');
    }

    protected function executeAssign(string $hash, int $personId, ?string $cardNumber, int $schoolId): void
    {
        $person = Person::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->find($personId);

        if (! $person) {
            Notification::make()->title('Pengguna tidak ditemukan')->danger()->send();

            return;
        }

        $existingIdentifier = Identifier::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('credential_hash', $hash)
            ->first();

        // Check if person already has an active card, and replace it cleanly
        $activeCard = Identifier::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('person_id', $person->id)
            ->where('status', IdentifierStatus::Active->value)
            ->first();

        if ($activeCard) {
            $activeCard->update([
                'status' => IdentifierStatus::Replaced->value,
                'status_changed_at' => now(),
            ]);

            IdentifierStatusHistory::create([
                'school_id' => $schoolId,
                'identifier_id' => $activeCard->id,
                'from_status' => IdentifierStatus::Active->value,
                'to_status' => IdentifierStatus::Replaced->value,
                'reason' => 'Diganti dengan kartu dari antrean unassigned',
                'channel' => CardChannel::Admin->value,
                'actor_user_id' => Auth::id(),
            ]);
        }

        if ($existingIdentifier) {
            $existingIdentifier->update([
                'person_id' => $person->id,
                'status' => IdentifierStatus::Active->value,
                'card_number' => $cardNumber ?: $existingIdentifier->card_number,
                'assigned_at' => now(),
                'assigned_by_user_id' => Auth::id(),
                'registration_channel' => CardChannel::Admin->value,
            ]);
            $identifierId = $existingIdentifier->id;
        } else {
            $newId = Identifier::create([
                'school_id' => $schoolId,
                'person_id' => $person->id,
                'type' => 'rfid_card',
                'credential_hash' => $hash,
                'card_number' => $cardNumber,
                'status' => IdentifierStatus::Active->value,
                'assigned_at' => now(),
                'assigned_by_user_id' => Auth::id(),
                'registration_channel' => CardChannel::Admin->value,
            ]);
            $identifierId = $newId->id;
        }

        IdentifierStatusHistory::create([
            'school_id' => $schoolId,
            'identifier_id' => $identifierId,
            'from_status' => IdentifierStatus::Unassigned->value,
            'to_status' => IdentifierStatus::Active->value,
            'reason' => 'Ditugaskan dari antrean kartu unassigned',
            'channel' => CardChannel::Admin->value,
            'actor_user_id' => Auth::id(),
        ]);

        AttendanceEvent::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('credential_hash', $hash)
            ->update([
                'raw_payload->ignored' => true,
            ]);

        SyncChange::record(
            schoolId: $schoolId,
            changeType: 'identifier_snapshot_invalidated',
            entityType: 'identifier',
            entityId: $identifierId,
            payload: ['reason' => 'assigned_from_queue', 'credential_hash' => $hash]
        );

        Notification::make()
            ->title('Kartu Berhasil Ditugaskan')
            ->body("Kartu telah aktif untuk {$person->name}.")
            ->success()
            ->send();
    }

    protected function executeIgnore(string $hash, int $schoolId): void
    {
        AttendanceEvent::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('credential_hash', $hash)
            ->update([
                'raw_payload->ignored' => true,
            ]);

        Notification::make()
            ->title('Kartu Diabaikan')
            ->body('Kartu ini telah disembunyikan dari antrean.')
            ->info()
            ->send();
    }
}
