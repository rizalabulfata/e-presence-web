<?php

namespace App\Policies;

use App\Domain\Academic\Models\ClassGroup;
use App\Models\User;

class ClassGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin() || $user->isTeacher();
    }

    public function view(User $user, ClassGroup $classGroup): bool
    {
        if ($user->school_id && $classGroup->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin() || $user->isTeacher();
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
