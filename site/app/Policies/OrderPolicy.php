<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\User;

/**
 * The owner, and staff with the permission for it, work the orders. Orders come only from checkout and are never edited or deleted: they move on by
 * status (Order::moveTo) and CliQ review (Order::confirmPayment / rejectPayment), which keep a history.
 */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->allows(Permission::OrdersView);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->allows(Permission::OrdersView);
    }

    public function work(User $user, Order $order): bool
    {
        return $user->allows(Permission::OrdersStatus);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->allows(Permission::OrdersCancel);
    }

    public function export(User $user): bool
    {
        return $user->allows(Permission::OrdersView);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Order $order): bool
    {
        return false;
    }

    public function delete(User $user, Order $order): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
