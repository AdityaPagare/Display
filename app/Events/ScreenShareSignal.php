<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Broadcasting\PrivateChannel;

class ScreenShareSignal implements ShouldBroadcast
{
    public function __construct(
        public string $deviceId,
        public string $type,      // 'offer', 'answer', 'ice'
        public array $payload,    // sdp or ice candidate data
        public string $sender     // 'admin' or 'tv'
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("device.{$this->deviceId}");
    }

    public function broadcastAs(): string
    {
        return 'screenshare.signal';
    }

    public function broadcastWith(): array
    {
        return [
            'type' => $this->type,
            'payload' => $this->payload,
            'sender' => $this->sender,
        ];
    }
}