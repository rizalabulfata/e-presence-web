<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Exceptions\CannotDeleteRecordException;
use App\Domain\Shared\Models\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int $academic_year_id
 * @property string $name
 * @property int $order
 * @property string $start_date
 * @property string $end_date
 * @property bool $is_active
 * @property-read AcademicYear $academicYear
 */
class Semester extends TenantModel
{
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [];
    }

    public function canBeDeleted(): array
    {
        if ($this->is_active) {
            return [
                'canDelete' => false,
                'reason' => 'Tidak dapat menghapus semester yang sedang aktif.',
            ];
        }

        return [
            'canDelete' => true,
            'reason' => null,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function ($semester) {
            if ($semester->is_active) {
                throw new CannotDeleteRecordException(
                    $semester,
                    'is_active',
                    1,
                    'Tidak dapat menghapus semester yang sedang aktif.'
                );
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'order' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
