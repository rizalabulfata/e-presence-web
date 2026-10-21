<?php

namespace App\Domain\Notification\Contracts;

use App\Domain\Notification\Models\PushToken;
use Illuminate\Support\Collection;

interface PushNotificationService
{
    /**
     * Send a single push notification to a device token.
     *
     * @param  array<string, mixed>  $data
     */
    public function send(PushToken $token, string $title, string $body, array $data = []): bool;

    /**
     * Send push notification to multiple tokens in batch.
     *
     * @param  Collection<int, PushToken>  $tokens
     * @param  array<string, mixed>  $data
     */
    public function sendMultiple(Collection $tokens, string $title, string $body, array $data = []): int;
}
