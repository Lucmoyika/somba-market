<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.view');
    }

    public function view(User $user, Product $product): bool
    {
        return $user->hasRole('super_admin')
            || ($user->can('products.view')
                && (! $user->hasRole('vendor') || $product->store->vendor->user_id === $user->id));
    }

    public function create(User $user, ?Store $store = null): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->can('products.create')
            && (! $user->hasRole('vendor')
                || ($user->vendor()->exists() && ($store === null || $store->vendor->user_id === $user->id)));
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasRole('super_admin')
            || ($user->can('products.update')
                && (! $user->hasRole('vendor') || $product->store->vendor->user_id === $user->id));
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->hasRole('super_admin')
            || ($user->can('products.delete')
                && (! $user->hasRole('vendor') || $product->store->vendor->user_id === $user->id));
    }
}
