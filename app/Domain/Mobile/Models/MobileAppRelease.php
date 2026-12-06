<?php

declare(strict_types=1);

namespace App\Domain\Mobile\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class MobileAppRelease extends Model
{
    use HasFactory;

    public const PLATFORMS = ['android', 'ios', 'all'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'version_code' => 'integer',
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
            'published_at' => 'datetime',
            'push_sent_at' => 'datetime',
            'push_sent_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::clearLatestCache());
        static::deleted(fn () => static::clearLatestCache());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePublishedForPlatform(Builder $query, string $platform = 'android'): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereIn('platform', [$platform, 'all'])
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->orderByDesc('version_code')
            ->orderByDesc('id');
    }

    public static function latestForPlatform(string $platform = 'android'): ?self
    {
        $normalized = in_array($platform, ['android', 'ios'], true) ? $platform : 'android';

        return Cache::remember("mobile_latest_release:{$normalized}", now()->addMinutes(5), function () use ($normalized): ?self {
            return static::query()->publishedForPlatform($normalized)->first();
        });
    }

    public static function clearLatestCache(): void
    {
        Cache::forget('mobile_latest_release:android');
        Cache::forget('mobile_latest_release:ios');
    }

    /**
     * Determine whether a client running the given version needs to update to this release.
     *
     * @return array{update_available: bool, is_mandatory: bool}
     */
    public function evaluateForClient(?string $clientVersion, ?int $clientVersionCode = null): array
    {
        $versionIsOlder = $clientVersion !== null
            && $clientVersion !== ''
            && version_compare($clientVersion, $this->version_name, '<');

        $codeIsOlder = $clientVersionCode !== null
            && $clientVersionCode > 0
            && $this->version_code > $clientVersionCode;

        $updateAvailable = $versionIsOlder || $codeIsOlder;

        if (! $updateAvailable) {
            return [
                'update_available' => false,
                'is_mandatory' => false,
            ];
        }

        $belowMinimum = $this->min_supported_version !== null
            && $this->min_supported_version !== ''
            && $clientVersion !== null
            && $clientVersion !== ''
            && version_compare($clientVersion, $this->min_supported_version, '<');

        return [
            'update_available' => true,
            'is_mandatory' => (bool) $this->is_mandatory || $belowMinimum,
        ];
    }
}
