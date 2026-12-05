<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\LoginAppearance\DTO\LoginThemeOptions;
use App\Domain\LoginAppearance\Enums\LoginTheme;
use App\Domain\LoginAppearance\Models\LoginAppearanceSetting;
use App\Domain\LoginAppearance\Services\LoginAppearanceResolver;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\URL;
use Override;

class IndexLoginAppearance extends Page
{
    use HasPageShield;

    protected static ?string $slug = 'index-login-appearance';

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    public static function getNavigationLabel(): string
    {
        return __('login_appearance.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.settings');
    }

    protected static ?int $navigationSort = 3;

    public function getTitle(): string|Htmlable
    {
        return __('login_appearance.title');
    }

    public function getSubheading(): ?string
    {
        return __('login_appearance.subheading');
    }

    #[Override]
    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    protected string $view = 'filament.pages.login-appearance';

    public string $theme = 'classic';

    /**
     * @var array<string, mixed>
     */
    public array $options = [];

    public string $previewDevice = 'desktop';

    public string $previewThemeMode = 'light';

    public string $previewTarget = 'index'; // 'index' or 'login'

    public function mount(): void
    {
        $setting = LoginAppearanceSetting::current();
        $this->theme = $setting->theme->value;
        $this->options = LoginThemeOptions::fromArray($setting->options)->toArray();
    }

    /**
     * Save the appearance settings to database.
     */
    public function save(): void
    {
        $oldSetting = LoginAppearanceSetting::current();
        $oldTheme = $oldSetting->theme->value;
        $oldOptions = $oldSetting->options ?? [];

        $targetTheme = LoginTheme::tryFrom($this->theme) ?? LoginTheme::Classic;
        $cleanOptions = LoginThemeOptions::fromArray($this->options)->toArray();

        $oldSetting->update([
            'theme' => $targetTheme,
            'options' => $cleanOptions,
            'updated_by' => auth()->id(),
        ]);

        app(AuditLogger::class)->logLoginAppearanceChange(
            $oldSetting,
            ['theme' => $oldTheme, 'options' => $oldOptions],
            ['theme' => $targetTheme->value, 'options' => $cleanOptions]
        );

        app(LoginAppearanceResolver::class)->clearCache();

        Notification::make()
            ->title(__('login_appearance.actions.saved_success'))
            ->success()
            ->send();
    }

    /**
     * Reset appearance settings to factory classic defaults.
     */
    public function resetToDefault(): void
    {
        $setting = LoginAppearanceSetting::current();
        $defaults = new LoginThemeOptions;

        $setting->update([
            'theme' => LoginTheme::Classic,
            'options' => $defaults->toArray(),
            'updated_by' => auth()->id(),
        ]);

        $this->theme = LoginTheme::Classic->value;
        $this->options = $defaults->toArray();

        app(LoginAppearanceResolver::class)->clearCache();

        Notification::make()
            ->title(__('login_appearance.actions.saved_success'))
            ->info()
            ->send();
    }

    public function getLastUpdatedInfo(): ?string
    {
        $setting = LoginAppearanceSetting::current()->loadMissing('updater');

        if (! $setting->updater || ! $setting->updated_at) {
            return null;
        }

        return sprintf(
            '%s • %s',
            $setting->updater->name,
            $setting->updated_at->diffForHumans()
        );
    }

    /**
     * Generate a signed preview URL pointing to either home (index) or /admin/login with temporary preview token.
     */
    public function getPreviewUrl(): string
    {
        /** @var LoginAppearanceResolver $resolver */
        $resolver = app(LoginAppearanceResolver::class);
        $token = $resolver->createPreviewToken($this->theme, $this->options);

        $routeName = $this->previewTarget === 'login' ? 'filament.admin.auth.login' : 'home';

        return URL::temporarySignedRoute(
            $routeName,
            now()->addMinutes(15),
            [
                'preview_token' => $token,
                'lp_preview' => 1,
                'lp_dark' => $this->previewThemeMode === 'dark' ? 1 : 0,
            ]
        );
    }
}
