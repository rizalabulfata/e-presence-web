<?php

namespace App\Domain\Notification\Models;

use App\Domain\Shared\Models\TenantModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int|null $push_token_id
 * @property string|null $recipient_type
 * @property int|null $recipient_id
 * @property string $title
 * @property string $body
 * @property array<string, mixed>|null $payload
 * @property string $status
 * @property string|null $fcm_message_id
 * @property string|null $error_message
 * @property CarbonImmutable|null $sent_at
 * @property CarbonImmutable $created_at
 * @property-read PushToken|null $pushToken
 * @property-read Model|null $recipient
 */
class NotificationLog extends TenantModel
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'sent_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PushToken, $this>
     */
    public function pushToken(): BelongsTo
    {
        return $this->belongsTo(PushToken::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function recipient(): MorphTo
    {
        return $this->morphTo();
    }
}
