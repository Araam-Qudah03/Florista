<?php

namespace App\Shop\Push;

use App\Enums\Permission;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\DeviceToken;
use App\Models\Order;
use App\Models\Review;
use App\Models\WaiterCall;
use App\Shop\DeliveryPricing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pushes to the devices of every active account that sees the orders: a new order, a new booking and a waiter call. Sent after the response, so the customer never
 * waits for Firebase. On Android they use the app's own channel with the shop's loud alarm. Bookings,
 * reviews and contact messages go to the accounts that may open them, on a channel with the phone's usual sound. A place
 * without a delivery price goes to the admin alone, who sets the prices.
 */
class StaffPush
{
    public function __construct(private FcmClient $fcm) {}

    public static function newOrder(Order $order): void
    {
        dispatch(fn (StaffPush $push) => $push->sendNewOrder($order->id))->afterResponse();
    }

    public static function waiterCall(WaiterCall $call): void
    {
        dispatch(fn (StaffPush $push) => $push->sendWaiterCall($call->id))->afterResponse();
    }

    public static function newBooking(Booking $booking): void
    {
        dispatch(fn (StaffPush $push) => $push->sendNewBooking($booking->id))->afterResponse();
    }

    public static function newReview(Review $review): void
    {
        dispatch(fn (StaffPush $push) => $push->sendNewReview($review->id))->afterResponse();
    }

    public function sendNewReview(int $reviewId): int
    {
        $review = Review::find($reviewId);

        if (! $review) {
            return 0;
        }

        return $this->toTeam(
            type: 'new_review',
            data: ['review' => (string) $review->id],
            text: fn (string $locale): array => [
                __('app_push.new_review.title', ['stars' => str_repeat('★', $review->rating)], $locale),
                $review->name.($review->text !== '' ? ' — '.Str::limit($review->text, 120) : ''),
            ],
            permission: Permission::ReviewsManage,
            loud: false,
        );
    }

    public static function newMessage(ContactMessage $message): void
    {
        dispatch(fn (StaffPush $push) => $push->sendNewMessage($message->id))->afterResponse();
    }

    public function sendNewMessage(int $messageId): int
    {
        $message = ContactMessage::find($messageId);

        if (! $message) {
            return 0;
        }

        return $this->toTeam(
            type: 'new_message',
            data: ['message' => (string) $message->id],
            text: fn (string $locale): array => [
                __('app_push.new_message.title', [], $locale),
                $message->fullName().' — '.Str::limit($message->message, 120),
            ],
            permission: Permission::MessagesManage,
            loud: false,
        );
    }

    /**
     * A customer's place has no delivery price. Once per customer and place in 6 hours, and at most 5 places an hour, so
     * moving the pin around does not ring again and again.
     *
     * @param  array{lat: float, lng: float, km: float}  $point
     */
    public static function noDeliveryPrice(Customer $customer, array $point, string $place): void
    {
        $key = 'no-delivery-price:'.$customer->id;

        if (RateLimiter::tooManyAttempts($key, 5) || ! Cache::add($key.':'.round($point['lat'], 1).':'.round($point['lng'], 1), true, now()->addHours(6))) {
            return;
        }
        RateLimiter::hit($key, 3600);

        dispatch(fn (StaffPush $push) => $push->sendNoDeliveryPrice($customer->id, $point, $place))->afterResponse();
    }

    /**
     * @param  array{lat: float, lng: float, km: float}  $point
     */
    public function sendNoDeliveryPrice(int $customerId, array $point, string $place): int
    {
        $customer = Customer::find($customerId);

        if (! $customer) {
            return 0;
        }

        return $this->toTeam(
            type: 'no_delivery_price',
            data: ['customer' => (string) $customer->id, 'at' => $point['lat'].','.$point['lng']],
            text: fn (string $locale): array => [
                __('app_push.no_delivery_price.title', [], $locale),
                __($place === '' ? 'app_push.no_delivery_price.body_km' : 'app_push.no_delivery_price.body', [
                    'place' => $place,
                    'km' => DeliveryPricing::kmLabel($point['km']),
                    'name' => $customer->name,
                ], $locale),
            ],
            permission: null,
            loud: false,
        );
    }

