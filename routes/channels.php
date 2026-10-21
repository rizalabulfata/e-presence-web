<?php

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Roster\Models\Guardian;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int $id) {
    return (int) $user->id === $id;
});

// Private channel for school administrators and staff
Broadcast::channel('school.{schoolId}', function (User $user, int $schoolId) {
    if ($user->isSuperAdmin()) {
        return true;
    }

    if ($user->school_id === null) {
        return $user->isSchoolAdmin();
    }

    return (int) $user->school_id === $schoolId && ($user->isSchoolAdmin() || $user->isTeacher());
});

Broadcast::channel('admin.school.{schoolId}', function (User $user, int $schoolId) {
    if ($user->isSuperAdmin()) {
        return true;
    }

    if ($user->school_id === null) {
        return $user->isSchoolAdmin();
    }

    return (int) $user->school_id === $schoolId && ($user->isSchoolAdmin() || $user->isTeacher());
});

// Private channel for a class group (Homeroom Teacher and School Admins)
Broadcast::channel('class.{classGroupId}', function (User $user, int $classGroupId) {
    $classGroup = ClassGroup::find($classGroupId);

    if (! $classGroup) {
        return false;
    }

    if ($user->isSuperAdmin()) {
        return true;
    }

    if ((int) $user->school_id !== (int) $classGroup->school_id) {
        return false;
    }

    if ($user->isSchoolAdmin()) {
        return true;
    }

    if ($user->isTeacher() && $user->person) {
        return (int) $classGroup->homeroom_teacher_id === (int) $user->person->id;
    }

    return false;
});

// Private channel for guardians to receive real-time attendance of their children
Broadcast::channel('guardian.{guardianId}', function (User $user, int $guardianId) {
    if ($user->isSuperAdmin()) {
        return true;
    }

    $guardian = $user->guardian ?? Guardian::where('user_id', $user->id)->first();

    return $guardian !== null && (int) $guardian->id === $guardianId;
});

// Private channel for a specific scanner device
Broadcast::channel('device.{deviceId}', function (User $user, string $deviceId) {
    return $user->isSchoolAdmin() || $user->isOperator();
});
