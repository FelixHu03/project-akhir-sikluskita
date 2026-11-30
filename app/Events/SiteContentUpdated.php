<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class SiteContentUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    /**
     * Create a new event instance.
     */
    public function __construct(public string $resource) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('site.content'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'content.updated';
    }

    /** @return array{resource: string} */
    public function broadcastWith(): array
    {
        return ['resource' => $this->resource];
    }
}
