<?php

declare(strict_types=1);

namespace App\Domain\Authorization\Services;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Roster\Models\Person;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DataScope
{
    public const SCOPE_ALL = 'all';

    public const SCOPE_OWN_CLASSES = 'own_classes';

    public const SCOPE_OWN_SESSIONS = 'own_sessions';

    public const SCOPE_SELF = 'self';

    public const SCOPE_CHILDREN = 'children';

    public const SCOPE_NONE = 'none';

    /**
     * Resolve the primary data scope for the user.
     */
    public function resolve(?User $user = null): string
    {
        $user ??= auth()->user();

        if (! $user) {
            return self::SCOPE_NONE;
        }

        if ($user->isSuperAdmin() || $user->hasRole(['super_admin', 'school_admin', 'attendance_admin']) || $user->isSchoolAdmin()) {
            return self::SCOPE_ALL;
        }

        if ($user->hasRole('homeroom_teacher')) {
            return self::SCOPE_OWN_CLASSES;
        }

        if ($user->hasRole('subject_teacher')) {
            return self::SCOPE_OWN_SESSIONS;
        }

        if ($user->hasRole('guardian')) {
            return self::SCOPE_CHILDREN;
        }

        if ($user->hasRole('staff') || $user->hasRole('gate_operator')) {
            return self::SCOPE_SELF;
        }

        if ($user->isTeacher()) {
            return self::SCOPE_OWN_CLASSES;
        }

        return self::SCOPE_NONE;
    }

    /**
     * Check if user has global or whole-school scope.
     */
    public function isWholeSchool(?User $user = null): bool
    {
        return $this->resolve($user) === self::SCOPE_ALL;
    }

    /**
     * Get the associated Person model for the user.
     */
    public function getPerson(?User $user = null): ?Person
    {
        $user ??= auth()->user();

        if (! $user) {
            return null;
        }

        return $user->person ?? Person::where('user_id', $user->id)->first();
    }

    /**
     * Get class group IDs that the user has homeroom responsibility for.
     *
     * @return array<int>
     */
    public function getHomeroomClassGroupIds(?User $user = null): array
    {
        $person = $this->getPerson($user);

        if (! $person) {
            return [];
        }

        return ClassGroup::where('homeroom_teacher_id', $person->id)->pluck('id')->all();
    }

    /**
     * Get class group IDs that the user teaches via timetable sessions.
     *
     * @return array<int>
     */
    public function getTeachingClassGroupIds(?User $user = null): array
    {
        $person = $this->getPerson($user);

        if (! $person) {
            return [];
        }

        return TimetableSession::where('teacher_id', $person->id)
            ->where('is_active', true)
            ->pluck('class_group_id')
            ->unique()
            ->all();
    }

    /**
     * Get all accessible class group IDs for the teacher.
     *
     * @return array<int>
     */
    public function getAllowedClassGroupIds(?User $user = null): array
    {
        $homeroom = $this->getHomeroomClassGroupIds($user);
        $teaching = $this->getTeachingClassGroupIds($user);

        return array_values(array_unique(array_merge($homeroom, $teaching)));
    }

    /**
     * Scope ClassGroup queries.
     */
    public function scopeClassGroups(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if (! $user || $this->isWholeSchool($user)) {
            return $query;
        }

        $person = $this->getPerson($user);
        if (! $person) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('homeroom_teacher') && ! $user->hasRole('subject_teacher')) {
            return $query->where('homeroom_teacher_id', $person->id);
        }

        $allowedIds = $this->getAllowedClassGroupIds($user);

        return $query->whereIn($query->getModel()->qualifyColumn('id'), $allowedIds);
    }

    /**
     * Scope Student (Person type=student) queries.
     */
    public function scopeStudents(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if (! $user || $this->isWholeSchool($user)) {
            return $query;
        }

        $person = $this->getPerson($user);
        if (! $person) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('homeroom_teacher') && ! $user->hasRole('subject_teacher')) {
            $homeroomIds = $this->getHomeroomClassGroupIds($user);

            return $query->whereIn($query->getModel()->qualifyColumn('class_group_id'), $homeroomIds);
        }

        $allowedIds = $this->getAllowedClassGroupIds($user);

        return $query->whereIn($query->getModel()->qualifyColumn('class_group_id'), $allowedIds);
    }

    /**
     * Scope TimetableSession queries.
     */
    public function scopeTimetableSessions(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if (! $user || $this->isWholeSchool($user)) {
            return $query;
        }

        $person = $this->getPerson($user);
        if (! $person) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) use ($person, $user) {
            $q->where('teacher_id', $person->id);

            if ($user->hasRole('homeroom_teacher')) {
                $homeroomIds = $this->getHomeroomClassGroupIds($user);
                if (! empty($homeroomIds)) {
                    $q->orWhereIn('class_group_id', $homeroomIds);
                }
            }
        });
    }

    /**
     * Scope Attendance queries (AttendanceDay / AttendanceEvent).
     */
    public function scopeAttendance(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if (! $user || $this->isWholeSchool($user)) {
            return $query;
        }

        $person = $this->getPerson($user);
        if (! $person) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('guardian') && $user->guardian) {
            $childIds = $user->guardian->persons()->pluck('persons.id')->all();

            return $query->whereIn('person_id', $childIds);
        }

        if ($user->hasRole('staff') && ! $user->hasRole(['homeroom_teacher', 'subject_teacher'])) {
            return $query->where('person_id', $person->id);
        }

        $allowedIds = $this->getAllowedClassGroupIds($user);

        return $query->whereHas('person', fn (Builder $p) => $p->whereIn('class_group_id', $allowedIds));
    }

    /**
     * Scope LeaveRequest queries.
     */
    public function scopeLeaveRequests(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if (! $user || $this->isWholeSchool($user)) {
            return $query;
        }

        $person = $this->getPerson($user);
        if (! $person) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('guardian') && $user->guardian) {
            $childIds = $user->guardian->persons()->pluck('persons.id')->all();

            return $query->whereIn('person_id', $childIds);
        }

        if ($user->hasRole('staff') && ! $user->hasRole(['homeroom_teacher', 'subject_teacher'])) {
            return $query->where('person_id', $person->id);
        }

        $allowedIds = $this->getAllowedClassGroupIds($user);

        return $query->whereHas('person', fn (Builder $p) => $p->whereIn('class_group_id', $allowedIds));
    }
}
