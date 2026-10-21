<?php

namespace App\Domain\Roster\Models;

use App\Domain\Shared\Models\TenantModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $person_id
 * @property string $type
 * @property string $credential_hash
 * @property string|null $raw_preview
 * @property string $status
 * @property CarbonImmutable $assigned_at
 * @property CarbonImmutable|null $revoked_at
 * @property-read Person $person
 */
class Identifier extends TenantModel
{
    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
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
