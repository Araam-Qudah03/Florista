<?php

namespace App\Shop;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SalesUnit;
use App\Shop\Push\StaffPush;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves the cart as an order, the way Baianati Platform saves it: lines with their options and notes as priced now,
 * the channel (delivery with its address and band fee, pickup, table or street unit), totals, payment method and the
 * CliQ receipt (private disk). The order starts as Pending, the first entry of its status history.
 */
class PlaceOrder
{
    public function __construct(private Cart $cart) {}

    /**
     * @param  string|null  $reward  what the customer uses points for (Loyalty::offer); null when keeping them
     * @param  float|null  $pointsDiscount  the amount they were shown for it
     * @param  int|null  $points  the points they were shown for it
     * @param  string  $deliveryType  the kind of delivery the customer picked (DeliveryQuote)
     * @param  array{building: string, street: string, apartment: string, floor: string, directions: string, km: float}|null  $address
     */
    public function handle(
        Customer $customer,
        OrderChannel $channel,
        PaymentMethod $payment,
        ?array $address = null,
        ?SalesUnit $unit = null,
        ?string $tableCode = null,
        ?string $carType = null,
        ?string $carColor = null,
        ?string $notes = null,
        ?UploadedFile $receipt = null,
        ?string $reward = null,
        ?float $pointsDiscount = null,
        ?int $points = null,
        string $deliveryType = DeliveryQuote::NORMAL,
    ): Order {
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('checkout.cart_empty')]);
        }
        if (! ShopStatus::acceptsOrders()) {
            throw ValidationException::withMessages(['closed' => __('orders.closed')]);
        }

        $prepMinutes = $this->cart->prepMinutes() + ShopStatus::extraMinutes();
        $quote = $channel === OrderChannel::Delivery && $address ? DeliveryQuote::for($deliveryType, $address, $prepMinutes) : null;

        if ($channel === OrderChannel::Delivery && ! $quote?->available()) {
            throw ValidationException::withMessages(['savedAddress' => $quote->problem ?? __('checkout.need_addr')]);
        }

        $fee = $quote->fee ?? 0.0;
        $window = $quote?->window;
        // The day of a normal delivery is kept as its start and end; the minutes say how far they were when the order was placed
        $estimate = $window ? array_map(fn (Carbon $at): int => (int) ceil(now()->diffInMinutes($at)), $window) : $quote?->minutes;
        $subtotal = $this->cart->subtotal();
        $receiptPath = $receipt?->store('receipts', 'local');

        $order = DB::transaction(function () use ($customer, $channel, $payment, $address, $unit, $tableCode, $carType, $carColor, $notes, $receiptPath, $lines, $fee, $subtotal, $prepMinutes, $quote, $window, $estimate, $reward, $pointsDiscount, $points): Order {
            $offer = ['points' => 0, 'discount' => 0.0, 'gift' => null, 'rule' => null];
            $left = null;
            if ($reward !== null) {
                // Locked, so two orders at the same moment cannot spend the same points
                $locked = Customer::lockForUpdate()->findOrFail($customer->id);
                $offer = Loyalty::offer($locked, $subtotal, $reward, $points);

                if (! $offer || abs($offer['discount'] - (float) $pointsDiscount) > 0.001 || ($points !== null && $points !== $offer['points'])) {
                    throw ValidationException::withMessages(['reward' => __('loyalty.changed')]);
                }

                $left = Loyalty::balance($locked) - $offer['points'];
            }

            $order = Order::create([
                'number' => $this->nextNumber(),
                'reference' => $this->newReference(),
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'channel' => $channel,
                'delivery_method' => $channel->deliveryMethod(),
                'sales_unit_id' => $unit?->id,
                'sales_unit_name' => $unit?->name,
                'table_code' => $unit ? ($tableCode ?: $unit->code) : null,
                'address' => $channel === OrderChannel::Delivery ? collect($address)->except('km')->all() : null,
                'distance_km' => $channel === OrderChannel::Delivery ? $address['km'] : null,
                'express' => $quote?->type === DeliveryQuote::FAST,
                'delivery_from_minutes' => $estimate[0] ?? null,
                'delivery_to_minutes' => $estimate[1] ?? null,
                'delivery_due_from' => $window[0] ?? null,
                'delivery_due_to' => $window[1] ?? null,
                'car_type' => $channel === OrderChannel::Street ? $carType : null,
                'car_color' => $channel === OrderChannel::Street ? $carColor : null,
                'subtotal' => $subtotal,
                'delivery_fee' => $fee,
                'discount' => $offer['discount'],
                'points_used' => $offer['points'],
                'points_rule' => $offer['rule'],
                'points_left' => $left,
                'total' => Money::round($subtotal - $offer['discount'] + $fee),
                'payment_method' => $payment,
                'payment_status' => $payment->initialPaymentStatus(),
                'receipt_path' => $receiptPath,
                'notes' => filled($notes) ? $notes : null,
                'prep_minutes' => $prepMinutes,
                'status' => OrderStatus::Pending,
                'locale' => app()->getLocale(),
            ]);

            foreach ($lines as $line) {
                $order->lines()->create([
                    'product_id' => $line->product->id,
                    'name_ar' => $line->product->name_ar,
                    'name_en' => $line->product->name_en,
                    'unit_price' => $line->unitPrice(),
                    'qty' => $line->qty,
                    'options' => $line->values->map(fn ($value): array => [
                        'group_ar' => $value->group->name_ar,
                        'group_en' => $value->group->name_en,
                        'name_ar' => $value->name_ar,
                        'name_en' => $value->name_en,
                        'price' => (float) $value->price,
                    ])->all(),
                    'note' => $line->note !== '' ? $line->note : null,
                    'total' => $line->total(),
                ]);
            }

            if ($offer['gift'] !== null) {
                // A line of its own, so every screen, print and older app shows the team what to add
                $order->lines()->create([
                    'name_ar' => __('loyalty.gift_line', ['gift' => $offer['gift']], 'ar'), 'name_en' => __('loyalty.gift_line', ['gift' => $offer['gift']], 'en'),
                    'unit_price' => 0, 'qty' => 1, 'options' => [], 'total' => 0,
                ]);
            }

            $order->statusChanges()->create(['from_status' => null, 'to_status' => OrderStatus::Pending->value]);

            Loyalty::redeem($order);

            return $order;
        });

        $this->cart->clear();
        StaffPush::newOrder($order);

        return $order;
    }

    /**
     * Order numbers follow on from config('shop.orders.first_number'); the row lock keeps two orders from sharing one.
     */
    private function nextNumber(): int
    {
        $last = Order::lockForUpdate()->max('number');

        return $last ? $last + 1 : (int) config('shop.orders.first_number');
    }

    /**
     * The tracking link's key: random, so nobody can guess another customer's order.
     */
    private function newReference(): string
    {
        do {
            $reference = Str::lower(Str::random(10));
        } while (Order::where('reference', $reference)->exists());

        return $reference;
    }
}
