<?php

namespace App\Domain\Sync\Models;

use App\Domain\Shared\Models\TenantModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property int $id
 * @property int $school_id
 * @property string $entity_type
 * @property string $entity_id
 * @property string $operation
 * @property array<string, mixed>|null $payload
 * @property CarbonImmutable $created_at
 */
class SyncChange extends TenantModel
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Scope to fetch changes since a given monotonic cursor ID.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeSinceCursor(Builder $query, int $cursorId, int $limit = 100): Builder
    {
        return $query->where('id', '>', $cursorId)->orderBy('id', 'asc')->limit($limit);
    }
}
