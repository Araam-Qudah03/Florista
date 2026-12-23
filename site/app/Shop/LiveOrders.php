<?php

namespace App\Shop;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Models\WaiterCall;
use Illuminate\Database\Eloquent\Collection;

/**
 * What the live orders screen and the dashboard app show: open orders (new ones first to accept) and waiting
 * waiter calls.
 */
final class LiveOrders
{
    /**
     * @return array{pending: Collection<int, Order>, working: Collection<int, Order>, calls: Collection<int, WaiterCall>}
     */
    public static function now(): array
    {
        $open = Order::open()->with(['lines', 'salesUnit'])->orderBy('id')->get();

        return [
            'pending' => $open->where('status', OrderStatus::Pending)->values(),
            'working' => $open->where('status', '!=', OrderStatus::Pending)->values(),
            'calls' => WaiterCall::waiting()->with('salesUnit')->latest('id')->get(),
        ];
    }

    public static function handleCall(WaiterCall $call, User $by): void
    {
        WaiterCall::whereKey($call->id)->whereNull('handled_at')->update(['handled_at' => now(), 'handled_by' => $by->id]);
    }
}
