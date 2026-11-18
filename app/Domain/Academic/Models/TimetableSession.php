<?php

namespace App\Domain\Academic\Models;

use App\Domain\Attendance\Models\SessionAttendance;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Models\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_id
 * @property int $academic_year_id
 * @property int $class_group_id
 * @property int $subject_id
 * @property int|null $teacher_id
 * @property int $day_of_week
 * @property string $start_time
 * @property string $end_time
 * @property string|null $room
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AcademicYear $academicYear
 * @property-read ClassGroup $classGroup
 * @property-read Subject $subject
 * @property-read Person|null $teacher
 */
class TimetableSession extends TenantModel
{
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [
            'attendances' => 'riwayat kehadiran sesi',
        ];
    }

    protected $casts = [
        'day_of_week' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<ClassGroup, $this>
     */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'teacher_id');
    }

    /**
     * @return HasMany<SessionAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }
}
