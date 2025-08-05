<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProductPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return $user->hasPermissionTo('products.view');
    }

    public function view(User $user, Product $product)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->company_id === $product->company_id && $user->hasPermissionTo('products.view');
    }

    public function create(User $user)
    {
        return $user->hasPermissionTo('products.create');
    }

    public function update(User $user, Product $product)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->company_id === $product->company_id && $user->hasPermissionTo('products.update');
    }

    public function delete(User $user, Product $product)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->company_id === $product->company_id && $user->hasPermissionTo('products.delete');
    }

    public function import(User $user)
    {
        return $user->hasPermissionTo('products.import');
    }
}