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
 * @property string $unique_code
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

    protected static function booted(): void
    {
        static::creating(function (Subject $subject) {
            if (blank($subject->unique_code)) {
                $subject->unique_code = static::generateUniqueCode();
            }
        });
    }

    /**
     * Generate a unique code formatted as 3 lowercase character blocks (e.g. abc-def-ghj).
     */
    public static function generateUniqueCode(): string
    {
        do {
            $chars = 'abcdefghijklmnopqrstuvwxyz';
            $p1 = substr(str_shuffle($chars), 0, 3);
            $p2 = substr(str_shuffle($chars), 0, 3);
            $p3 = substr(str_shuffle($chars), 0, 3);
            $code = "{$p1}-{$p2}-{$p3}";
        } while (static::where('unique_code', $code)->exists());

        return $code;
    }

    /**
     * @return HasMany<TimetableSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(TimetableSession::class);
    }
}
