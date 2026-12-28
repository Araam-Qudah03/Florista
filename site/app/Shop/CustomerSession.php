<?php

namespace App\Shop;

use App\Models\Customer;
use App\Models\Order;

/**
 * The signed-in customer. Every order is placed by one, as on Baianati Platform: name and phone, and the account is
 * created on first sign-in. The WhatsApp code comes in a later step; until then sign-in works in local and test builds
 * only: without the code, anyone who types a customer's phone would see that customer's orders.
 */
final class CustomerSession
{
    private const SESSION_KEY = 'customer_id';

    public static function current(): ?Customer
    {
        $id = session(self::SESSION_KEY);

        return $id ? Customer::find($id) : null;
    }

    public static function owns(Order $order): bool
    {
        return $order->customer_id !== null && session(self::SESSION_KEY) === $order->customer_id;
    }

    public static function signIn(string $name, string $phone): Customer
    {
        $customer = Customer::updateOrCreate(['phone' => $phone], ['name' => $name]);
        session()->regenerate();
        session([self::SESSION_KEY => $customer->id]);

        return $customer;
    }

    /**
     * Signs the customer out of this browser, with the address and anything else that was theirs. The cart stays.
     */
    public static function forget(): void
    {
        session()->forget([self::SESSION_KEY, 'checkout.address', 'order_placed']);
        session()->regenerate();
    }
}
