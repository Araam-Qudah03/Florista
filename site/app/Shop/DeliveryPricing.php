<?php

namespace App\Shop;

/**
 * The home-delivery fee. An area with its own price (shop.delivery.zones) comes first, by the pin on the map; every
 * other address pays by driving distance (source/admin-audit.md): the band's price is a flat fee for the whole band.
 * A distance on a boundary belongs to the lower band (6 km pays the 0–6 band). Past the last band delivery is blocked.
 */
class DeliveryPricing
{
    /**
     * @return list<array{from: float, to: float, fee: float}>
     */
    public function bands(): array
    {
        return array_map(fn (array $band): array => [
            'from' => (float) $band['from'],
            'to' => (float) $band['to'],
            'fee' => (float) $band['fee'],
        ], config('shop.delivery.bands'));
    }

    /**
     * The fee for a distance in km, or null when the address is outside the delivery area.
     */
    public function feeFor(float $km): ?float
    {
        if ($km < 0) {
            return null;
        }

        foreach ($this->bands() as $band) {
            if (($km > $band['from'] || ($band['from'] == 0.0 && $km >= 0)) && $km <= $band['to']) {
                return $band['fee'];
            }
        }

        return null;
    }

    /**
     * The fee for an address: its area's when the pin is inside one, otherwise by distance.
     *
     * @param  array{km?: float|int|string, lat?: float, lng?: float}  $address
     */
    public function feeForAddress(array $address): ?float
    {
        $zone = isset($address['lat'], $address['lng']) ? $this->zoneAt((float) $address['lat'], (float) $address['lng']) : null;

        return $zone ? $zone['fee'] : $this->feeFor((float) ($address['km'] ?? 0));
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

    public static function straightKm(float $lat, float $lng, float $toLat, float $toLng): float
    {
        $a = sin(deg2rad($toLat - $lat) / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad($toLat)) * sin(deg2rad($toLng - $lng) / 2) ** 2;

        return 2 * 6371 * asin(min(1, sqrt($a)));
    }

    public function isDeliverable(float $km): bool
    {
        return $this->feeFor($km) !== null;
    }

    public function maxDistance(): float
    {
        return max(array_column($this->bands(), 'to'));
    }

    /**
     * The prices as customers read them: each band by its name (or its distance), then the areas with their own price.
     *
     * @return list<array{label: string, fee: float}>
     */
    public function priceList(): array
    {
        $km = fn (mixed $value): string => rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
        $name = fn (array $row): ?string => (app()->getLocale() === 'en' ? ($row['name_en'] ?? null) : null) ?: ($row['name'] ?? null);

        return [
            ...array_map(fn (array $band): array => [
                'label' => $name($band) ?: ((float) $band['from'] === 0.0
                    ? __('checkout.list_up_to', ['km' => $km($band['to'])])
                    : __('checkout.list_between', ['a' => $km($band['from']), 'b' => $km($band['to'])])),
                'fee' => (float) $band['fee'],
            ], array_values(config('shop.delivery.bands'))),
            ...array_map(fn (array $zone): array => ['label' => (string) $name($zone), 'fee' => (float) $zone['fee']], array_values(config('shop.delivery.zones'))),
        ];
    }

    public function lowestFee(): float
    {
        return (float) min([...array_column($this->bands(), 'fee'), ...array_column(config('shop.delivery.zones'), 'fee')]);
    }
}
