<?php

use App\Http\Middleware\AddSchoolLogContextMiddleware;
use App\Http\Middleware\EnforceMinimumAppVersion;
use App\Http\Middleware\EnsureDeviceAuthenticated;
use App\Http\Middleware\HandleScanInertiaRequests;
use App\Http\Middleware\RequireApiPermission;
use App\Http\Middleware\SetCurrentSchoolFromUser;
use App\Http\Middleware\SetLocale;
use Filament\Notifications\Notification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function () {
            Route::middleware(['web', HandleScanInertiaRequests::class])
                ->prefix('scan')
                ->name('scan.')
                ->group(base_path('routes/scan.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            AddLinkHeadersForPreloadedAssets::class,
            AddSchoolLogContextMiddleware::class,
            SetCurrentSchoolFromUser::class,
            SetLocale::class,
        ]);

        $middleware->api(append: [
            AddSchoolLogContextMiddleware::class,
            SetCurrentSchoolFromUser::class,
            SetLocale::class,
        ]);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'auth.device' => EnsureDeviceAuthenticated::class,
            'permission' => RequireApiPermission::class,
            'version.enforce' => EnforceMinimumAppVersion::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (UniqueConstraintViolationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Data duplikat terdeteksi. Nilai atau rekaman tersebut sudah terdaftar di sistem.',
                    'error_code' => 'DUPLICATE_ENTRY',
                ], 422);
            }

            // If it is a Filament livewire request, send a friendly filament notification
            if (class_exists(Notification::class)) {
                Notification::make()
                    ->title('Data Duplikat Terdeteksi')
                    ->body('Data yang Anda coba simpan sudah ada sebelumnya atau melanggar aturan keunikan sistem. Silakan periksa kembali input Anda.')
                    ->danger()
                    ->persistent()
                    ->send();
            }

            return back()->withInput()->with('error', 'Data duplikat terdeteksi. Silakan periksa kembali data yang dimasukkan.');
        });
    })->create();
