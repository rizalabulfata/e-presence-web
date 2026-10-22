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
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UnassignedCardsQueue extends Page
{
    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedInboxStack;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.roster');
    }

    protected static ?string $navigationLabel = 'Antrean Kartu Belum Terdaftar';

    protected static ?string $title = 'Antrean Kartu Belum Terdaftar (Unassigned Queue)';

    protected string $view = 'filament.pages.unassigned-cards-queue';

    protected static ?int $navigationSort = 4;

    public ?string $selectedHash = null;

    public ?int $selectedPersonId = null;

    public ?string $cardNumber = null;

    public bool $isAssignModalOpen = false;

    public string $personSearchQuery = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && ($user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.assign'));
    }

    /**
     * @return Collection<int, object>
     */
    public function getQueueItemsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        return AttendanceEvent::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->whereIn('reject_reason', ['unrecognized_credential', 'card_unassigned'])
            ->where(function ($q) {
                $q->whereNull('raw_payload->ignored')
                    ->orWhere('raw_payload->ignored', false);
            })
            ->select([
                'credential_hash',
                DB::raw('count(*) as scan_count'),
                DB::raw('min(scanned_at) as first_seen_at'),
                DB::raw('max(scanned_at) as last_seen_at'),
                DB::raw('max(device_id) as device_id'),
            ])
            ->groupBy('credential_hash')
            ->orderByDesc('last_seen_at')
            ->get();
    }

    public function openAssignModal(string $hash): void
    {
        $this->selectedHash = $hash;
        $this->selectedPersonId = null;
        $this->cardNumber = null;
        $this->personSearchQuery = '';
        $this->isAssignModalOpen = true;
    }

    public function closeAssignModal(): void
    {
        $this->isAssignModalOpen = false;
        $this->selectedHash = null;
        $this->selectedPersonId = null;
    }

    public function getAvailablePersonsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        $query = Person::where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereDoesntHave('cards', fn ($q) => $q->where('status', 'active'));

        if (! empty($this->personSearchQuery)) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->personSearchQuery}%")
                    ->orWhere('identifier_number', 'like', "%{$this->personSearchQuery}%");
            });
        }

        return $query->limit(20)->get();
    }

    public function assignCard(): void
    {
        if (! $this->selectedHash || ! $this->selectedPersonId) {
            Notification::make()->title('Pilih pengguna terlebih dahulu')->warning()->send();

            return;
        }

        $schoolId = app(CurrentSchool::class)->get();
        $person = Person::withoutSchoolScope()->where('school_id', $schoolId)->find($this->selectedPersonId);

        if (! $person) {
            Notification::make()->title('Pengguna tidak ditemukan')->danger()->send();

            return;
        }

        DB::transaction(function () use ($schoolId, $person) {
            $identifier = Identifier::withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->where('credential_hash', $this->selectedHash)
                ->first();

            $actor = auth()->user();

            if ($identifier) {
                $fromStatus = $identifier->status;
                $identifier->update([
                    'person_id' => $person->id,
                    'card_number' => $this->cardNumber ?? $identifier->card_number,
                    'status' => IdentifierStatus::Active->value,
                    'assigned_at' => now(),
                    'assigned_by' => $actor?->id,
                    'registration_channel' => CardChannel::Admin->value,
                    'status_changed_at' => now(),
                    'status_changed_by' => $actor?->id,
                ]);
            } else {
                $fromStatus = null;
                $identifier = Identifier::withoutSchoolScope()->create([
                    'school_id' => $schoolId,
                    'person_id' => $person->id,
                    'type' => 'rfid_card',
                    'card_number' => $this->cardNumber,
                    'credential_hash' => $this->selectedHash,
                    'status' => IdentifierStatus::Active->value,
                    'assigned_at' => now(),
                    'assigned_by' => $actor?->id,
                    'registration_channel' => CardChannel::Admin->value,
                    'status_changed_at' => now(),
                    'status_changed_by' => $actor?->id,
                ]);
            }

            // History
            IdentifierStatusHistory::withoutSchoolScope()->create([
                'school_id' => $schoolId,
                'identifier_id' => $identifier->id,
                'from_status' => $fromStatus,
                'to_status' => IdentifierStatus::Active->value,
                'reason' => 'Penugasan dari antrean kartu tak dikenal',
                'actor_type' => $actor ? get_class($actor) : null,
                'actor_id' => $actor?->id,
                'channel' => CardChannel::Admin->value,
                'created_at' => now(),
            ]);

            // SyncChange
            SyncChange::create([
                'school_id' => $schoolId,
                'entity_type' => 'identifier',
                'entity_id' => (string) $identifier->id,
                'operation' => 'created',
                'payload' => [
                    'id' => $identifier->id,
                    'person_id' => $identifier->person_id,
                    'type' => $identifier->type,
                    'credential_hash' => $identifier->credential_hash,
                    'status' => $identifier->status,
                    'card_number' => $identifier->card_number,
                    'is_active' => true,
                    'tombstone' => false,
                ],
            ]);

            // Mark events as resolved
            AttendanceEvent::withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->where('credential_hash', $this->selectedHash)
                ->whereIn('reject_reason', ['unrecognized_credential', 'card_unassigned'])
                ->update([
                    'person_id' => $person->id,
                    'identifier_id' => $identifier->id,
                    'raw_payload' => DB::raw("JSON_SET(COALESCE(raw_payload, '{}'), '$.assigned_from_queue', true)"),
                ]);
        });

        $this->closeAssignModal();

        Notification::make()
            ->title('Kartu Berhasil Ditugaskan')
            ->body("Kartu berhasil ditugaskan ke {$person->name}.")
            ->success()
            ->send();
    }

    public function ignoreHash(string $hash): void
    {
        $schoolId = app(CurrentSchool::class)->get();

        AttendanceEvent::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('credential_hash', $hash)
            ->whereIn('reject_reason', ['unrecognized_credential', 'card_unassigned'])
            ->update([
                'raw_payload' => DB::raw("JSON_SET(COALESCE(raw_payload, '{}'), '$.ignored', true)"),
            ]);

        Notification::make()
            ->title('Kartu Diabaikan')
            ->body('Event kartu tak dikenal ini telah diabaikan dari antrean.')
            ->info()
            ->send();
    }
}
