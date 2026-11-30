<?php

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;

class SubscriptionPolicy
{
    public function manage(User $user): bool
    {
        return $user->status === 'approved' && in_array($user->role, ['admin', 'super_admin'], true);
    }

    public function cancel(User $user, Subscription $subscription): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Subscription $subscription): bool
    {
        return false;
    }
}
