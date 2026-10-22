<?php

namespace App\Policies;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Roster\Models\Person;
use App\Models\User;

class ClassGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->isTeacher() || $user->hasRole(['super_admin', 'school_admin', 'attendance_admin', 'homeroom_teacher', 'subject_teacher']);
    }

    public function view(User $user, ClassGroup $classGroup): bool
    {
        if ($user->school_id && $classGroup->school_id !== $user->school_id) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->isSchoolAdmin() || $user->hasRole(['super_admin', 'school_admin', 'attendance_admin'])) {
            return true;
        }

        $person = $user->person ?? Person::where('user_id', $user->id)->first();
        if (! $person) {
            return false;
        }

        if ($user->hasRole('homeroom_teacher') || $user->isTeacher()) {
            if ($classGroup->homeroom_teacher_id === $person->id) {
                return true;
            }
        }

        if ($user->hasRole('subject_teacher')) {
            return $classGroup->timetableSessions()->where('teacher_id', $person->id)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function update(User $user, ClassGroup $classGroup): bool
    {
        if ($user->school_id && $classGroup->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }

    public function delete(User $user, ClassGroup $classGroup): bool
    {
        if ($user->school_id && $classGroup->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }
}
