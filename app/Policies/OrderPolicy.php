<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrderPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return $user->hasPermissionTo('orders.view');
    }

    public function view(User $user, Order $order)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // Users can view orders from their company (as supplier) or orders to their company (as buyer)
        return ($user->company_id === $order->company_id || $user->company_id === $order->buyer_company_id)
            && $user->hasPermissionTo('orders.view');
    }

    public function create(User $user)
    {
        return $user->hasPermissionTo('orders.create');
    }

    public function update(User $user, Order $order)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // Only the buyer company can update draft orders
        return $user->company_id === $order->buyer_company_id &&
            $order->status === 'draft' &&
            $user->hasPermissionTo('orders.update');
    }

    public function approve(User $user, Order $order)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // Only the supplier company can approve orders
        return $user->company_id === $order->company_id &&
            $order->status === 'pending' &&
            $user->hasPermissionTo('orders.approve');
    }

    public function reject(User $user, Order $order)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // Only the supplier company can reject orders
        return $user->company_id === $order->company_id &&
            $order->status === 'pending' &&
            $user->hasPermissionTo('orders.reject');
    }

    public function ship(User $user, Order $order)
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        // Only the supplier company can ship orders
        return $user->company_id === $order->company_id &&
            $order->status === 'approved' &&
            $user->hasPermissionTo('orders.ship');
    }
}