<?php

namespace App\Policies;

use App\Models\CompanyRequest;
use App\Models\User;

class CompanyRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return ($user->role === 'user' && $user->account_type === 'business') || $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $user->role === 'user' && $user->account_type === 'business'
            && $user->status === 'approved' && filled($user->company_name);
    }

    public function view(User $user, CompanyRequest $record): bool
    {
        return $record->user_id === $user->id || $this->manage($user);
    }

    public function manage(User $user): bool
    {
        return $user->status === 'approved' && in_array($user->role, ['admin', 'super_admin'], true);
    }

    public function quote(User $user, CompanyRequest $record): bool
    {
        return $this->manage($user);
    }

    public function accept(User $user, CompanyRequest $record): bool
    {
        return $this->create($user) && $record->user_id === $user->id;
    }

    public function audit(User $user): bool
    {
        return $user->role === 'super_admin' && $user->status === 'approved';
    }
}
