<?php

namespace App\Policies;

use App\Models\User;

class PaymentSettingPolicy
{
    public function manage(User $user): bool
    {
        return $user->role === 'super_admin' && $user->status === 'approved';
    }
}
