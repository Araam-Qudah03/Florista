<?php

namespace App\Http\Controllers;

use App\Shop\CustomerSession;
use App\Shop\Loyalty;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * "My orders": the signed-in customer's orders, newest first, as on the platform's customer profile.
 */
class OrderController extends Controller
{
    public function index(): View
    {
        $customer = CustomerSession::current();

        return view('pages.orders', [
            'customer' => $customer,
            'points' => $customer && Loyalty::isOn() ? Loyalty::balance($customer) : null,
            'orders' => $customer?->orders()->withSum('lines', 'qty')->withExists('review')->latest('id')->limit(50)->get() ?? collect(),
            'title' => __('orders.mine'),
            'page' => 'orders',
        ]);
    }

    public function signOut(): RedirectResponse
    {
        CustomerSession::forget();

        return redirect()->route('orders.index');
    }
}
