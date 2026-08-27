<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;

class ContentImage implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

   public function __construct(
        public string $deviceId,
        public ?string $mediaUrl,
        public string $type = 'image',
        public ?string $contentStartedAt = null,
        public ?array $slides = null,
        public ?int $slideDurationSeconds = null,
        public ?string $siteUrl = null
    ) {}
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("device.{$this->deviceId}");
    }

    public function broadcastAs(): string
    {
        return 'content.image';
    }

    public function broadcastWith(): array
{
    return [
        'image_url' => $this->mediaUrl,
        'type' => $this->type,
        'content_started_at' => $this->contentStartedAt,
        'slides' => $this->slides,
        'slide_duration_seconds' => $this->slideDurationSeconds,
        'site_url' => $this->siteUrl,
    ];
}
}