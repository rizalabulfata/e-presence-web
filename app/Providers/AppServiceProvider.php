<?php

namespace App\Providers;

use App\Domain\Attendance\Contracts\IdentifierHasher;
use App\Domain\Attendance\Events\AttendanceRecorded;
use App\Domain\Attendance\Services\HmacIdentifierHasher;
use App\Domain\Notification\Contracts\PushNotificationService;
use App\Domain\Notification\Listeners\SendAttendancePushNotificationListener;
use App\Domain\Notification\Services\FcmPushNotificationService;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Shared\Contracts\OtpProvider;
use App\Domain\Shared\Services\CurrentSchoolManager;
use App\Domain\Shared\Services\LogOtpProvider;
use Carbon\CarbonImmutable;
use Illuminate\Broadcasting\Broadcasters\LogBroadcaster;
use Illuminate\Broadcasting\Broadcasters\UsePusherChannelConventions;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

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

        $this->app->bind(
            PushNotificationService::class,
            FcmPushNotificationService::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiters();

        Event::listen(
            AttendanceRecorded::class,
            SendAttendancePushNotificationListener::class,
        );

        if ($this->app->environment('testing')) {
            Broadcast::extend('log', function ($app) {
                return new class($app->make(LoggerInterface::class)) extends LogBroadcaster
                {
                    use UsePusherChannelConventions;

                    public function auth($request)
                    {
                        $channelName = $this->normalizeChannelName($request->channel_name);

                        if (empty($request->channel_name) ||
                            ($this->isGuardedChannel($request->channel_name) &&
                            ! $this->retrieveUser($request, $channelName))) {
                            throw new AccessDeniedHttpException;
                        }

                        return parent::verifyUserCanAccessChannel($request, $channelName);
                    }

                    public function validAuthenticationResponse($request, $result)
                    {
                        return response()->json(['auth' => 'test-auth-signature']);
                    }
                };
            });
        }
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
