<?php

namespace App\Providers;

use App\Domain\Attendance\Contracts\IdentifierHasher;
use App\Domain\Attendance\Events\AttendanceRecorded;
use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Domain\Attendance\Services\HmacIdentifierHasher;
use App\Domain\LoginAppearance\Services\LoginAppearanceResolver;
use App\Domain\Notification\Contracts\PushNotificationService;
use App\Domain\Notification\Listeners\SendAttendancePushNotificationListener;
use App\Domain\Notification\Services\FcmPushNotificationService;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Shared\Contracts\OtpProvider;
use App\Domain\Shared\Services\CurrentSchoolManager;
use App\Domain\Shared\Services\LogOtpProvider;
use App\Filament\Resources\TimetableSessions\Components\AcademicYearScheduleGroupsTable;
use App\Http\Middleware\SetLocale;
use BezhanSalleh\LanguageSwitch\Events\LocaleChanged;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Carbon\CarbonImmutable;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Illuminate\Auth\Events\Login;
use Illuminate\Broadcasting\Broadcasters\LogBroadcaster;
use Illuminate\Broadcasting\Broadcasters\UsePusherChannelConventions;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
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

        $this->app->singleton(
            LoginAppearanceResolver::class
        );

        $this->app->scoped(
            DashboardMetricsService::class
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
        $this->configureSafeDeleteActions();

        Livewire::component('academic-year-schedule-groups-table', AcademicYearScheduleGroupsTable::class);

        // Language Switch Configuration (LNG-1, F3-01)
        LanguageSwitch::configureUsing(function (LanguageSwitch $switch): void {
            $switch
                ->locales(['id', 'en'])
                ->labels([
                    'id' => 'Bahasa Indonesia',
                    'en' => 'English',
                ])
                ->visible(insidePanels: true, outsidePanels: false)
                ->userPreferredLocale(fn () => auth()->user()?->locale);
        });

        // Persist language switch to users.locale (LNG-2, F3-03)
        Event::listen(LocaleChanged::class, function (LocaleChanged $event): void {
            if (auth()->check()) {
                $user = auth()->user();
                if ($user && $user->locale !== $event->locale) {
                    $user->locale = $event->locale;
                    $user->save();
                }
            }
        });

        // Sync guest session choice to user after login (LNG-2, F3-03)
        Event::listen(Login::class, function (Login $event): void {
            if (session()->has('locale')) {
                $sessionLocale = (string) session()->get('locale');
                if (in_array($sessionLocale, SetLocale::SUPPORTED_LOCALES, true)) {
                    $event->user->locale = $sessionLocale;
                    $event->user->save();
                }
            } elseif (! empty($event->user->locale)) {
                session()->put('locale', $event->user->locale);
            }
        });

        // Super-admin Gate::before permission bypass (ACC-5 / F1-10)
        Gate::before(function ($user, $ability): ?bool {
            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                return true;
            }

            return null;
        });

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

        RateLimiter::for('mobile-telemetry', function (Request $request) {
            $actor = (string) ($request->user('sanctum')?->id ?? $request->ip());

            return Limit::perMinute(30)->by('mobile-telemetry:'.$actor);
        });
    }

    /**
     * Configure safe deletion guards for Filament DeleteAction and DeleteBulkAction.
     */
    protected function configureSafeDeleteActions(): void
    {
        DeleteAction::configureUsing(function (DeleteAction $action): void {
            $action->before(function (DeleteAction $action): void {
                $record = $action->getRecord();
                if ($record && method_exists($record, 'canBeDeleted')) {
                    $status = $record->canBeDeleted();
                    if (! $status['canDelete']) {
                        Notification::make()
                            ->danger()
                            ->title(__('admin.errors.delete_failed_title'))
                            ->body($status['reason'])
                            ->persistent()
                            ->send();

                        $action->cancel();
                    }
                }
            });
        });

        DeleteBulkAction::configureUsing(function (DeleteBulkAction $action): void {
            $action->before(function (DeleteBulkAction $action, Collection $records): void {
                $prevented = 0;
                $firstReason = null;

                foreach ($records as $record) {
                    if (method_exists($record, 'canBeDeleted')) {
                        $status = $record->canBeDeleted();
                        if (! $status['canDelete']) {
                            $prevented++;
                            $firstReason = $firstReason ?? $status['reason'];
                        }
                    }
                }

                if ($prevented > 0) {
                    Notification::make()
                        ->danger()
                        ->title(__('admin.errors.delete_failed_title'))
                        ->body($firstReason ?? __('admin.errors.delete_failed_body', ['count' => $prevented]))
                        ->persistent()
                        ->send();

                    $action->cancel();
                }
            });
        });
    }
}
