<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

test('route audit: every /api/v1 route has explicit authorization middleware or ability check', function () {
    $routes = Route::getRoutes()->getRoutes();

    $publicWhitelist = [
        'api/v1/auth/login',
        'api/v1/auth/otp/request',
        'api/v1/auth/otp/verify',
        'api/v1/operator/login',
        'api/v1/scanner/pair',
        'api/v1/scanner/time',
        'api/v1/scanner/token',
        'api/v1/mobile/version',
        'api/v1/mobile/errors',
    ];

    $unguardedRoutes = [];

    foreach ($routes as $route) {
        $uri = $route->uri();

        // Only audit /api/v1/* routes
        if (! str_starts_with($uri, 'api/v1')) {
            continue;
        }

        // Skip whitelisted public authentication and calibration routes
        if (in_array($uri, $publicWhitelist, true)) {
            continue;
        }

        $middleware = $route->gatherMiddleware();

        $hasAuthorization = false;
        foreach ($middleware as $m) {
            if (
                str_starts_with($m, 'permission:') ||
                str_starts_with($m, 'ability:') ||
                str_starts_with($m, 'abilities:') ||
                $m === 'auth.device' ||
                $m === 'auth:sanctum'
            ) {
                $hasAuthorization = true;
                break;
            }
        }

        if (! $hasAuthorization) {
            $unguardedRoutes[] = implode('|', $route->methods()).' '.$uri;
        }
    }

    expect($unguardedRoutes)->toBeEmpty(
        'The following /api/v1 routes lack explicit authorization guards: '.implode('; ', $unguardedRoutes)
    );
});
