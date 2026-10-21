<?php

namespace App\Domain\Notification\Jobs;

use App\Domain\Notification\Contracts\PushNotificationService;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Shared\Middleware\SetCurrentSchoolJobMiddleware;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendPushNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public int $pushTokenId,
        public string $title,
        public string $body,
        public array $data = [],
        public ?int $schoolId = null,
    ) {}

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            new SetCurrentSchoolJobMiddleware,
        ];
    }

    public function handle(PushNotificationService $pushService): void
    {
        $token = PushToken::find($this->pushTokenId);

        if (! $token || ! $token->is_active) {
            return;
        }

        $pushService->send($token, $this->title, $this->body, $this->data);
    }
}
