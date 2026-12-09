<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Contracts\Auth\Authenticatable;

class OrderPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $user instanceof Admin && $user->hasPermission('orders.view');
    }

    public function view(Authenticatable $user, Order $order): bool
    {
        if ($user instanceof Customer) {
            return (int) $order->customer_id === (int) $user->getKey();
        }

        return $user instanceof Admin && $user->hasPermission('orders.view');
    }

    public function create(Authenticatable $user): bool
    {
        return $user instanceof Admin && $user->hasPermission('orders.create');
    }

    public function update(Authenticatable $user, Order $order): bool
    {
        return $user instanceof Admin && $user->hasPermission('orders.update');
    }

    public function delete(Authenticatable $user, Order $order): bool
    {
        return $user instanceof Admin && $user->hasPermission('orders.delete');
    }
}
