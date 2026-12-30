<?php

namespace App\Shop;

use App\Models\Booking;
use Illuminate\Support\Carbon;

/**
 * What one kind of delivery costs for an address, and when it arrives. The customer picks the kind at checkout:
 *
 * - fast: only while the owner has it on, inside the shop's own area (express.area) and up to express.max_km by road.
 *   It has its own prices from kilometre to kilometre, and the time the owner wrote.
 * - normal: by area (DeliveryPricing::rowFor). An area may have days and hours of delivery: the order then arrives
 *   inside the next of them. An area without them is told the usual estimate.
 *
 * Checkout shows this and PlaceOrder asks again, so a price or a condition is never taken from the browser.
 */
final readonly class DeliveryQuote
{
    public const FAST = 'fast';

    public const NORMAL = 'normal';

    /**
     * @param  string|null  $problem  why this kind is not available, for the customer; null when it is
     * @param  array{int, int}|null  $minutes  the earliest and the latest arrival, from the moment the shop accepts
     * @param  array{Carbon, Carbon}|null  $window  the delivery hours of the area, when it has them
     */
    private function __construct(
        public string $type,
        public ?float $fee = null,
        public ?string $problem = null,
        public ?array $minutes = null,
        public ?array $window = null,
    ) {}

    /**
     * The kinds a customer can pick from.
     *
     * @return list<string>
     */
    public static function types(): array
    {
        return config('shop.delivery.express.enabled') ? [self::FAST, self::NORMAL] : [self::NORMAL];
    }

    /**
     * @param  array{km?: float|int|string, lat?: float, lng?: float}  $address
     */
    public static function for(string $type, array $address, int $prepMinutes = 0): self
    {
        return $type === self::FAST ? self::fast($address, $prepMinutes) : self::normal($address, $prepMinutes);
    }

    public function available(): bool
    {
        return $this->problem === null;
    }

    /**
     * When it arrives, in words: a length of time, or the day and hours of the area.
     */
    public function arrival(?string $locale = null): string
    {
        return match (true) {
            $this->window !== null => self::windowLabel(...$this->window, locale: $locale),
            $this->minutes !== null => DeliveryEstimate::label(...$this->minutes, locale: $locale),
            default => '—',
        };
    }

    /**
     * "between 4:00 pm and 8:00 pm", with the day in front unless it is today.
     */
    public static function windowLabel(Carbon $from, Carbon $to, ?string $locale = null): string
    {
        $label = __('orders.arrival_between', [
            'from' => Booking::timeLabel($from->format('H:i'), $locale),
            'to' => Booking::timeLabel($to->format('H:i'), $locale),
        ], $locale);

        return self::onDay($to, $label, $locale);
    }

    public static function onDay(Carbon $date, string $time, ?string $locale = null): string
    {
        return $date->isToday() ? $time : __('orders.arrival_day', ['day' => Booking::dayLabel($date, $locale), 'time' => $time], $locale);
    }

    /** The condition of fast delivery as customers read it. */
    public static function fastCondition(): string
    {
        return __('checkout.fast_where', [
            'area' => DeliveryPricing::rowName((array) config('shop.delivery.express.area')),
            'km' => DeliveryPricing::kmLabel(config('shop.delivery.express.max_km')),
        ]);
    }

    private static function fast(array $address, int $prepMinutes): self
    {
        $express = config('shop.delivery.express');
        $km = (float) ($address['km'] ?? 0);

        if (! $express['enabled']) {
            return new self(self::FAST, problem: __('checkout.fast_off'));
        }

        $area = $express['area'];
        $near = $km >= 0 && $km <= (float) $express['max_km'];
        // Without the Google map (the demo slider) there is no pin to look at, only the distance
        $inside = ! isset($address['lat'], $address['lng'])
            || DeliveryPricing::straightKm((float) $address['lat'], (float) $address['lng'], (float) $area['lat'], (float) $area['lng']) <= (float) $area['radius_km'];
        $band = $near && $inside ? DeliveryPricing::bandFor($express['bands'], $km) : null;

        return $band === null
            ? new self(self::FAST, problem: __('checkout.fast_not_here', ['where' => self::fastCondition()]))
            : new self(self::FAST, (float) $band['fee'], minutes: DeliveryEstimate::fast($prepMinutes));
    }

    private static function normal(array $address, int $prepMinutes): self
    {
        $row = app(DeliveryPricing::class)->rowFor($address);

        if ($row === null) {
            return new self(self::NORMAL, problem: __('checkout.out_range'));
        }

        $minutes = DeliveryEstimate::normal((float) ($address['km'] ?? 0), $prepMinutes);
        $window = self::nextWindow($row, $minutes[0]);

        return new self(self::NORMAL, (float) $row['fee'], minutes: $window ? null : $minutes, window: $window);
    }

    /**
     * The area's next delivery hours the order can still make: today's when it is ready before they end.
     *
     * @param  array{days?: list<int>, time_from?: ?string, time_to?: ?string}  $row
     * @return array{Carbon, Carbon}|null null when the area has no hours of its own
     */
    private static function nextWindow(array $row, int $earliestMinutes): ?array
    {
        if (blank($row['time_from'] ?? null) || blank($row['time_to'] ?? null)) {
            return null;
        }

        $days = $row['days'] ?? [];
        $earliest = now()->addMinutes($earliestMinutes)->ceilMinutes(5);

        // Eight days: today's hours may be over while today is the only day of the week
        for ($day = 0; $day <= 7; $day++) {
            $date = today()->addDays($day);
            $to = $date->copy()->setTimeFromTimeString($row['time_to']);

            if (($days === [] || in_array($date->dayOfWeek, $days, true)) && $earliest->lt($to)) {
                return [$date->copy()->setTimeFromTimeString($row['time_from'])->max($earliest), $to];
            }
        }

        return null;
    }
}
