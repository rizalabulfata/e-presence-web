<?php

declare(strict_types=1);

namespace App\Domain\LoginAppearance\Models;

use App\Domain\LoginAppearance\Enums\LoginTheme;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Global (platform-level) login appearance configuration.
 *
 * @property int $id
 * @property LoginTheme $theme
 * @property array<string, mixed>|null $options
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LoginAppearanceSetting extends Model
{
    public const CACHE_KEY = 'login_appearance_settings';

    protected $table = 'login_appearance_settings';

    protected $fillable = [
        'theme',
        'options',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'theme' => LoginTheme::class,
            'options' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            Cache::forget(self::CACHE_KEY);
            Cache::forget(self::CACHE_KEY.'_theme');
            Cache::forget(self::CACHE_KEY.'_options');
        });

        static::deleted(function (): void {
            Cache::forget(self::CACHE_KEY);
            Cache::forget(self::CACHE_KEY.'_theme');
            Cache::forget(self::CACHE_KEY.'_options');
        });
    }

    /**
     * Get or create the singleton appearance setting.
     */
    public static function current(): self
    {
        /** @var self $setting */
        $setting = static::query()->firstOrCreate(
            ['id' => 1],
            [
                'theme' => LoginTheme::Classic,
                'options' => [],
            ]
        );

        return $setting;
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
