<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Announcement;

class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->status === 'approved'
            && in_array($user->role, ['admin', 'super_admin'], true);
    }

    public function view(User $user, Announcement $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Announcement $model): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Announcement $model): bool
    {
        return $user->role === 'super_admin'
            && $user->status === 'approved';
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}