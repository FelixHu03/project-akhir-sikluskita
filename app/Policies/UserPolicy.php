<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    // Melihat daftar pengguna
    public function viewAny(User $user): bool
    {
        return $user->status === 'approved'
            && in_array($user->role, ['admin', 'super_admin'], true);
    }

    // Melihat detail pengguna
    public function view(User $user, User $model): bool
    {
        return $this->viewAny($user)
            && (
                $user->role === 'super_admin'
                || $model->role === 'user'
            );
    }

    // Membuat akun
    public function create(User $user): bool
    {
        return false;
    }

    // Edit informasi pribadi
    public function update(User $user, User $model): bool
    {
        return $this->viewAny($user)
            && (
                (
                    $user->role === 'super_admin'
                    && in_array($model->role, ['user', 'admin'], true)
                )
                || (
                    $user->role === 'admin'
                    && $model->role === 'user'
                )
            );
    }

    // Approve akun - Admin & Super Admin
    public function approve(User $user, User $model): bool
    {
        return $this->viewAny($user)
            && $model->role === 'user'
            && $model->status === 'pending';
    }

    // Reject akun - Admin & Super Admin
    public function reject(User $user, User $model): bool
    {
        return $this->approve($user, $model);
    }

    // Change Role - Super Admin Only
    public function changeRole(User $user, User $model): bool
    {
        return $user->role === 'super_admin'
            && $user->status === 'approved'
            && $user->id !== $model->id
            && (
                $model->role === 'admin'
                || (
                    $model->role === 'user'
                    && $model->status === 'approved'
                )
            );
    }

    // Menghapus akun
    public function delete(User $user, User $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, User $model): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, User $model): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
