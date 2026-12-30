<?php

namespace App\Shop;

use App\Models\Booking;

/**
 * The prices of normal home delivery, from area to area (shop.delivery.zones): an address pays the price of the area its
 * pin is in, whatever its distance, and an address in no area is not delivered to (docs/BRIEF.md 8.50). Fast delivery is
 * the one priced from kilometre to kilometre (DeliveryQuote).
 */
class DeliveryPricing
{
    /**
     * The row of a distance in a list of prices from kilometre to kilometre.
     *
     * @param  array<array-key, array<string, mixed>>  $bands
     * @return array<string, mixed>|null
     */
    public static function bandFor(array $bands, float $km): ?array
    {
        return $km < 0 ? null : collect($bands)
            ->first(fn (array $band): bool => ($km > (float) $band['from'] || (float) $band['from'] === 0.0) && $km <= (float) $band['to']);
    }

    /**
     * The fee for an address: its area's, or null outside every area.
     *
     * @param  array{km?: float|int|string, lat?: float, lng?: float}  $address
     */
    public function feeForAddress(array $address): ?float
    {
        $row = $this->rowFor($address);

        return $row ? (float) $row['fee'] : null;
    }

    /**
     * The area an address belongs to, with its delivery days and hours.
     *
     * @param  array{km?: float|int|string, lat?: float, lng?: float}  $address
     * @return array<string, mixed>|null
     */
    public function rowFor(array $address): ?array
    {
        return isset($address['lat'], $address['lng'])
            ? $this->zoneAt((float) $address['lat'], (float) $address['lng'])
            : $this->zoneAtDistance((float) ($address['km'] ?? 0));
    }

    /**
     * The area around a point. Where two overlap, the smaller one is the more exact.
     *
     * @return array{name: string, lat: float, lng: float, radius_km: float, fee: float}|null
     */
    public function zoneAt(float $lat, float $lng): ?array
    {
        return collect(config('shop.delivery.zones'))
            ->filter(fn (array $zone): bool => self::straightKm($lat, $lng, (float) $zone['lat'], (float) $zone['lng']) <= (float) $zone['radius_km'])
            ->sortBy('radius_km')
            ->map(fn (array $zone): array => [...$zone, 'fee' => (float) $zone['fee']])
            ->first();
    }

    /**
     * The area at a distance from the shop: only for the demo slider, which has no pin (Checkout never saves an address
     * without a pin while the Google map is on).
     *
     * @return array<string, mixed>|null
     */
    private function zoneAtDistance(float $km): ?array
    {
        $shop = config('shop.delivery.origin');
        $off = fn (array $zone): float => abs($km - self::straightKm((float) $shop['lat'], (float) $shop['lng'], (float) $zone['lat'], (float) $zone['lng']));

        return $km < 0 ? null : collect(config('shop.delivery.zones'))
            ->filter(fn (array $zone): bool => $off($zone) <= (float) $zone['radius_km'])
            ->sortBy($off)
            ->first();
    }

    public static function straightKm(float $lat, float $lng, float $toLat, float $toLng): float
    {
        $a = sin(deg2rad($toLat - $lat) / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad($toLat)) * sin(deg2rad($toLng - $lng) / 2) ** 2;

        return 2 * 6371 * asin(min(1, sqrt($a)));
    }

    /**
     * The prices as customers read them: each area by its name, with its delivery days and hours when it has them.
     *
     * @return list<array{label: string, fee: float, when: ?string}>
     */
    public function priceList(): array
    {
        return array_map(fn (array $row): array => [
            'label' => (string) self::rowName($row),
            'fee' => (float) $row['fee'],
            'when' => self::whenLabel($row),
        ], array_values(config('shop.delivery.zones')));
    }

    /**
     * The prices of fast delivery, from kilometre to kilometre.
     *
     * @return list<array{label: string, fee: float}>
     */
    public function fastPriceList(): array
    {
        return array_map(fn (array $band): array => ['label' => self::bandLabel($band), 'fee' => (float) $band['fee']], array_values(config('shop.delivery.express.bands')));
    }

    public static function rowName(array $row): ?string
    {
        return (app()->getLocale() === 'en' ? ($row['name_en'] ?? null) : null) ?: ($row['name'] ?? null);
    }

    public static function kmLabel(mixed $km): string
    {
        return rtrim(rtrim(number_format((float) $km, 1, '.', ''), '0'), '.');
    }

    /** "Sunday, Tuesday — 4:00 pm to 8:00 pm", or null for an area without hours of its own. */
    private static function whenLabel(array $row): ?string
    {
        if (blank($row['time_from'] ?? null) || blank($row['time_to'] ?? null)) {
            return null;
        }

        $days = $row['days'] ?? [];

        return __('checkout.list_when', [
            'days' => $days === [] || count($days) === 7
                ? __('checkout.every_day')
                : collect($days)->sort()->map(fn (int $day): string => __('booking.weekdays')[$day])->implode(__('checkout.comma')),
            'from' => Booking::timeLabel($row['time_from']),
            'to' => Booking::timeLabel($row['time_to']),
        ]);
    }

    private static function bandLabel(array $band): string
    {
        return (float) $band['from'] === 0.0
            ? __('checkout.list_up_to', ['km' => self::kmLabel($band['to'])])
            : __('checkout.list_between', ['a' => self::kmLabel($band['from']), 'b' => self::kmLabel($band['to'])]);
    }

    /** The lowest fee of the kinds of delivery a customer can pick now. */
    public function lowestFee(): float
    {
        return (float) min([
            ...array_column(config('shop.delivery.zones'), 'fee'),
            ...(config('shop.delivery.express.enabled') ? array_column(config('shop.delivery.express.bands'), 'fee') : []),
        ]);
    }
}
