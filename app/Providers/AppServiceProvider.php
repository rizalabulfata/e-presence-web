<?php

namespace App\Providers;

use App\Domain\Attendance\Contracts\IdentifierHasher;
use App\Domain\Attendance\Services\HmacIdentifierHasher;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Shared\Contracts\OtpProvider;
use App\Domain\Shared\Services\CurrentSchoolManager;
use App\Domain\Shared\Services\LogOtpProvider;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            CurrentSchool::class,
            CurrentSchoolManager::class,
        );

        $this->app->bind(
            OtpProvider::class,
            LogOtpProvider::class,
        );

        $this->app->bind(
            IdentifierHasher::class,
            HmacIdentifierHasher::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiters();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Configure tenant-prefixed rate limiters.
     */
    protected function configureRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $key = function_exists('tenant_rate_limit_key')
                ? tenant_rate_limit_key($request->string('email', $request->ip())->toString())
                : 'login:'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('otp', function (Request $request) {
            $identifier = $request->string('phone', $request->ip())->toString();
            $key = function_exists('tenant_rate_limit_key')
                ? tenant_rate_limit_key('otp:'.$identifier)
                : 'otp:'.$identifier;

            return Limit::perMinute(3)->by($key);
        });

        RateLimiter::for('device-ingest', function (Request $request) {
            $deviceIdentifier = $request->header('X-Device-Token', $request->ip());
            $key = function_exists('tenant_rate_limit_key')
                ? tenant_rate_limit_key('ingest:'.$deviceIdentifier)
                : 'ingest:'.$deviceIdentifier;

            return Limit::perMinute(120)->by($key);
        });

        RateLimiter::for('parent-api', function (Request $request) {
            $userId = (string) ($request->user()?->id ?? $request->ip());
            $key = function_exists('tenant_rate_limit_key')
                ? tenant_rate_limit_key('parent:'.$userId)
                : 'parent:'.$userId;

            return Limit::perMinute(60)->by($key);
        });
    }
}
