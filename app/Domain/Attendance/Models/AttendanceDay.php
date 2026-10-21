<?php

namespace App\Domain\Attendance\Models;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Models\TenantModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $school_id
 * @property int $person_id
 * @property int|null $academic_year_id
 * @property string $date
 * @property string $status
 * @property int|null $first_in_event_id
 * @property int|null $last_out_event_id
 * @property CarbonImmutable|null $in_time
 * @property CarbonImmutable|null $out_time
 * @property int $late_minutes
 * @property int $early_departure_minutes
 * @property bool $is_manual_override
 * @property string|null $notes
 * @property-read Person $person
 * @property-read AcademicYear|null $academicYear
 * @property-read AttendanceEvent|null $firstInEvent
 * @property-read AttendanceEvent|null $lastOutEvent
 * @property-read Collection<int, AttendanceAdjustment> $adjustments
 */
class AttendanceDay extends TenantModel
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'in_time' => 'datetime',
            'out_time' => 'datetime',
            'late_minutes' => 'integer',
            'early_departure_minutes' => 'integer',
            'is_manual_override' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<AttendanceEvent, $this>
     */
    public function firstInEvent(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'first_in_event_id');
    }

    /**
     * @return BelongsTo<AttendanceEvent, $this>
     */
    public function lastOutEvent(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'last_out_event_id');
    }

    /**
     * @return HasMany<AttendanceAdjustment, $this>
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(AttendanceAdjustment::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePresent(Builder $query): Builder
    {
        return $query->whereIn('status', ['present', 'late']);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeLate(Builder $query): Builder
    {
        return $query->where('status', 'late');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAbsent(Builder $query): Builder
    {
        return $query->where('status', 'absent');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->where('date', $date);
    }
}
