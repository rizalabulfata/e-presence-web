<?php

namespace App\Domain\Device\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeviceStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $schoolId,
        public string $deviceUuid,
        public string $name,
        public string $status,
        public ?string $lastHeartbeatAt = null,
        public ?string $clientVersion = null,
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
        return 'DeviceStatusChanged';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'device_uuid' => $this->deviceUuid,
            'name' => $this->name,
            'status' => $this->status,
            'last_heartbeat_at' => $this->lastHeartbeatAt,
            'client_version' => $this->clientVersion,
        ];
    }
}
