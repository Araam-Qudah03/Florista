<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OrderResource;
use App\Http\Resources\V1\UserResource;
use App\Http\Resources\V1\WaiterCallResource;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Shop\LiveOrders;
use App\Shop\ShopStatus;
use App\Shop\Unseen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Everything the live screen of the app shows, in one call (the app asks every few seconds). An account that may not
 * see the orders gets none; "user" carries its present role and permissions, so a change reaches the app at once.
 */
class LiveController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        ['pending' => $pending, 'working' => $working, 'calls' => $calls] = $request->user()->allows(Permission::OrdersView)
            ? LiveOrders::now()
            : ['pending' => collect(), 'working' => collect(), 'calls' => collect()];

        return response()->json([
            'receiving' => ShopStatus::acceptsOrders(),
            'shop_status' => ShopStatus::payload(),
            'counts' => [
                'pending' => $pending->count(),
                'working' => $working->count(),
                'waiter_calls' => $calls->count(),
            ],
            // New booking requests to answer; not part of the orders or their alarm
            'bookings_waiting' => $request->user()->allows(Permission::OrdersView) ? Booking::waiting()->count() : 0,
            // Contact page messages nobody read yet, for the accounts that may see them
            'messages_new' => $request->user()->allows(Permission::MessagesManage) ? ContactMessage::whereNull('read_at')->count() : 0,
            // What arrived since this account last opened each section: the numbers on them
            'unseen' => Unseen::counts($request->user()),
            'pending' => OrderResource::collection($pending),
            'working' => OrderResource::collection($working),
            'waiter_calls' => WaiterCallResource::collection($calls),
            'user' => new UserResource($request->user()),
            'poll_seconds' => (int) config('shop.orders.board_poll_seconds'),
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
