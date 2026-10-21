<?php

namespace App\Http\Middleware;

use App\Domain\Device\Services\DeviceAuthService;
use App\Domain\Shared\Contracts\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceAuthenticated
{
    public function __construct(
        protected DeviceAuthService $authService,
        protected CurrentSchool $currentSchool,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?? $request->header('X-Device-Token');

        if (! $token) {
            return response()->json(['message' => 'Unauthenticated device.'], 401);
        }

        $device = $this->authService->verifyToken($token);

        if (! $device) {
            return response()->json(['message' => 'Device unauthorized or revoked.'], 401);
        }

        // Set tenant school context based on device's registered school
        $this->currentSchool->set($device->school_id);

        // Update device presence
        $device->update([
            'last_heartbeat_at' => now(),
            'status' => 'online',
        ]);

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
