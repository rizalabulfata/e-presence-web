<?php

namespace App\Policies;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Roster\Models\Person;
use App\Models\User;

class ClassGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->isFoundation()
            || $user->isSchoolAdmin()
            || $user->isTeacher()
            || $user->hasRole([
                RoleEnum::SuperAdmin->value,
                RoleEnum::Foundation->value,
                RoleEnum::SchoolAdmin->value,
                RoleEnum::Staff->value,
                RoleEnum::HomeroomTeacher->value,
            ]);
    }

    public function view(User $user, ClassGroup $classGroup): bool
    {
        if ($user->school_id && $classGroup->school_id !== $user->school_id) {
            return false;
        }

        if ($user->isSuperAdmin()
            || $user->isFoundation()
            || $user->isSchoolAdmin()
            || $user->hasRole([
                RoleEnum::SuperAdmin->value,
                RoleEnum::Foundation->value,
                RoleEnum::SchoolAdmin->value,
                RoleEnum::Staff->value,
            ])) {
            return true;
        }

        $person = $user->person ?? Person::where('user_id', $user->id)->first();
        if (! $person) {
            return false;
        }

        if ($user->hasRole(RoleEnum::HomeroomTeacher->value) || $user->isTeacher()) {
            if ($classGroup->homeroom_teacher_id === $person->id) {
                return true;
            }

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
