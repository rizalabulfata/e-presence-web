<?php

namespace App\Domain\Device\Services;

use App\Domain\Device\Models\Device;
use Illuminate\Support\Str;

class DeviceAuthService
{
    /**
     * Issue a secure API token for a scanner kiosk device.
     *
     * @return array{token: string, device: Device}
     */
    public function issueToken(Device $device): array
    {
        $plainToken = 'scn_'.Str::random(48);
        $hash = hash('sha256', $plainToken);

        $device->update([
            'token_hash' => $hash,
            'status' => 'online',
            'last_heartbeat_at' => now(),
        ]);

        return [
            'token' => $plainToken,
            'device' => $device,
        ];
    }

    /**
     * Verify a raw bearer token against device hashes.
     */
    public function verifyToken(string $plainToken): ?Device
    {
        $hash = hash('sha256', $plainToken);

        $device = Device::withoutSchoolScope()
            ->where('token_hash', $hash)
            ->first();

        if (! $device) {
            return null;
        }

        if ($device->status === 'maintenance') {
            return null;
        }

        return $device;
    }

    /**
     * Revoke device access immediately.
     */
    public function revokeToken(Device $device): void
    {
        $device->update([
            'token_hash' => null,
            'status' => 'offline',
        ]);
    }

    /**
     * Rotate device credentials.
     *
     * @return array{token: string, device: Device}
     */
    public function rotateToken(Device $device): array
    {
        $this->revokeToken($device);

        return $this->issueToken($device);
    }
}
