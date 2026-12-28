<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Booking;
use App\Models\User;

/**
 * Bookings follow the orders' permissions. They come only from the booking page and change only through
 * App\Shop\Bookings, so nothing is created, edited or deleted here.
 */
class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->allows(Permission::OrdersView);
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->allows(Permission::OrdersView);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Booking $booking): bool
    {
        return false;
    }

    public function delete(User $user, Booking $booking): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
