<?php

namespace App\Shop;

use App\Models\ShopStatusChange;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The shop status, set from the live orders screen, the app and the web admin:
 * - open: takes orders as usual;
 * - busy: takes orders, and adds extra preparation minutes to every order. It can end by itself: the end time is saved
 *   and the status reads as open once it has passed (computed on read, no cron job). No end time means until a person
 *   turns it off;
 * - paused: takes no orders on the site (the old "receiving orders" switch when off).
 */
final class ShopStatus
{
    public const OPEN = 'open';

    public const BUSY = 'busy';

    public const PAUSED = 'paused';

    public const STATUSES = [self::OPEN, self::BUSY, self::PAUSED];

    public const EXTRA_MINUTES = [10, 20, 30, 45];

    /** Busy lasts this many minutes; null means until someone turns it off. */
    public const DURATION_MINUTES = [30, 60, 120];

    /**
     * The status as it is now, with a busy period that has ended read as open.
     *
     * @return array{status: string, extra_minutes: ?int, ends_at: ?CarbonImmutable, changed_at: ?string, changed_by: ?string}
     */
    public static function state(): array
    {
        $saved = ShopSettings::get(ShopSettings::SHOP_STATUS, []);
        $status = is_string($saved['status'] ?? null) ? $saved['status'] : self::OPEN;
        $endsAt = isset($saved['ends_at']) ? CarbonImmutable::parse($saved['ends_at']) : null;

        if ($status === self::BUSY && $endsAt !== null && $endsAt->lte(now())) {
            $status = self::OPEN;
        }

        $busy = $status === self::BUSY;

        return [
            'status' => $status,
            'extra_minutes' => $busy ? (int) ($saved['extra_minutes'] ?? 0) : null,
            'ends_at' => $busy ? $endsAt : null,
            'changed_at' => $saved['changed_at'] ?? null,
            'changed_by' => $saved['changed_by'] ?? null,
        ];
    }

    /**
     * Sets the status and records who did it. Busy needs extra minutes; a duration is optional (null = until turned off).
     */
    public static function change(string $status, ?int $extraMinutes, ?int $durationMinutes, ?User $by, string $source): void
    {
        if (! in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException("Unknown shop status [{$status}].");
        }

        $busy = $status === self::BUSY;

        if ($busy && ! in_array($extraMinutes, self::EXTRA_MINUTES, true)) {
            throw new InvalidArgumentException('Busy needs one of the extra delays.');
        }
        if ($busy && $durationMinutes !== null && ! in_array($durationMinutes, self::DURATION_MINUTES, true)) {
            throw new InvalidArgumentException('Busy lasts 30, 60 or 120 minutes, or until it is turned off.');
        }

        $now = now();
        $endsAt = $busy && $durationMinutes !== null ? $now->copy()->addMinutes($durationMinutes) : null;

        DB::transaction(function () use ($status, $busy, $extraMinutes, $endsAt, $now, $by, $source): void {
            ShopSettings::set(ShopSettings::SHOP_STATUS, [
                'status' => $status,
                'extra_minutes' => $busy ? $extraMinutes : null,
                'ends_at' => $endsAt?->toIso8601String(),
                'changed_at' => $now->toIso8601String(),
                'changed_by' => $by?->name,
            ]);

            ShopStatusChange::create([
                'status' => $status,
                'extra_minutes' => $busy ? $extraMinutes : null,
                'ends_at' => $endsAt,
                'user_id' => $by?->id,
                'source' => $source,
            ]);
        });
    }

    /**
     * Whether the site takes orders: everything but paused.
     */
    public static function acceptsOrders(): bool
    {
        return self::state()['status'] !== self::PAUSED;
    }

    /**
     * The extra preparation minutes added to every order right now (0 unless busy).
     */
    public static function extraMinutes(): int
    {
        return self::state()['extra_minutes'] ?? 0;
    }

    /**
     * What the API, the app and the admin screens show.
     *
     * @return array{status: string, receiving: bool, extra_minutes: ?int, ends_at: ?string, ends_in_seconds: ?int, changed_at: ?string, changed_by: ?string, server_time: string}
     */
    public static function payload(): array
    {
        $state = self::state();
        $endsAt = $state['ends_at'];

        return [
            'status' => $state['status'],
            'receiving' => $state['status'] !== self::PAUSED,
            'extra_minutes' => $state['extra_minutes'],
            'ends_at' => $endsAt?->toIso8601String(),
            'ends_in_seconds' => $endsAt ? max(0, $endsAt->getTimestamp() - now()->getTimestamp()) : null,
            'changed_at' => $state['changed_at'],
            'changed_by' => $state['changed_by'],
            'server_time' => now()->toIso8601String(),
        ];
    }
}
