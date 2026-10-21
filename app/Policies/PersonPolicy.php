<?php

namespace App\Policies;

use App\Domain\Roster\Models\Person;
use App\Models\User;

class PersonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin() || $user->isTeacher();
    }

    public function view(User $user, Person $person): bool
    {
        if ($user->school_id && $person->school_id !== $user->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        if ($user->isTeacher() && $user->person) {
            // Homeroom teacher of this person's class group
            return $person->classGroup && $person->classGroup->homeroom_teacher_id === $user->person->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function update(User $user, Person $person): bool
    {
        if ($user->school_id && $person->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }

    public function delete(User $user, Person $person): bool
    {
        if ($user->school_id && $person->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }
}
