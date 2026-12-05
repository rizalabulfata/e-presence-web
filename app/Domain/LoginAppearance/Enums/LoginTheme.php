<?php

declare(strict_types=1);

namespace App\Domain\LoginAppearance\Enums;

use Illuminate\Support\Facades\Lang;

enum LoginTheme: string
{
    case Classic = 'classic';
    case Retro = 'retro';
    case Animated = 'animated';
    case Modern = 'modern';

    /**
     * Get the default theme fallback.
     */
    public static function default(): self
    {
        return self::Classic;
    }

    /**
     * Localized human-readable label.
     */
    public function label(): string
    {
        $key = 'login_appearance.themes.'.$this->value.'.label';

        return Lang::has($key) ? __($key) : match ($this) {
            self::Classic => 'Classic (Default)',
            self::Retro => 'Retro Vintage',
            self::Animated => 'Living Animated',
            self::Modern => 'Modern Classy',
        };
    }

    /**
     * Localized description / vibe.
     */
    public function description(): string
    {
        $key = 'login_appearance.themes.'.$this->value.'.description';

        return Lang::has($key) ? __($key) : match ($this) {
            self::Classic => 'Tampilan standar bawaan Filament, bersih dan andal tanpa kustomisasi berat.',
            self::Retro => 'Nuansa kertas antik hangat, tipografi klasik/mesin tik, dan stempel sekolah.',
            self::Animated => 'Latar dinamis hidup dengan animasi gradien mengalir dan mikro-interaksi halus.',
            self::Modern => 'Tata letak modern mewah, kartu kaca elegan, dan visual branding sekolah.',
        };
    }

    /**
     * Icon representation for theme cards.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Classic => 'heroicon-o-cube',
            self::Retro => 'heroicon-o-newspaper',
            self::Animated => 'heroicon-o-sparkles',
            self::Modern => 'heroicon-o-window',
        };
    }

    /**
     * Path to preview thumbnail.
     */
    public function previewImage(): string
    {
        return asset("images/login-themes/{$this->value}.webp");
    }

    /**
     * Array of all theme values.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
