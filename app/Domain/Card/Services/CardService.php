<?php

declare(strict_types=1);

namespace App\Domain\Card\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Exceptions\ActiveCardLimitExceededException;
use App\Domain\Card\Exceptions\DuplicateCardException;
use App\Domain\Card\Exceptions\InvalidCardStateException;
use App\Domain\Card\Models\CardBatch;
use App\Domain\Card\Models\IdentifierStatusHistory;
use App\Domain\Notification\Jobs\SendPushNotificationJob;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Sync\Models\SyncChange;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CardService
{
    public function __construct(
        protected HashRfidUidService $hashService,
        protected AuditLogger $auditLogger
    ) {}

    /**
     * Assign an RFID card to a person (CRD-R1, CRD-R2).
     */
    public function assign(
        Person $person,
        string $rawUid,
        ?string $cardNumber = null,
        CardChannel $channel = CardChannel::Admin,
        ?User $actor = null
    ): Identifier {
        $actor ??= auth()->user();
        $schoolId = $person->school_id;

        // CRD-R1: Person can have at most ONE active RFID card
        $existingActive = Identifier::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('person_id', $person->id)
            ->where('type', 'rfid_card')
            ->where('status', IdentifierStatus::Active->value)
            ->first();

        if ($existingActive) {
            throw new ActiveCardLimitExceededException(
                "Siswa atau pegawai ini sudah memiliki kartu aktif (#{$existingActive->card_number}). Gunakan fitur ganti kartu (replace)."
            );
        }

        $hashData = $this->hashService->hash($rawUid);
        $hash = $hashData['hash'];

        // CRD-R2: Check if this card hash is already active or in-use in the school
        $conflict = Identifier::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('credential_hash', $hash)
            ->whereIn('status', [
                IdentifierStatus::Active->value,
                IdentifierStatus::Suspended->value,
                IdentifierStatus::Blocked->value,
            ])
            ->with('person')
            ->first();

        if ($conflict) {
            $ownerName = $conflict->person?->name ?? 'Pengguna Lain';
            throw new DuplicateCardException(
                "Kartu fisik ini sudah aktif atau terdaftar untuk {$ownerName}.",
                $conflict
            );
        }

        return DB::transaction(function () use ($person, $hashData, $cardNumber, $channel, $actor, $schoolId) {
            // Check if there was an unassigned blank card in stock for this hash
            $identifier = Identifier::withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->where('credential_hash', $hashData['hash'])
                ->where('status', IdentifierStatus::Unassigned->value)
                ->first();

            $fromStatus = $identifier ? IdentifierStatus::Unassigned->value : null;

            if ($identifier) {
                $identifier->update([
                    'person_id' => $person->id,
                    'card_number' => $cardNumber ?? $identifier->card_number,
                    'status' => IdentifierStatus::Active->value,
                    'assigned_at' => now(),
                    'assigned_by' => $actor?->id,
                    'registration_channel' => $channel->value,
                    'status_changed_at' => now(),
                    'status_changed_by' => $actor?->id,
                ]);
            } else {
                $identifier = Identifier::withoutSchoolScope()->create([
                    'school_id' => $schoolId,
                    'person_id' => $person->id,
                    'type' => 'rfid_card',
                    'card_number' => $cardNumber,
                    'credential_hash' => $hashData['hash'],
                    'raw_preview' => $hashData['preview'],
                    'status' => IdentifierStatus::Active->value,
                    'assigned_at' => now(),
                    'assigned_by' => $actor?->id,
                    'registration_channel' => $channel->value,
                    'status_changed_at' => now(),
                    'status_changed_by' => $actor?->id,
                ]);
            }

            // CRD-R9: Record status history
            $this->recordHistory($identifier, $fromStatus, IdentifierStatus::Active->value, 'Penugasan kartu baru', $channel, $actor);

            // Sync change for kiosks
            $this->publishSyncChange($identifier, 'created');

            // Audit log
            $this->auditLogger->log('card.assigned', $identifier, null, [
                'person_id' => $person->id,
                'card_number' => $cardNumber,
                'channel' => $channel->value,
            ], $schoolId);

            return $identifier;
        });
    }

    /**
     * Replace an active card with a new one atomically (CRD-R3).
     */
    public function replace(
        Identifier $oldIdentifier,
        string $newRawUid,
        string $reason,
        ?string $newCardNumber = null,
        CardChannel $channel = CardChannel::Admin,
        ?User $actor = null,
        ?IdentifierStatus $newOldStatus = null
    ): Identifier {
        $actor ??= auth()->user();
        $schoolId = $oldIdentifier->school_id;
        $person = $oldIdentifier->person;

        $newHashData = $this->hashService->hash($newRawUid);
        $newHash = $newHashData['hash'];

        // Ensure new card is not in use elsewhere
        $conflict = Identifier::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('credential_hash', $newHash)
            ->whereIn('status', [
                IdentifierStatus::Active->value,
                IdentifierStatus::Suspended->value,
                IdentifierStatus::Blocked->value,
            ])
            ->first();

        if ($conflict) {
            throw new DuplicateCardException(
                'Kartu pengganti sudah terdaftar pada sistem.',
                $conflict
            );
        }

        return DB::transaction(function () use ($oldIdentifier, $newHashData, $reason, $newCardNumber, $channel, $actor, $schoolId, $person, $newOldStatus) {
            // 1. Inactivate old card (CRD-R3)
            $oldStatus = $oldIdentifier->status;
            $resolvedOldStatus = $newOldStatus?->value ?? (
                strtolower($reason) === 'stolen'
                    ? IdentifierStatus::Blocked->value
                    : IdentifierStatus::Replaced->value
            );

            $oldIdentifier->update([
                'status' => $resolvedOldStatus,
                'status_reason' => $reason,
                'status_changed_at' => now(),
                'status_changed_by' => $actor?->id,
            ]);

            $this->recordHistory($oldIdentifier, $oldStatus, $resolvedOldStatus, $reason, $channel, $actor);
            $this->publishSyncChange($oldIdentifier, 'updated');

            // 2. Create new active card
            $newIdentifier = Identifier::withoutSchoolScope()->create([
                'school_id' => $schoolId,
                'person_id' => $person?->id,
                'type' => 'rfid_card',
                'card_number' => $newCardNumber,
                'credential_hash' => $newHashData['hash'],
                'raw_preview' => $newHashData['preview'],
                'status' => IdentifierStatus::Active->value,
                'assigned_at' => now(),
                'assigned_by' => $actor?->id,
                'registration_channel' => $channel->value,
                'status_changed_at' => now(),
                'status_changed_by' => $actor?->id,
            ]);

            $this->recordHistory(
                $newIdentifier,
                null,
                IdentifierStatus::Active->value,
                "Penggantian dari kartu #{$oldIdentifier->id} (alasan: {$reason})",
                $channel,
                $actor
            );

            $this->publishSyncChange($newIdentifier, 'created');

            $this->auditLogger->log('card.replaced', $newIdentifier, [
                'old_identifier_id' => $oldIdentifier->id,
                'old_status' => $resolvedOldStatus,
            ], [
                'new_identifier_id' => $newIdentifier->id,
                'reason' => $reason,
            ], $schoolId);

            $this->notifyGuardianOfCardStatus($newIdentifier, 'replaced', $reason);

            return $newIdentifier;
        });
    }

    /**
     * Temporarily suspend an active card (e.g. reported misplaced/lost).
     */
    public function suspend(
        Identifier $identifier,
        string $reason,
        CardChannel $channel = CardChannel::Admin,
        ?User $actor = null
    ): void {
        $actor ??= auth()->user();

        if (! $identifier->isActive()) {
            throw new InvalidCardStateException("Hanya kartu berstatus aktif yang dapat ditangguhkan. Status saat ini: {$identifier->status}");
        }

        $oldStatus = $identifier->status;
        $identifier->update([
            'status' => IdentifierStatus::Suspended->value,
            'status_reason' => $reason,
            'status_changed_at' => now(),
            'status_changed_by' => $actor?->id,
        ]);

        $this->recordHistory($identifier, $oldStatus, IdentifierStatus::Suspended->value, $reason, $channel, $actor);
        $this->publishSyncChange($identifier, 'updated');

        $this->auditLogger->log('card.suspended', $identifier, ['status' => $oldStatus], [
            'status' => IdentifierStatus::Suspended->value,
            'reason' => $reason,
        ], $identifier->school_id);
    }

    /**
     * Permanently block a card (lost, stolen, security breach).
     */
    public function block(
        Identifier $identifier,
        string $reason,
        CardChannel $channel = CardChannel::Admin,
        ?User $actor = null
    ): void {
        $actor ??= auth()->user();

        $oldStatus = $identifier->status;
        $identifier->update([
            'status' => IdentifierStatus::Blocked->value,
            'status_reason' => $reason,
            'status_changed_at' => now(),
            'status_changed_by' => $actor?->id,
        ]);

        $this->recordHistory($identifier, $oldStatus, IdentifierStatus::Blocked->value, $reason, $channel, $actor);
        $this->publishSyncChange($identifier, 'updated');

        $this->auditLogger->log('card.blocked', $identifier, ['status' => $oldStatus], [
            'status' => IdentifierStatus::Blocked->value,
            'reason' => $reason,
        ], $identifier->school_id);

        $this->notifyGuardianOfCardStatus($identifier, 'blocked', $reason);
    }

    /**
     * Reinstate a temporarily suspended card back to active.
     */
    public function reinstate(
        Identifier $identifier,
        CardChannel $channel = CardChannel::Admin,
        ?User $actor = null
    ): void {
        $actor ??= auth()->user();

        if (! $identifier->isSuspended()) {
            throw new InvalidCardStateException("Hanya kartu yang sedang ditangguhkan yang dapat diaktifkan kembali. Status saat ini: {$identifier->status}");
        }

        // Verify person does not have another active card in the meantime
        if ($identifier->person_id) {
            $otherActive = Identifier::withoutSchoolScope()
                ->where('school_id', $identifier->school_id)
                ->where('person_id', $identifier->person_id)
                ->where('type', 'rfid_card')
                ->where('status', IdentifierStatus::Active->value)
                ->where('id', '!=', $identifier->id)
                ->exists();

            if ($otherActive) {
                throw new ActiveCardLimitExceededException('Siswa/Pegawai ini sudah memiliki kartu aktif pengganti. Tidak dapat mengaktifkan kembali kartu lama.');
            }
        }

        $oldStatus = $identifier->status;
        $identifier->update([
            'status' => IdentifierStatus::Active->value,
            'status_reason' => null,
            'status_changed_at' => now(),
            'status_changed_by' => $actor?->id,
        ]);

        $this->recordHistory($identifier, $oldStatus, IdentifierStatus::Active->value, 'Kartu diaktifkan kembali', $channel, $actor);
        $this->publishSyncChange($identifier, 'updated');

        $this->auditLogger->log('card.reinstated', $identifier, ['status' => $oldStatus], [
            'status' => IdentifierStatus::Active->value,
        ], $identifier->school_id);

        $this->notifyGuardianOfCardStatus($identifier, 'reinstated');
    }

    /**
     * Retire a card upon graduation or resignation (CRD-R6, CRD-R7).
     */
    public function retire(
        Identifier $identifier,
        string $reason,
        CardChannel $channel = CardChannel::Admin,
        ?User $actor = null
    ): void {
        $actor ??= auth()->user();

        $oldStatus = $identifier->status;
        $identifier->update([
            'status' => IdentifierStatus::Retired->value,
            'status_reason' => $reason,
            'status_changed_at' => now(),
            'status_changed_by' => $actor?->id,
        ]);

        $this->recordHistory($identifier, $oldStatus, IdentifierStatus::Retired->value, $reason, $channel, $actor);
        $this->publishSyncChange($identifier, 'updated');

        $this->auditLogger->log('card.retired', $identifier, ['status' => $oldStatus], [
            'status' => IdentifierStatus::Retired->value,
            'reason' => $reason,
        ], $identifier->school_id);
    }

    /**
     * Intake blank cards into stock (CRD-7).
     *
     * @param  array<string>  $rawUids
     */
    public function intakeBatch(
        int $schoolId,
        string $batchName,
        array $rawUids,
        ?User $actor = null
    ): CardBatch {
        $actor ??= auth()->user();

        return DB::transaction(function () use ($schoolId, $batchName, $rawUids, $actor) {
            $batch = CardBatch::create([
                'school_id' => $schoolId,
                'name' => $batchName,
                'quantity' => count($rawUids),
                'received_at' => now(),
                'created_by' => $actor?->id,
            ]);

            foreach ($rawUids as $rawUid) {
                $hashData = $this->hashService->hash($rawUid);

                // Avoid duplicate unassigned or active cards
                $exists = Identifier::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->where('credential_hash', $hashData['hash'])
                    ->exists();

                if (! $exists) {
                    $ident = Identifier::withoutSchoolScope()->create([
                        'school_id' => $schoolId,
                        'person_id' => null,
                        'batch_id' => $batch->id,
                        'type' => 'rfid_card',
                        'credential_hash' => $hashData['hash'],
                        'raw_preview' => $hashData['preview'],
                        'status' => IdentifierStatus::Unassigned->value,
                        'registration_channel' => CardChannel::Admin->value,
                        'status_changed_at' => now(),
                        'status_changed_by' => $actor?->id,
                    ]);

                    $this->recordHistory($ident, null, IdentifierStatus::Unassigned->value, "Penerimaan stok kartu batch {$batchName}", CardChannel::Admin, $actor);
                }
            }

            return $batch;
        });
    }

    /**
     * Record an entry in identifier_status_history (CRD-R9).
     */
    protected function recordHistory(
        Identifier $identifier,
        ?string $fromStatus,
        string $toStatus,
        ?string $reason,
        CardChannel $channel,
        ?User $actor = null
    ): IdentifierStatusHistory {
        return IdentifierStatusHistory::create([
            'school_id' => $identifier->school_id,
            'identifier_id' => $identifier->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason,
            'actor_type' => $actor ? get_class($actor) : null,
            'actor_id' => $actor?->id,
            'channel' => $channel->value,
            'created_at' => now(),
        ]);
    }

    /**
     * Publish a sync change record for scanner kiosks.
     */
    protected function publishSyncChange(Identifier $identifier, string $operation): void
    {
        $isActive = $identifier->isActive();

        SyncChange::create([
            'school_id' => $identifier->school_id,
            'entity_type' => 'identifier',
            'entity_id' => (string) $identifier->id,
            'operation' => $operation,
            'payload' => [
                'id' => $identifier->id,
                'person_id' => $identifier->person_id,
                'type' => $identifier->type,
                'credential_hash' => $identifier->credential_hash,
                'status' => $identifier->status,
                'card_number' => $identifier->card_number,
                'is_active' => $isActive,
                'tombstone' => ! $isActive,
            ],
        ]);
    }

    /**
     * Notify guardians when a student's card is replaced, blocked, or reinstated (CRD-14 / F5-10).
     */
    protected function notifyGuardianOfCardStatus(Identifier $identifier, string $action, ?string $reason = null): void
    {
        $person = $identifier->person;
        if (! $person || $person->type !== 'student') {
            return;
        }

        $school = School::find($identifier->school_id);
        $settings = $school?->settings ?? [];
        if (! ($settings['notify_guardian_card_status'] ?? true)) {
            return;
        }

        $guardians = $person->guardians()->with('pushTokens')->get();
        if ($guardians->isEmpty()) {
            return;
        }

        $childName = $person->short_name;

        foreach ($guardians as $guardian) {
            $address = $guardian->preferred_address;

            foreach ($guardian->pushTokens as $token) {
                if (! $token->is_active) {
                    continue;
                }

                $isIndonesian = ($token->locale ?? 'id') === 'id';

                [$title, $body] = match ($action) {
                    'replaced' => [
                        $isIndonesian ? 'Pembaruan Kartu Siswa' : 'Student Card Replaced',
                        $isIndonesian
                            ? "Kartu presensi {$childName} telah diganti dengan kartu baru (#{$identifier->card_number})."
                            : "{$childName}'s attendance card has been replaced (#{$identifier->card_number}).",
                    ],
                    'blocked' => [
                        $isIndonesian ? 'Kartu Presensi Diblokir' : 'Card Blocked',
                        $isIndonesian
                            ? "Kartu presensi {$childName} (#{$identifier->card_number}) telah diblokir permanen. Alasan: {$reason}."
                            : "{$childName}'s card (#{$identifier->card_number}) has been permanently blocked.",
                    ],
                    'reinstated' => [
                        $isIndonesian ? 'Kartu Presensi Diaktifkan Kembali' : 'Card Reinstated',
                        $isIndonesian
                            ? "Kabar baik {$address}, kartu presensi {$childName} (#{$identifier->card_number}) sudah diaktifkan kembali dan dapat digunakan."
                            : "Good news, {$childName}'s card (#{$identifier->card_number}) is active again.",
                    ],
                    default => [
                        $isIndonesian ? 'Informasi Kartu Presensi' : 'Card Status Update',
                        $isIndonesian ? "Status kartu presensi {$childName} telah diperbarui." : "{$childName}'s card status was updated.",
                    ],
                };

                SendPushNotificationJob::dispatch(
                    $token->id,
                    $title,
                    $body,
                    [
                        'action' => $action,
                        'identifier_id' => (string) $identifier->id,
                        'person_id' => (string) $person->id,
                    ],
                    $identifier->school_id
                );
            }
        }
    }
}
