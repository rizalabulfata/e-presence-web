<?php

namespace App\Domain\Attendance\Models;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Shared\Models\TenantModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int|null $academic_year_id
 * @property string $date
 * @property string $type
 * @property string|null $description
 * @property bool $is_school_day
 * @property int|null $custom_schedule_id
 * @property-read AcademicYear|null $academicYear
 * @property-read Schedule|null $customSchedule
 */
class CalendarDay extends TenantModel
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_school_day' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function customSchedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'custom_schedule_id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeSchoolDays(Builder $query): Builder
    {
        return $query->where('is_school_day', true);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeHolidays(Builder $query): Builder
    {
        return $query->where('type', 'holiday');
    }
}
