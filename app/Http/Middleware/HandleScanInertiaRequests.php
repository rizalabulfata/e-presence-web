<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleScanInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     */
    protected $rootView = 'scan';

    /**
     * The paths that should not be server-side rendered.
     */
    protected $withoutSsr = [
        '*',
    ];

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name', 'SchoolAbsen Scanner'),
            'locale' => fn (): string => app()->getLocale(),
            'supportedLocales' => SetLocale::SUPPORTED_LOCALES,
            'reverb' => [
                'key' => config('reverb.apps.apps.0.key', env('REVERB_APP_KEY')),
                'host' => config('reverb.apps.apps.0.options.host', env('REVERB_HOST', 'localhost')),
                'port' => config('reverb.apps.apps.0.options.port', env('REVERB_PORT', 8080)),
                'scheme' => config('reverb.apps.apps.0.options.scheme', env('REVERB_SCHEME', 'http')),
            ],
            'auth' => [
                'user' => $request->user(),
            ],
        ];
    }
}
