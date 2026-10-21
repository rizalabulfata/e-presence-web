<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Models\TenantModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $school_id
 * @property string $name
 * @property string $start_date
 * @property string $end_date
 * @property bool $is_active
 * @property-read Collection<int, Semester> $semesters
 * @property-read Collection<int, ClassGroup> $classGroups
 */
class AcademicYear extends TenantModel
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * @return HasMany<Semester, $this>
     */
    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }

    /**
     * @return HasMany<ClassGroup, $this>
     */
    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }
}
