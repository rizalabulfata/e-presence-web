<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Models\TenantModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int $level
 * @property string $name
 * @property-read Collection<int, ClassGroup> $classGroups
 */
class Grade extends TenantModel
{
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [
            'classGroups' => 'rombongan belajar',
        ];
    }

    protected function casts(): array
    {
        return [
            'level' => 'integer',
        ];
    }

    /**
     * @return HasMany<ClassGroup, $this>
     */
    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }
}
