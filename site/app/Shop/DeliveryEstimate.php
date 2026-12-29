<?php

namespace App\Shop;

/**
 * How long a home delivery takes, from the moment the shop accepts it. An address in the shop's area
 * (delivery.express.max_km) gets fast delivery, with the time the owner wrote. Farther ones get a fixed part (the
 * shop's work and the wait for a driver) and the drive by distance. Preparation minutes come on top of both. The
 * numbers are in config shop.delivery and the web admin.
 */
final class DeliveryEstimate
{
    /** Minutes between the earliest and the latest arrival once the driver has left. */
    private const DRIVE_SPAN = 10;

    public static function isExpress(float $km): bool
    {
        return config('shop.delivery.express.enabled') && $km >= 0 && $km <= (float) config('shop.delivery.express.max_km');
    }

    /**
     * @return array{int, int} the earliest and the latest arrival, in minutes
     */
    public static function minutes(float $km, int $prepMinutes = 0): array
    {
        if (self::isExpress($km)) {
            $express = config('shop.delivery.express');

            return [$prepMinutes + (int) $express['minutes_from'], $prepMinutes + (int) $express['minutes_to']];
        }

        $from = self::roundToFive($prepMinutes + (int) config('shop.delivery.base_minutes') + self::drive($km));

        return [$from, $from + ($from < 60 ? 15 : 30)];
    }

    /**
     * The same for an order that has just left the shop.
     *
     * @return array{int, int}
     */
    public static function driveMinutes(float $km): array
    {
        $from = self::roundToFive(self::drive($km));

        return [$from, $from + self::DRIVE_SPAN];
    }

    /**
     * "30–45 minutes", or "from 1 h 20 min to 1 h 50 min" for a far address.
     */
    public static function label(int $from, int $to, ?string $locale = null): string
    {
        if ($from === $to) {
            return self::duration($to, $locale);
        }
        if ($to <= 60) {
            return __('checkout.range_min', ['a' => $from, 'b' => $to], $locale);
        }

        return __('checkout.range_long', ['a' => self::duration($from, $locale), 'b' => self::duration($to, $locale)], $locale);
    }

    private static function duration(int $minutes, ?string $locale): string
    {
        $parts = [
            $minutes >= 60 ? intdiv($minutes, 60).' '.__('checkout.unit_hour', [], $locale) : null,
            $minutes % 60 ? ($minutes % 60).' '.__('checkout.unit_min', [], $locale) : null,
        ];

        return implode(' ', array_filter($parts));
    }

    private static function drive(float $km): float
    {
        return max(0, $km) * (float) config('shop.delivery.minutes_per_km');
    }

    private static function roundToFive(float $minutes): int
    {
        return max(5, (int) round($minutes / 5) * 5);
    }
}
