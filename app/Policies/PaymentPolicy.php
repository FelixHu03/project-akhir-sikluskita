<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'user' || $this->manage($user);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $payment->user_id === $user->id || $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $user->role === 'user' && $user->status === 'approved' && $user->account_type === 'personal';
    }

    public function submitProof(User $user, Payment $payment): bool
    {
        return $payment->user_id === $user->id
            && $user->role === 'user'
            && $user->status === 'approved'
            && $payment->provider === 'manual'
            && $payment->kind !== 'product'
            && in_array($payment->status, ['unpaid', 'rejected'], true);
    }

    public function manage(User $user): bool
    {
        return $user->status === 'approved' && in_array($user->role, ['admin', 'super_admin'], true);
    }

    public function review(User $user, Payment $payment): bool
    {
        return $this->manage($user) && $payment->user_id !== $user->id && $payment->provider === 'manual' && $payment->kind !== 'product';
    }

    public function payWithMidtrans(User $user, Payment $payment): bool
    {
        return $payment->user_id === $user->id && $user->role === 'user' && $user->status === 'approved'
            && $payment->provider === 'midtrans' && in_array($payment->status, ['unpaid', 'pending'], true)
            && ($payment->kind !== 'product' || ($payment->productOrder?->inventory_status === 'reserved' && $payment->productOrder->expires_at->gt(now()->addSeconds(20))));
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }
}
