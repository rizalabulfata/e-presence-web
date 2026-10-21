<?php

namespace App\Policies;

use App\Domain\Device\Models\Device;
use App\Models\User;

class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function view(User $user, Device $device): bool
    {
        return $user->isSchoolAdmin() && (! $user->school_id || $device->school_id === $user->school_id);
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function update(User $user, Device $device): bool
    {
        return $user->isSchoolAdmin() && (! $user->school_id || $device->school_id === $user->school_id);
    }

    public function delete(User $user, Device $device): bool
    {
        return $user->isSchoolAdmin() && (! $user->school_id || $device->school_id === $user->school_id);
    }
}
