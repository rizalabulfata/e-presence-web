<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Shared\Contracts\CurrentSchool;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Supported locales in the application.
     */
    public const SUPPORTED_LOCALES = ['id', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        app()->setLocale($locale);
        Carbon::setLocale($locale);
        CarbonImmutable::setLocale($locale);

        $systemLocale = $locale === 'id' ? 'id_ID.UTF-8' : 'en_US.UTF-8';
        setlocale(LC_TIME, $systemLocale, 'id_ID', 'en_US', 'id', 'en');

        return $next($request);
    }

    protected function resolveLocale(Request $request): string
    {
        // 1. Explicit user preference if authenticated
        $user = $request->user();
        if ($user && ! empty($user->locale) && in_array($user->locale, self::SUPPORTED_LOCALES, true)) {
            return $user->locale;
        }

        // 2. Session locale (for guests, e.g. login page)
        if ($request->hasSession() && $request->session()->has('locale')) {
            $sessionLocale = (string) $request->session()->get('locale');
            if (in_array($sessionLocale, self::SUPPORTED_LOCALES, true)) {
                return $sessionLocale;
            }
        }

        // 2b. Cookie persisted by Filament LanguageSwitch across panel/non-panel routes
        $cookieLocale = (string) $request->cookie('filament_language_switch_locale', '');
        if ($cookieLocale !== '' && in_array($cookieLocale, self::SUPPORTED_LOCALES, true)) {
            return $cookieLocale;
        }

        // 3. Accept-Language header (for API requests / mobile client, LNG-22)
        if ($request->is('api/*') && $request->hasHeader('Accept-Language')) {
            $preferred = $request->getPreferredLanguage(self::SUPPORTED_LOCALES);
            if ($preferred && in_array($preferred, self::SUPPORTED_LOCALES, true)) {
                return $preferred;
            }
        }

        // 4. School default locale (LNG-7)
        if (app()->bound(CurrentSchool::class)) {
            $school = app(CurrentSchool::class)->school();
            if ($school && ! empty($school->locale) && in_array($school->locale, self::SUPPORTED_LOCALES, true)) {
                return $school->locale;
            }
        }

        // 5. Default app fallback ('id')
        return config('app.locale', 'id');
    }
}
