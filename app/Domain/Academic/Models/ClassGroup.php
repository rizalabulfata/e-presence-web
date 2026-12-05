<?php

namespace App\Domain\Academic\Models;

use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Models\TenantModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int $academic_year_id
 * @property int $grade_id
 * @property string $name
 * @property int|null $homeroom_teacher_id
 * @property-read AcademicYear $academicYear
 * @property-read Grade $grade
 * @property-read Person|null $homeroomTeacher
 * @property-read Collection<int, Person> $students
 */
class ClassGroup extends TenantModel
{
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [
            'students' => 'siswa',
            'timetableSessions' => 'jadwal pelajaran',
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
     * @return BelongsTo<Grade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'homeroom_teacher_id');
    }

    /**
     * @return HasMany<Person, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Person::class, 'class_group_id')->where('type', 'student');
    }

    /**
     * @return HasMany<TimetableSession, $this>
     */
    public function timetableSessions(): HasMany
    {
        return $this->hasMany(TimetableSession::class);
    }
}
