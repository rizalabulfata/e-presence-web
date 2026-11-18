<?php

declare(strict_types=1);

namespace App\Domain\Roster\Models;

use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Models\CardBatch;
use App\Domain\Card\Models\CardReport;
use App\Domain\Card\Models\IdentifierStatusHistory;
use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Models\TenantModel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int|null $person_id
 * @property string $type
 * @property string|null $card_number
 * @property string $credential_hash
 * @property string|null $raw_preview
 * @property string|null $template_data
 * @property int|null $quality_score
 * @property string $status
 * @property string|null $status_reason
 * @property CarbonImmutable|null $status_changed_at
 * @property int|null $status_changed_by
 * @property CarbonImmutable $assigned_at
 * @property int|null $assigned_by
 * @property string $registration_channel
 * @property int|null $batch_id
 * @property CarbonImmutable|null $revoked_at
 * @property-read Person|null $person
 * @property-read User|null $assigner
 * @property-read User|null $statusChanger
 * @property-read CardBatch|null $batch
 */
class Identifier extends TenantModel
{
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [
            'statusHistories' => 'riwayat status kartu',
            'reports' => 'laporan kartu',
        ];
    }

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'revoked_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'quality_score' => 'integer',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function statusChanger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(CardBatch::class, 'batch_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(IdentifierStatusHistory::class)->orderBy('created_at', 'desc');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CardReport::class)->orderBy('created_at', 'desc');
    }

    public function isActive(): bool
    {
        return $this->status === IdentifierStatus::Active->value;
    }

    public function isSuspended(): bool
    {
        return $this->status === IdentifierStatus::Suspended->value;
    }

    public function isBlocked(): bool
    {
        return $this->status === IdentifierStatus::Blocked->value;
    }

    public function isReplaced(): bool
    {
        return $this->status === IdentifierStatus::Replaced->value;
    }

    public function isRetired(): bool
    {
        return $this->status === IdentifierStatus::Retired->value;
    }

    public function isUnassigned(): bool
    {
        return $this->status === IdentifierStatus::Unassigned->value;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', IdentifierStatus::Active->value);
    }

    public function scopeUnassigned(Builder $query): Builder
    {
        return $query->where('status', IdentifierStatus::Unassigned->value);
    }

    public function scopeRfid(Builder $query): Builder
    {
        return $query->where('type', 'rfid_card');
    }

    /**
     * Static helper to compute the salted cryptographic hash for an RFID UID.
     */
    public static function hashCredential(string $rawUid, ?string $pepper = null): string
    {
        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($rawUid)) ?? '');
        $secret = $pepper ?? config('app.rfid_pepper', env('RFID_PEPPER', 'schoolabsen-default-rfid-pepper'));

        return hash_hmac('sha256', $normalized, $secret);
    }
}
