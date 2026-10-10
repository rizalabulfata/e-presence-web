<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int $id) {
    return (int) $user->id === $id;
});

// Private channel for school administrators
Broadcast::channel('admin.school.{schoolId}', function (User $user, string $schoolId) {
    return $user !== null;
});

// Private channel for a specific scanner device
Broadcast::channel('device.{deviceId}', function (User $user, string $deviceId) {
    return $user !== null;
});
