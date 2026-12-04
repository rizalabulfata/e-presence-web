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
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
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
use Illuminate\Support\Facades\DB;

class UnassignedCardsQueue extends Page implements HasForms, HasTable
{
    use HasPageShield;
    use InteractsWithForms;
    use InteractsWithTable;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedInboxStack;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.roster');
    }

    public static function getNavigationLabel(): string
    {
        return __('card.queue.nav');
    }

    public function getTitle(): string
    {
        return __('card.queue.title');
    }

    public function getSubheading(): ?string
    {
        return __('card.queue.subheading');
    }

    protected string $view = 'filament.pages.unassigned-cards-queue';

    protected static ?int $navigationSort = 4;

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
            ->columns([
                TextColumn::make('credential_hash')
                    ->label(__('card.queue.col_hash'))
                    ->fontFamily(FontFamily::Mono)
                    ->formatStateUsing(fn (string $state): string => substr($state, 0, 16).'...')
                    ->tooltip(fn (string $state): string => $state)
                    ->copyable()
                    ->copyMessage(__('card.queue.copied_message'))
                    ->searchable(),

                TextColumn::make('scan_count')
                    ->label(__('card.queue.col_scan_count'))
                    ->badge()
                    ->color('warning')
                    ->sortable(),

                TextColumn::make('first_seen_at')
                    ->label(__('card.queue.col_first_seen'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('last_seen_at')
                    ->label(__('card.queue.col_last_seen'))
                    ->dateTime('d M Y H:i')
                    ->since()
                    ->sortable(),

                TextColumn::make('device_id')
                    ->label(__('card.queue.col_device'))
                    ->badge()
                    ->color('gray'),
            ])
            ->recordActions([
                Action::make('assign')
                    ->label(__('card.queue.assign_action'))
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->modalHeading(__('card.queue.assign_modal_heading'))
                    ->modalDescription(fn ($record) => __('card.queue.assign_modal_desc', [
                        'hash' => substr($record->credential_hash, 0, 16),
                        'count' => $record->scan_count,
                    ]))
                    ->modalWidth('lg')
                    ->form([
                        Select::make('person_id')
                            ->label(__('card.queue.select_person_label'))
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
                                        $role = $p->type === 'student'
                                            ? ($p->classGroup?->name ?? __('card.queue.role_student'))
                                            : __('card.queue.role_staff');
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
                            ->label(__('card.queue.card_number_label'))
                            ->placeholder(__('card.queue.card_number_placeholder'))
                            ->maxLength(50),
                    ])
                    ->action(function (array $data, AttendanceEvent $record) use ($schoolId): void {
                        $this->executeAssign($record->credential_hash, (int) $data['person_id'], $data['card_number'] ?? null, $schoolId);
                    }),

                Action::make('ignore')
                    ->label(__('card.queue.ignore_action'))
                    ->icon('heroicon-o-eye-slash')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading(__('card.queue.ignore_modal_heading'))
                    ->modalDescription(__('card.queue.ignore_modal_desc'))
                    ->action(function (AttendanceEvent $record) use ($schoolId): void {
                        $this->executeIgnore($record->credential_hash, $schoolId);
                    }),
            ])
            ->emptyStateHeading(__('card.queue.empty_heading'))
            ->emptyStateDescription(__('card.queue.empty_desc'))
            ->emptyStateIcon('heroicon-o-check-circle');
    }

    protected function executeAssign(string $hash, int $personId, ?string $cardNumber, int $schoolId): void
    {
        $person = Person::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->find($personId);

        if (! $person) {
            Notification::make()->title(__('card.queue.person_not_found'))->danger()->send();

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
                'reason' => __('card.queue.reason_replaced_from_queue'),
                'channel' => CardChannel::Admin->value,
                'actor_type' => 'user',
                'actor_id' => auth()->id(),
            ]);
        }

        if ($existingIdentifier) {
            $existingIdentifier->update([
                'person_id' => $person->id,
                'status' => IdentifierStatus::Active->value,
                'card_number' => $cardNumber ?: $existingIdentifier->card_number,
                'assigned_at' => now(),
                'assigned_by' => auth()->id(),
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
                'assigned_by' => auth()->id(),
                'registration_channel' => CardChannel::Admin->value,
            ]);
            $identifierId = $newId->id;
        }

        IdentifierStatusHistory::create([
            'school_id' => $schoolId,
            'identifier_id' => $identifierId,
            'from_status' => IdentifierStatus::Unassigned->value,
            'to_status' => IdentifierStatus::Active->value,
            'reason' => __('card.queue.reason_assigned_from_queue'),
            'channel' => CardChannel::Admin->value,
            'actor_type' => 'user',
            'actor_id' => auth()->id(),
        ]);

        AttendanceEvent::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('credential_hash', $hash)
            ->update([
                'raw_payload->ignored' => true,
            ]);

        SyncChange::create([
            'school_id' => $schoolId,
            'entity_type' => 'identifier',
            'entity_id' => (string) $identifierId,
            'operation' => 'created',
            'payload' => ['reason' => 'assigned_from_queue', 'credential_hash' => $hash],
        ]);

        Notification::make()
            ->title(__('card.queue.notif_assigned_title'))
            ->body(__('card.queue.notif_assigned_body', ['name' => $person->name]))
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
            ->title(__('card.queue.notif_ignored_title'))
            ->body(__('card.queue.notif_ignored_body'))
            ->info()
            ->send();
    }
}
