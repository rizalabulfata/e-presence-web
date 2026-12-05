<?php

declare(strict_types=1);

namespace App\Domain\LoginAppearance\Services;

use App\Domain\LoginAppearance\DTO\LoginThemeOptions;
use App\Domain\LoginAppearance\Enums\LoginTheme;
use App\Domain\LoginAppearance\Models\LoginAppearanceSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class LoginAppearanceResolver
{
    public const PREVIEW_CACHE_PREFIX = 'login_appearance_preview_';

    /**
     * Optional in-memory override for preview during current request lifecycle.
     */
    protected ?LoginTheme $previewThemeOverride = null;

    protected ?LoginThemeOptions $previewOptionsOverride = null;

    /**
     * Resolve the active login theme with cache and safe fallback to Classic.
     */
    public function theme(): LoginTheme
    {
        if ($this->previewThemeOverride !== null) {
            return $this->previewThemeOverride;
        }

        try {
            $themeValue = Cache::rememberForever(
                LoginAppearanceSetting::CACHE_KEY.'_theme',
                function (): string {
                    $setting = LoginAppearanceSetting::query()->find(1);

                    return $setting?->theme?->value ?? LoginTheme::Classic->value;
                }
            );

            return LoginTheme::tryFrom((string) $themeValue) ?? LoginTheme::Classic;
        } catch (Throwable $e) {
            Log::warning('Failed to resolve login appearance theme from database/cache: '.$e->getMessage());

            return LoginTheme::Classic;
        }
    }

    /**
     * Resolve active login options with cache and safe fallback.
     */
    public function options(): LoginThemeOptions
    {
        if ($this->previewOptionsOverride !== null) {
            return $this->previewOptionsOverride;
        }

        try {
            $rawOptions = Cache::rememberForever(
                LoginAppearanceSetting::CACHE_KEY.'_options',
                function (): array {
                    $setting = LoginAppearanceSetting::query()->find(1);

                    return $setting?->options ?? [];
                }
            );

            if (! is_array($rawOptions)) {
                $rawOptions = [];
            }

            return LoginThemeOptions::fromArray($rawOptions);
        } catch (Throwable $e) {
            Log::warning('Failed to resolve login appearance options from database/cache: '.$e->getMessage());

            return new LoginThemeOptions;
        }
    }

    /**
     * Invalidate cached theme and options.
     */
    public function clearCache(): void
    {
        Cache::forget(LoginAppearanceSetting::CACHE_KEY.'_theme');
        Cache::forget(LoginAppearanceSetting::CACHE_KEY.'_options');
    }

    /**
     * Store preview configuration in short-lived cache and return an access token.
     *
     * @param  array<string, mixed>  $options
     */
    public function createPreviewToken(string $theme, array $options = []): string
    {
        $token = bin2hex(random_bytes(16));
        $resolvedTheme = LoginTheme::tryFrom($theme) ?? LoginTheme::Classic;

        Cache::put(
            self::PREVIEW_CACHE_PREFIX.$token,
            [
                'theme' => $resolvedTheme->value,
                'options' => $options,
            ],
            now()->addMinutes(15)
        );

        return $token;
    }

    /**
     * Activate a preview configuration from a cached preview token.
     */
    public function applyPreviewToken(?string $token): bool
    {
        if (blank($token)) {
            return false;
        }

        $payload = Cache::get(self::PREVIEW_CACHE_PREFIX.$token);

        if (! is_array($payload) || empty($payload['theme'])) {
            return false;
        }

        $this->previewThemeOverride = LoginTheme::tryFrom((string) $payload['theme']) ?? LoginTheme::Classic;
        $this->previewOptionsOverride = LoginThemeOptions::fromArray((array) ($payload['options'] ?? []));

        return true;
    }

    /**
     * Direct preview override for test suites or internal preview hooks.
     *
     * @param  array<string, mixed>  $options
     */
    public function setPreviewOverride(LoginTheme $theme, array $options = []): void
    {
        $this->previewThemeOverride = $theme;
        $this->previewOptionsOverride = LoginThemeOptions::fromArray($options);
    }
}
