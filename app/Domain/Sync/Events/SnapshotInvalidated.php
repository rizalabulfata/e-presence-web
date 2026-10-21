<?php

namespace App\Domain\Sync\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SnapshotInvalidated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $schoolId,
        public string $reason,
        public ?string $entityType = null,
        public ?int $newCursor = null,
    ) {}

    /**
     * @return array<Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('school.'.$this->schoolId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'SnapshotInvalidated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'reason' => $this->reason,
            'entity_type' => $this->entityType,
            'new_cursor' => $this->newCursor,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
