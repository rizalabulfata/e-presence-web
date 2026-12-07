<?php

namespace App\Providers\Filament;

use App\Domain\LoginAppearance\Services\LoginAppearanceResolver;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\SetCurrentSchoolFromUser;
use App\Http\Middleware\SetLocale;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->spa()
            ->spaUrlExceptions(fn (): array => [
                '*/scan',
                '*/scan/*',
                url('/'),
                url('/locale/*'),
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->brandName(fn (): string => (string) config('app.name', 'SchoolAbsen'))
            ->brandLogo(fn (): View => view('filament.components.brand-logo'))
            ->brandLogoHeight(fn (): string => request()->routeIs('filament.admin.auth.*') ? '4.5rem' : '2.25rem')
            ->favicon(asset('logo.webp'))
            ->login(Login::class)
            ->profile()
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->navigationGroups([
                NavigationGroup::make(fn () => __('admin.navigation_groups.roster')),
                NavigationGroup::make(fn () => __('admin.navigation_groups.academic')),
                NavigationGroup::make(fn () => __('admin.navigation_groups.attendance')),
                NavigationGroup::make(fn () => __('admin.navigation_groups.access_control')),
                NavigationGroup::make(fn () => __('admin.navigation_groups.settings')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->plugin(FilamentShieldPlugin::make())
            ->databaseNotifications()
            // ->renderHook(
            //     PanelsRenderHook::USER_MENU_BEFORE,
            //     fn (): View => view('filament.components.school-header-badge'),
            // )
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                function (): View {
                    /** @var LoginAppearanceResolver $resolver */
                    $resolver = app(LoginAppearanceResolver::class);

                    $isPreview = request()->hasValidSignature() && (request()->filled('preview_token') || request()->boolean('lp_preview'));
                    if ($isPreview && request()->filled('preview_token')) {
                        $resolver->applyPreviewToken(request()->query('preview_token'));
                    }

                    return view('filament.auth.login.head', [
                        'theme' => $resolver->theme()->value,
                        'options' => $resolver->options()->toArray(),
                        'preview' => $isPreview,
                    ]);
                },
                scopes: Login::class,
            )
            ->renderHook(
                PanelsRenderHook::BODY_START,
                function (): View {
                    /** @var LoginAppearanceResolver $resolver */
                    $resolver = app(LoginAppearanceResolver::class);

                    $isPreview = request()->hasValidSignature() && (request()->filled('preview_token') || request()->boolean('lp_preview'));
                    if ($isPreview && request()->filled('preview_token')) {
                        $resolver->applyPreviewToken(request()->query('preview_token'));
                    }

                    return view('filament.auth.login.scene', [
                        'theme' => $resolver->theme()->value,
                        'options' => $resolver->options()->toArray(),
                        'preview' => $isPreview,
                    ]);
                },
                scopes: Login::class,
            )
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                SetLocale::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                SetCurrentSchoolFromUser::class,
            ])
            ->sidebarCollapsibleOnDesktop();
    }
}
