<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OrderResource;
use App\Models\Order;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Order detail and the buttons of the live screen. Same rules as the web: Accept sets Confirmed, then one next
 * step at a time; Cancel needs a reason. A move that is no longer possible answers 409 with the fresh order.
 */
class OrderController extends Controller
{
    /** From five minutes to one day. */
    private const ARRIVAL_RULES = ['integer', 'min:5', 'max:1440'];

    /** The day of a normal delivery: today or later. */
    private const DAY_RULES = ['date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:+1 year'];

    /**
     * Today's orders (shop time), newest first, every status, with the day's count and sales.
     */
    public function today(Request $request): JsonResponse
    {
        $seesSales = $request->user()->allows(Permission::SalesView);
        $orders = Order::with(['lines', 'salesUnit'])->where('created_at', '>=', today())->latest('id')->get();
        $kept = $orders->where('status', '!=', OrderStatus::Cancelled);

        return response()->json([
            'date' => today()->toDateString(),
            'sales_hidden' => ! $seesSales,
            'summary' => [
                'orders' => $kept->count(),
                'cancelled' => $orders->count() - $kept->count(),
                'open' => $orders->filter(fn (Order $order): bool => $order->status->isOpen())->count(),
                // Older builds need a number here; "sales_hidden" tells the app not to show it
                'sales' => $seesSales ? round((float) $kept->sum('total'), 2) : 0,
            ],
            'data' => OrderResource::collection($orders),
            // Completed today, also when the order came on an earlier day (from app 1.4.6)
            'completed' => OrderResource::collection(
                Order::with(['lines', 'salesUnit'])->where('status', OrderStatus::Completed)
                    ->whereHas('statusChanges', fn (Builder $changes): Builder => $changes->where('to_status', OrderStatus::Completed)->where('created_at', '>=', today()))
                    ->latest('id')->get()
            ),
        ]);
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($this->loaded($order));
    }

    public function accept(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['arrival_minutes' => ['nullable', ...self::ARRIVAL_RULES], 'arrival_date' => ['nullable', ...self::DAY_RULES]]);

        return $this->move($request, $order, OrderStatus::Confirmed, arrival: self::arrivalOf($data['arrival_date'] ?? null, $data['arrival_minutes'] ?? null));
    }

    /**
     * The team changes the arrival of an accepted delivery: a time for fast delivery, a day for normal delivery.
     */
    public function arrival(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['minutes' => ['required_without:date', ...self::ARRIVAL_RULES], 'date' => ['nullable', ...self::DAY_RULES]]);

        return $this->attempt($order, fn () => $order->setArrival(self::arrivalOf($data['date'] ?? null, $data['minutes'] ?? null), $request->user()));
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:300']]);

        return $this->move($request, $order, OrderStatus::Cancelled, trim($data['reason']));
    }

    public function status(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)->except([OrderStatus::Pending, OrderStatus::Cancelled])],
        ]);

        return $this->move($request, $order, OrderStatus::from($data['status']));
    }

    public function receipt(Order $order): StreamedResponse
    {
        abort_unless($order->receipt_path && Storage::disk('local')->exists($order->receipt_path), 404);

        return Storage::disk('local')->response($order->receipt_path);
    }

    private static function arrivalOf(?string $date, int|string|null $minutes): int|Carbon|null
    {
        return match (true) {
            $date !== null => Carbon::parse($date),
            $minutes !== null => (int) $minutes,
            default => null,
        };
    }

    private function move(Request $request, Order $order, OrderStatus $to, ?string $reason = null, int|Carbon|null $arrival = null): JsonResponse
    {
        return $this->attempt($order, fn () => $order->moveTo($to, $request->user(), $reason, $arrival));
    }

    private function attempt(Order $order, Closure $change): JsonResponse
    {
        try {
            $change();
        } catch (InvalidArgumentException) {
            return response()->json([
                'message' => __('admin.order.stale', ['n' => $order->number]),
                'order' => new OrderResource($this->loaded($order->refresh())),
            ], 409);
        }

        return (new OrderResource($this->loaded($order)))->response();
    }

    private function loaded(Order $order): Order
    {
        return $order->load(['lines', 'salesUnit', 'statusChanges.user']);
    }
}
