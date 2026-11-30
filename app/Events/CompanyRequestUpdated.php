<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class CompanyRequestUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public int $userId) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin.company-requests'), new PrivateChannel('company-requests.'.$this->userId)];
    }

    public function broadcastAs(): string
    {
        return 'company-requests.updated';
    }

    /** @return array{updated: bool} */
    public function broadcastWith(): array
    {
        return ['updated' => true];
    }
}
