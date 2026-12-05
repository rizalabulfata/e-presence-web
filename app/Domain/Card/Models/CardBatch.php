<?php

declare(strict_types=1);

namespace App\Domain\Card\Models;

use App\Domain\Roster\Models\Identifier;
use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Models\TenantModel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property string $name
 * @property int $quantity
 * @property CarbonImmutable|null $received_at
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read User|null $creator
 */
class CardBatch extends TenantModel
{
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [
            'identifiers' => 'kartu RFID pada batch ini',
        ];
    }

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'quantity' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function identifiers(): HasMany
    {
        return $this->hasMany(Identifier::class, 'batch_id');
    }
}
