<?php

declare(strict_types=1);

namespace App\Domain\Card\Models;

use App\Domain\Roster\Models\Identifier;
use App\Domain\Shared\Models\TenantModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $identifier_id
 * @property string|null $from_status
 * @property string $to_status
 * @property string|null $reason
 * @property string|null $actor_type
 * @property int|null $actor_id
 * @property string $channel
 * @property CarbonImmutable $created_at
 * @property-read Identifier $identifier
 */
class IdentifierStatusHistory extends TenantModel
{
    protected $table = 'identifier_status_history';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function identifier(): BelongsTo
    {
        return $this->belongsTo(Identifier::class);
    }

    public function actor(): MorphTo
    {
        return $this->morphTo();
    }
}
