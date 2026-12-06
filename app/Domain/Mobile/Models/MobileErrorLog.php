<?php

declare(strict_types=1);

namespace App\Domain\Mobile\Models;

use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MobileErrorLog extends Model
{
    use HasFactory;

    public const SEVERITIES = ['fatal', 'error', 'warning', 'info'];

    public const SOURCES = ['php_exception', 'js_error', 'unhandled_rejection', 'api_error', 'manual_report'];

    public const STATUSES = ['open', 'investigating', 'resolved', 'ignored'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'app_version_code' => 'integer',
            'occurrence_count' => 'integer',
            'breadcrumbs' => 'array',
            'context' => 'array',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $log): void {
            if (empty($log->reference_code)) {
                $log->reference_code = 'ERR-'.strtoupper(Str::random(8));
            }
        });
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }
}
