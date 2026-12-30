<?php

namespace App\Shop;

use App\Models\Booking;
use Illuminate\Support\Carbon;

/**
 * What one kind of delivery costs for an address, and when it arrives. The customer picks the kind at checkout:
 *
 * - fast: only while the owner has it on, inside the shop's own area (express.area) and up to express.max_km by road.
 *   It has its own prices from kilometre to kilometre, and the time the owner wrote.
 * - normal: by area (DeliveryPricing::rowFor). It is told as a day, never as a time: the next delivery day of the area.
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
     * @param  array{Carbon, Carbon}|null  $window  the day of a normal delivery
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
     * When it arrives, in words: a length of time for fast delivery, the day for normal delivery.
     */
    public function arrival(?string $locale = null): string
    {
        return match (true) {
            $this->window !== null => self::dayLabel($this->window[1], $locale),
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

    /** "Today", or the day with its date. */
    public static function dayLabel(Carbon $date, ?string $locale = null): string
    {
        return $date->isToday() ? __('orders.arrival_today', [], $locale) : Booking::dayLabel($date, $locale);
    }

    public static function onDay(Carbon $date, string $time, ?string $locale = null): string
    {
        return $date->isToday() ? $time : __('orders.arrival_day', ['day' => Booking::dayLabel($date, $locale), 'time' => $time], $locale);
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
            ? new self(self::FAST, problem: __(app(DeliveryPricing::class)->rowFor($address) ? 'checkout.fast_not_here' : 'checkout.out_range'))
            : new self(self::FAST, (float) $band['fee'], minutes: DeliveryEstimate::fast($prepMinutes));
    }

    private static function normal(array $address, int $prepMinutes): self
    {
        $row = app(DeliveryPricing::class)->rowFor($address);

        if ($row === null) {
            return new self(self::NORMAL, problem: __('checkout.out_range'));
        }

        return new self(self::NORMAL, (float) $row['fee'], window: self::nextDay($row['days'] ?? [], $prepMinutes));
    }

    /**
     * The next delivery day of an area, from the moment the order is prepared. Today counts.
     *
     * @param  list<int>  $days  0 = Sunday; none = every day
     * @return array{Carbon, Carbon}
     */
    private static function nextDay(array $days, int $prepMinutes): array
    {
        $day = now()->addMinutes($prepMinutes);

        while ($days !== [] && ! in_array($day->dayOfWeek, $days, true)) {
            $day = $day->addDay()->startOfDay();
        }

        return [$day, $day->copy()->endOfDay()->startOfSecond()];
    }
}
