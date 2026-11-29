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
        return $user->hasRole('admin')
            || ($user->can('products.view') && $product->store->vendor->user_id === $user->id);
    }

    public function create(User $user, ?Store $store = null): bool
    {
        if (! $user->can('products.create')) {
            return false;
        }

        return $user->hasRole('admin')
            || ($store !== null && $store->vendor->user_id === $user->id);
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasRole('admin')
            || ($user->can('products.update') && $product->store->vendor->user_id === $user->id);
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->hasRole('admin')
            || ($user->can('products.delete') && $product->store->vendor->user_id === $user->id);
    }
}
