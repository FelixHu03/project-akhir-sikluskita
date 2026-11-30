<?php

namespace App\Observers;

use App\Events\SubscriptionUpdated;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class SubscriptionObserver
{
    public function saved(Subscription $subscription): void
    {
        $userId = $subscription->user_id;
        DB::afterCommit(function () use ($userId): void {
            rescue(fn () => SubscriptionUpdated::dispatch($userId));
        });
    }
}
