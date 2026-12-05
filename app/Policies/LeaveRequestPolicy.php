<?php

namespace App\Policies;

use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Roster\Models\Person;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->isFoundation()
            || $user->isSchoolAdmin()
            || $user->isTeacher()
            || $user->isGuardian()
            || $user->hasRole([
                RoleEnum::SuperAdmin->value,
                RoleEnum::Foundation->value,
                RoleEnum::SchoolAdmin->value,
                RoleEnum::Staff->value,
                RoleEnum::HomeroomTeacher->value,
                RoleEnum::Guardian->value,
            ]);
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->school_id && $leaveRequest->school_id !== $user->school_id) {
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

        if (($user->isTeacher() || $user->hasRole(RoleEnum::HomeroomTeacher->value)) && $person) {
            $student = $leaveRequest->person;

            return $student && $student->classGroup && $student->classGroup->homeroom_teacher_id === $person->id;
        }

        if (($user->isGuardian() || $user->hasRole(RoleEnum::Guardian->value)) && $user->guardian) {
            return $leaveRequest->guardian_id === $user->guardian->id ||
                $user->guardian->persons()->where('persons.id', $leaveRequest->person_id)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin()
            || $user->isGuardian()
            || $user->hasRole([RoleEnum::SuperAdmin->value, RoleEnum::SchoolAdmin->value, RoleEnum::Guardian->value]);
    }

    public function update(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->school_id && $leaveRequest->school_id !== $user->school_id) {
            return false;
        }

        if ($user->isSuperAdmin()
            || $user->isSchoolAdmin()
            || $user->hasRole([RoleEnum::SuperAdmin->value, RoleEnum::SchoolAdmin->value, RoleEnum::Staff->value])) {
            return true;
        }

        $person = $user->person ?? Person::where('user_id', $user->id)->first();

        // Homeroom teachers can approve/reject leave requests for their own class
        if (($user->isTeacher() || $user->hasRole(RoleEnum::HomeroomTeacher->value)) && $person) {
            $student = $leaveRequest->person;

            return $student && $student->classGroup && $student->classGroup->homeroom_teacher_id === $person->id;
        }

        return false;
    }

    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->school_id && $leaveRequest->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }
}