    public function sendNewBooking(int $bookingId): int
    {
        $booking = Booking::find($bookingId);

        if (! $booking) {
            return 0;
        }

        return $this->toTeam(
            type: 'new_booking',
            data: ['booking' => $booking->reference],
            text: fn (string $locale): array => [
                __('app_push.new_booking.title', [], $locale),
                __('app_push.new_booking.body', [
                    'product' => $booking->productName($locale),
                    'when' => $booking->whenLabel($locale),
                    'name' => $booking->name,
                ], $locale),
            ],
            loud: false,
        );
    }

    public function sendNewOrder(int $orderId): int
    {
        $order = Order::with('salesUnit')->find($orderId);

        if (! $order) {
            return 0;
        }

        return $this->toTeam(
            type: 'new_order',
            data: ['order' => $order->reference, 'number' => (string) $order->number],
            text: fn (string $locale): array => [
                __('app_push.new_order.title', ['n' => $this->orderNumber($order->number, $locale)], $locale),
                __('app_push.new_order.body', [
                    'place' => $order->placeLabel($locale) ?: $order->channel->label($locale),
                    'name' => $order->customer_name,
                    'total' => number_format((float) $order->total, 2),
                ], $locale),
            ],
        );
    }

    public function sendWaiterCall(int $callId): int
    {
        $call = WaiterCall::with('salesUnit')->find($callId);

        if (! $call) {
            return 0;
        }

        return $this->toTeam(
            type: 'waiter_call',
            data: ['call' => (string) $call->id],
            text: fn (string $locale): array => [
                __('app_push.waiter_call.title', [], $locale),
                trim(($call->salesUnit?->label($locale) ?? '').($call->note ? ' — '.$call->note : '')),
            ],
        );
    }

    /**
     * @param  array<string, string>  $data
     * @param  callable(string): array{0: string, 1: string}  $text
     * @param  Permission|null  $permission  who gets it; null = the admin alone
     * @return int Devices the push reached
     */
    private function toTeam(string $type, array $data, callable $text, ?Permission $permission = Permission::OrdersView, bool $loud = true): int
    {
        if (! $this->fcm->enabled()) {
            return 0;
        }

        $sent = 0;
        $devices = DeviceToken::with('user')->get()
            ->filter(fn (DeviceToken $device): bool => (bool) ($permission ? $device->user?->allows($permission) : $device->user?->isOwner()));

        foreach ($devices as $device) {
            [$title, $body] = $text($device->user->locale === 'en' ? 'en' : 'ar');

            try {
                $response = $this->fcm->send($device->token, [
                    'data' => ['type' => $type] + $data,
                    'notification' => ['title' => $title, 'body' => $body],
                    'android' => [
                        'priority' => 'HIGH',
                        'ttl' => '600s',
                        'notification' => [
                            'channel_id' => config($loud ? 'services.fcm.android_channel' : 'services.fcm.quiet_channel'),
                            'sound' => $loud ? config('services.fcm.sound') : 'default',
                            'notification_priority' => $loud ? 'PRIORITY_MAX' : 'PRIORITY_HIGH',
                            'visibility' => $loud ? 'PUBLIC' : 'PRIVATE',
                            'default_vibrate_timings' => true,
                            'tag' => $type.':'.implode(':', $data),
                        ],
                    ],
                ]);
            } catch (Throwable $e) {
                Log::warning('Push to a team device failed: '.$e->getMessage());

                continue;
            }

            if ($response->successful()) {
                $sent++;
            } elseif (FcmClient::tokenIsDead($response)) {
                $device->delete();
            } else {
                Log::warning('Push to a team device was refused', ['status' => $response->status(), 'error' => $response->json('error.message')]);
            }
        }

        return $sent;
    }

    /**
     * "#1003" for a push title. In Arabic it is wrapped in a left-to-right isolate,
     * so the "#" stays in front of the number in a right-to-left title.
     */
    private function orderNumber(int|string $number, string $locale): string
    {
        return $locale === 'ar' ? "\u{2066}#{$number}\u{2069}" : "#{$number}";
    }
}
