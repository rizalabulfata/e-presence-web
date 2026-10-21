<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Models\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $academic_year_id
 * @property int $grade_id
 * @property string $name
 * @property int|null $homeroom_teacher_id
 * @property-read AcademicYear $academicYear
 * @property-read Grade $grade
 */
class ClassGroup extends TenantModel
{
    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<Grade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }
}
