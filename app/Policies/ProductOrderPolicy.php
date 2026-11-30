<?php

namespace App\Policies;

use App\Models\ProductOrder;
use App\Models\User;

class ProductOrderPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === 'user' || $this->manage($user);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ProductOrder $productOrder): bool
    {
        return $productOrder->user_id === $user->id || $this->manage($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->role === 'user' && $user->status === 'approved';
    }

    public function manage(User $user): bool
    {
        return $user->status === 'approved' && in_array($user->role, ['admin', 'super_admin'], true);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ProductOrder $productOrder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ProductOrder $productOrder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ProductOrder $productOrder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ProductOrder $productOrder): bool
    {
        return false;
    }
}
