<?php
namespace App\Events;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Queue\SerializesModels;

class DevicePaired implements ShouldBroadcast
{
    use SerializesModels;

    public function __construct(
        public string $deviceId,
        public string $deviceSecret,
        public string $deviceToken
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("device.{$this->deviceId}");
    }

    public function broadcastAs(): string
    {
        return 'device.paired';
    }

    public function broadcastWith(): array
    {
        return [
            'status' => 'paired',
            'device_secret' => $this->deviceSecret,
            'device_token' => $this->deviceToken,
        ];
    }
}