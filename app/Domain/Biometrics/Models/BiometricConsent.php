<?php

namespace App\Domain\Biometrics\Models;

use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Models\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_id
 * @property int $person_id
 * @property int|null $guardian_id
 * @property string $scope
 * @property string $status
 * @property Carbon|null $granted_at
 * @property Carbon|null $revoked_at
 * @property string|null $evidence_path
 * @property string|null $revoked_reason
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Person $person
 * @property-read Guardian|null $guardian
 */
class BiometricConsent extends TenantModel
{
    protected $casts = [
        'granted_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * @return BelongsTo<Guardian, $this>
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /**
     * Check if consent is currently active and unrevoked.
     */
    public function isActive(): bool
    {
        return $this->status === 'granted' && $this->revoked_at === null;
    }
}
