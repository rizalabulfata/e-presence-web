<?php

namespace App\Domain\Device\Models;

use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Models\TenantModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property string $device_uuid
 * @property string $name
 * @property string|null $location
 * @property string $type
 * @property string $status
 * @property string|null $token_hash
 * @property CarbonImmutable|null $last_heartbeat_at
 * @property CarbonImmutable|null $last_sync_at
 * @property string|null $client_version
 */
class Device extends TenantModel
{
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [
            'attendanceEvents' => 'riwayat rekaman presensi',
        ];
    }

    protected function casts(): array
    {
        return [
            'last_heartbeat_at' => 'datetime',
            'last_sync_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<AttendanceEvent, $this>
     */
    public function attendanceEvents(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOnline(Builder $query): Builder
    {
        return $query->where('status', 'online');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeKiosks(Builder $query): Builder
    {
        return $query->where('type', 'kiosk');
    }

    public function markHeartbeat(?string $version = null): void
    {
        $this->update([
            'status' => 'online',
            'last_heartbeat_at' => now(),
            'client_version' => $version ?? $this->client_version,
        ]);
    }
}
