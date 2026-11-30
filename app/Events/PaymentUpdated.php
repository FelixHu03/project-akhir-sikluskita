<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class PaymentUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public int $userId) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('admin.payments'),
            new PrivateChannel('payments.'.$this->userId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'payments.updated';
    }

    /** @return array{updated: bool} */
    public function broadcastWith(): array
    {
        return ['updated' => true];
    }
}
