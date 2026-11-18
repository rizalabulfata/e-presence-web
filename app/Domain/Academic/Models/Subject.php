<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Models\TenantModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_id
 * @property string $code
 * @property string $name
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Subject extends TenantModel
{
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [
            'sessions' => 'jadwal pelajaran',
        ];
    }

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * @return HasMany<TimetableSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(TimetableSession::class);
    }
}
