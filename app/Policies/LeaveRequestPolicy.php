<?php

namespace App\Policies;

use App\Domain\Attendance\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin() || $user->isTeacher() || $user->isGuardian();
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->school_id && $leaveRequest->school_id !== $user->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        if ($user->isTeacher() && $user->person) {
            $person = $leaveRequest->person;

            return $person && $person->classGroup && $person->classGroup->homeroom_teacher_id === $user->person->id;
        }

        if ($user->isGuardian() && $user->guardian) {
            return $leaveRequest->guardian_id === $user->guardian->id ||
                $user->guardian->persons()->where('persons.id', $leaveRequest->person_id)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin() || $user->isGuardian();
    }

    public function update(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->school_id && $leaveRequest->school_id !== $user->school_id) {
            return false;
        }

        // Only school admin can approve / reject leave requests
        return $user->isSchoolAdmin();
    }

    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->school_id && $leaveRequest->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }
}
