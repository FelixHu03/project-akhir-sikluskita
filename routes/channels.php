<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('admin.dashboard', function (User $user) {

    return $user->status === 'approved'
        && in_array(
            $user->role,
            ['admin', 'super_admin'],
            true
        );

});

Broadcast::channel('account.{id}', function (User $user, int $id) {

    return (int) $user->id === $id;

});

Broadcast::channel('admin.payments', function (User $user): bool {
    return $user->status === 'approved'
        && in_array($user->role, ['admin', 'super_admin'], true);
});

Broadcast::channel('payments.{id}', function (User $user, int $id): bool {
    return (int) $user->id === $id;
});

Broadcast::channel('admin.subscriptions', function (User $user): bool {
    return $user->status === 'approved' && in_array($user->role, ['admin', 'super_admin'], true);
});
Broadcast::channel('subscriptions.{id}', function (User $user, int $id): bool {
    return (int) $user->id === $id;
});

Broadcast::channel('admin.company-requests', function (User $user): bool {
    return $user->status === 'approved' && in_array($user->role, ['admin', 'super_admin'], true);
});
Broadcast::channel('company-requests.{id}', function (User $user, int $id): bool {
    return (int) $user->id === $id && $user->account_type === 'business';
});
