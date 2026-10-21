<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceMinimumAppVersion
{
    /**
     * Minimum supported client version for scanner kiosks.
     */
    protected string $minVersion = '1.0.0';

    public function handle(Request $request, Closure $next): Response
    {
        $clientVersion = $request->header('X-App-Version') ?? $request->header('X-Client-Version');

        if ($clientVersion !== null) {
            if (version_compare($clientVersion, $this->minVersion, '<')) {
                return response()->json([
                    'message' => 'Versi aplikasi scanner sudah usang. Silakan muat ulang aplikasi untuk memperbarui.',
                    'min_version' => $this->minVersion,
                    'current_version' => $clientVersion,
                ], 426);
            }
        }

        $response = $next($request);

        $response->headers->set('X-Min-App-Version', $this->minVersion);
        $response->headers->set('X-Server-Version', config('app.version', '1.0.0'));

        return $response;
    }
}
