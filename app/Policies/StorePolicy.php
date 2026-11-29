<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\User;

class StorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('stores.view');
    }

    public function view(User $user, Store $store): bool
    {
        return $user->hasRole('super_admin')
            || ($user->can('stores.view')
                && (! $user->hasRole('vendor') || $store->vendor->user_id === $user->id));
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin')
            || ($user->can('stores.create')
                && (! $user->hasRole('vendor') || $user->vendor()->exists()));
    }

    public function update(User $user, Store $store): bool
    {
        return $user->hasRole('super_admin')
            || ($user->can('stores.update')
                && (! $user->hasRole('vendor') || $store->vendor->user_id === $user->id));
    }

    public function delete(User $user, Store $store): bool
    {
        return $user->hasRole('super_admin')
            || ($user->can('stores.delete')
                && (! $user->hasRole('vendor') || $store->vendor->user_id === $user->id));
    }
}
