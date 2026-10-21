<?php

namespace App\Domain\Attendance\Models;

use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Models\TenantModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int|null $device_id
 * @property int|null $person_id
 * @property int|null $identifier_id
 * @property string $client_event_id
 * @property string $credential_hash
 * @property CarbonImmutable $scanned_at
 * @property CarbonImmutable $received_at
 * @property int $device_drift_seconds
 * @property string $status
 * @property string|null $reject_reason
 * @property string $source
 * @property array<string, mixed>|null $raw_payload
 * @property CarbonImmutable $created_at
 * @property-read Device|null $device
 * @property-read Person|null $person
 * @property-read Identifier|null $identifier
 */
class AttendanceEvent extends TenantModel
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
            'received_at' => 'datetime',
            'created_at' => 'datetime',
            'device_drift_seconds' => 'integer',
            'raw_payload' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * @return BelongsTo<Identifier, $this>
     */
    public function identifier(): BelongsTo
    {
        return $this->belongsTo(Identifier::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('status', 'accepted');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', 'rejected');
    }
}
