<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class AccountStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public int $userId
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('account.' . $this->userId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'account.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'updated' => true,
        ];
    }
}
