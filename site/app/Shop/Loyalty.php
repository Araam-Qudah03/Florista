<?php

namespace App\Shop;

use App\Enums\LoyaltyEntryType;
use App\Models\Customer;
use App\Models\LoyaltyEntry;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Loyalty points. The owner sets every number in the web admin (config shop.loyalty); it stays off until then.
 * Points are earned on what the customer paid for the products when the order is completed. At checkout the customer may
 * use them once per order: as a discount on the products (every point has a value, or a step from the owner's list), or
 * for a gift. They are taken when the order is saved and given back when it is cancelled. Delivery fees neither earn nor
 * get discounts, and points are never paid out in cash.
 *
 * Discounts are counted in whole fils (1 JOD = 1000), then cut to the two decimals the shop's prices have.
 */
final class Loyalty
{
    /** Guards the rounding of prices such as 0.29 × 100 = 28.999… */
    private const EPSILON = 0.000001;

    /** The choice of the customer who pays with points at their value; steps and gifts are chosen by their id. */
    public const POINTS = 'points';

    private const STEP_FILS = 10;

    public static function isOn(): bool
    {
        return config('shop.loyalty.enabled') && (float) config('shop.loyalty.points_per_jod') > 0;
    }

    /** Points buy discounts now. */
    public static function redeemOn(): bool
    {
        return self::isOn() && config('shop.loyalty.redeem') && (self::byValue() ? self::unitFils() > 0 : self::rewards() !== []);
    }

    public static function giftsOn(): bool
    {
        return self::isOn() && config('shop.loyalty.gifts_on') && self::gifts() !== [];
    }

    /** The owner chose "a value for every point", not the list of steps. */
    public static function byValue(): bool
    {
        return config('shop.loyalty.way') === 'value';
    }

    /**
     * The points a customer can count on now: none once the last change is older than the expiry the owner set.
     */
    public static function balance(Customer $customer): int
    {
        return self::hasExpired($customer) ? 0 : self::sum($customer);
    }

    public static function pointsFor(float $amount): int
    {
        return self::isOn() ? (int) floor(max(0, $amount) * (float) config('shop.loyalty.points_per_jod') + self::EPSILON) : 0;
    }

    /**
     * The steps the owner wrote, cheapest first. A percentage may have a largest discount in JOD ("max").
     *
     * @return list<array{id: string, title: string|null, points: int, type: string, value: float, max?: float|null}>
     */
    public static function rewards(): array
    {
        return array_values(collect(config('shop.loyalty.rewards'))->sortBy('points')->all());
    }

    /**
     * The gifts the owner wrote, cheapest first.
     *
     * @return list<array{id: string, title: string, points: int}>
     */
    public static function gifts(): array
    {
        return array_values(collect(config('shop.loyalty.gifts'))->sortBy('points')->all());
    }

    /**
     * The owner's own words for a discount, or "10% off" / "5.00 JOD off" when they wrote none.
     *
     * @param  array{title: string|null, type: string, value: float}  $reward
     */
    public static function label(array $reward): string
    {
        return filled($reward['title'] ?? null) ? $reward['title'] : __('loyalty.off', [
            'amount' => $reward['type'] === 'percent' ? rtrim(rtrim(number_format((float) $reward['value'], 2), '0'), '.').'%' : Money::format((float) $reward['value']),
        ]);
    }

    /**
     * Everything this customer's points can do for this basket, and what they still miss for it.
     *
     * @return array{balance: int, value: array{unit: int, min: int, max: int, missing: int, ok: bool}|null, rewards: list<array{id: string, label: string, points: int, discount: float, missing: int, too_big: bool, ok: bool}>, gifts: list<array{id: string, label: string, points: int, missing: int, ok: bool}>}
     */
    public static function offers(Customer $customer, float $subtotal): array
    {
        $balance = self::balance($customer);
        $most = self::mostFils($subtotal);
        $offers = ['balance' => $balance, 'value' => null, 'rewards' => [], 'gifts' => []];

        if (self::redeemOn() && self::byValue()) {
            $unit = self::unitPoints();
            $max = min(intdiv($balance, $unit), intdiv($most, self::unitFils())) * $unit;
            $min = self::smallest();
            $offers['value'] = ['unit' => $unit, 'min' => $min, 'max' => $max, 'missing' => max(0, $min - $balance), 'ok' => $max >= $min];
        } elseif (self::redeemOn()) {
            $offers['rewards'] = array_map(function (array $reward) use ($balance, $subtotal, $most): array {
                $percent = $reward['type'] === 'percent';
                $fils = $percent
                    ? min($most, (int) floor(self::fils($subtotal) * (float) $reward['value'] / 100 + self::EPSILON), isset($reward['max']) ? self::fils((float) $reward['max']) : PHP_INT_MAX)
                    : self::fils((float) $reward['value']);
                $fils -= $fils % self::STEP_FILS;
                $missing = max(0, (int) $reward['points'] - $balance);
                // A fixed discount bigger than allowed is not cut down: the customer would lose a part of their points
                $tooBig = $fils <= 0 || $fils > $most;

                return [
                    'id' => $reward['id'], 'label' => self::label($reward), 'points' => (int) $reward['points'],
                    'discount' => $fils / 1000, 'missing' => $missing, 'too_big' => $tooBig, 'ok' => $missing === 0 && ! $tooBig,
                ];
            }, self::rewards());
        }

        if (self::giftsOn()) {
            $offers['gifts'] = array_map(function (array $gift) use ($balance): array {
                $missing = max(0, (int) $gift['points'] - $balance);

                return ['id' => $gift['id'], 'label' => $gift['title'], 'points' => (int) $gift['points'], 'missing' => $missing, 'ok' => $missing === 0];
            }, self::gifts());
        }

        return $offers;
    }

    /**
     * What the customer's choice costs and gives, or null when they cannot have it (any more). The rule is what the
     * order keeps, so a later change by the owner never touches it.
     *
     * @param  string  $choice  self::POINTS, or the id of a step or a gift
     * @param  int|null  $points  how many points, for self::POINTS
     * @return array{points: int, discount: float, gift: string|null, rule: array<string, mixed>}|null
     */
    public static function offer(Customer $customer, float $subtotal, string $choice, ?int $points = null): ?array
    {
        $offers = self::offers($customer, $subtotal);

        if ($choice === self::POINTS) {
            $value = $offers['value'];
            if (! $value || ! $value['ok'] || $points === null || $points < $value['min'] || $points > $value['max'] || $points % $value['unit'] !== 0) {
                return null;
            }

            return ['points' => $points, 'discount' => self::worth($points), 'gift' => null, 'rule' => [
                'way' => 'value', 'points' => self::unitPoints(), 'jod' => self::unitFils() / 1000,
            ]];
        }

        if ($offer = collect($offers['rewards'])->firstWhere('id', $choice)) {
            $step = collect(self::rewards())->firstWhere('id', $choice);

            return $offer['ok'] ? ['points' => $offer['points'], 'discount' => $offer['discount'], 'gift' => null, 'rule' => [
                'way' => 'steps', 'points' => $offer['points'], 'type' => $step['type'], 'value' => $step['value'], 'max' => $step['max'] ?? null, 'label' => $offer['label'],
            ]] : null;
        }

        $offer = collect($offers['gifts'])->firstWhere('id', $choice);

        return $offer && $offer['ok'] ? ['points' => $offer['points'], 'discount' => 0.0, 'gift' => $offer['label'], 'rule' => [
            'way' => 'gift', 'points' => $offer['points'], 'label' => $offer['label'],
        ]] : null;
    }

    /** The discount this many points give, in JOD, by the value of a point. */
    public static function worth(int $points): float
    {
        return intdiv($points, self::unitPoints()) * self::unitFils() / 1000;
    }

    /**
     * What a balance gives now and what is next, in the customer's words.
     *
     * @return list<string>
     */
    public static function status(int $balance): array
    {
        $lines = [];

        if (self::redeemOn() && self::byValue()) {
            $lines[] = $balance >= self::smallest()
                ? __('loyalty.now', ['n' => $balance, 'reward' => __('loyalty.off', ['amount' => Money::format(self::worth($balance))])])
                : __('loyalty.next', ['n' => self::smallest() - $balance, 'reward' => __('loyalty.off', ['amount' => Money::format(self::worth(self::smallest()))])]);
        } elseif (self::redeemOn()) {
            $steps = collect(self::rewards());
            $now = $steps->last(fn (array $step): bool => $step['points'] <= $balance);
            $next = $steps->first(fn (array $step): bool => $step['points'] > $balance);
            if ($now) {
                $lines[] = __('loyalty.now', ['n' => $balance, 'reward' => self::label($now)]);
            }
            if ($next) {
                $lines[] = __('loyalty.next', ['n' => $next['points'] - $balance, 'reward' => self::label($next)]);
            }
        }

        foreach (self::giftsOn() ? self::gifts() : [] as $gift) {
            $lines[] = $gift['points'] <= $balance
                ? __('loyalty.gift_ready', ['gift' => $gift['title'], 'n' => $gift['points']])
                : __('loyalty.next', ['n' => $gift['points'] - $balance, 'reward' => $gift['title']]);
        }

        return $lines;
    }

    /**
     * The most that 100 JOD of purchases can give back, in JOD (so also in percent), for each way to use the points.
     * One discount per order: a percentage never gives back more than itself, and nothing more than the largest part of
     * an invoice. Gifts are left out: the site does not know what they cost the shop.
     *
     * @param  array<string, mixed>  $rules  the settings as they are in the form, saved or not
     * @return list<array{label: string|null, back: float}>
     */
    public static function costs(array $rules): array
    {
        $earned = 100 * (float) ($rules['points_per_jod'] ?? 0);
        $limit = min(100, (float) (($rules['max_percent'] ?? null) ?: 100));
        $costs = [];

        if (($rules['way'] ?? null) === 'value') {
            $steps = [['points' => $rules['value_points'] ?? 0, 'type' => 'amount', 'value' => $rules['value_jod'] ?? 0]];
        } else {
            $steps = collect($rules['rewards'] ?? [])->sortBy(fn (array $step): float => (float) ($step['points'] ?? 0))->all();
        }

        foreach ($steps as $step) {
            $value = (float) ($step['value'] ?? 0);
            if ($earned <= 0 || (float) ($step['points'] ?? 0) <= 0 || $value <= 0) {
                continue;
            }

            $times = $earned / (float) $step['points'];
            $percent = ($step['type'] ?? null) === 'percent';
            $back = match (true) {
                ! $percent => $times * $value,
                (float) ($step['max'] ?? 0) > 0 => min($value, $times * (float) $step['max']),
                default => $value,
            };
            $costs[] = [
                'label' => ($rules['way'] ?? null) === 'value' ? null : __('loyalty.rule', ['n' => (int) $step['points'], 'reward' => self::label(['title' => null, 'type' => $percent ? 'percent' : 'amount', 'value' => $value])]),
                'back' => round(min($limit, $back), 2),
            ];
        }

        return $costs;
    }

    /**
     * Takes the points an order was paid with. Call inside the order's transaction, with the customer's row locked.
     */
    public static function redeem(Order $order): void
    {
        if ($order->points_used > 0) {
            self::write($order->customer, LoyaltyEntryType::Redeemed, -$order->points_used, $order);
        }
    }

    public static function earn(Order $order): void
    {
        $points = self::pointsFor((float) $order->subtotal - (float) $order->discount);

        if ($points > 0) {
            self::expire($order->customer);
            self::write($order->customer, LoyaltyEntryType::Earned, $points, $order);
            $order->update(['points_earned' => $points]);
        }
    }

    public static function giveBack(Order $order): void
    {
        if ($order->points_used > 0) {
            self::write($order->customer, LoyaltyEntryType::Returned, $order->points_used, $order);
        }
    }

    /**
     * The owner adds or takes points by hand, with a reason. The balance never goes below zero.
     */
    public static function adjust(Customer $customer, int $points, string $reason, User $by): void
    {
        DB::transaction(function () use ($customer, $points, $reason, $by): void {
            Customer::lockForUpdate()->findOrFail($customer->id);
            self::expire($customer);

            if ($points === 0 || self::sum($customer) + $points < 0) {
                throw new InvalidArgumentException('The balance cannot go below zero.');
            }

            $customer->loyaltyEntries()->create(['type' => LoyaltyEntryType::Adjusted, 'points' => $points, 'reason' => $reason, 'user_id' => $by->id]);
        });
    }

    /**
     * The customer uses points in the shop itself, without an order on the site: the owner takes them here and gives the
     * discount or the gift at the cashier.
     *
     * @param  string  $choice  self::POINTS, or the id of a step or a gift
     */
    public static function redeemInShop(Customer $customer, string $choice, User $by, ?int $points = null): void
    {
        DB::transaction(function () use ($customer, $choice, $by, $points): void {
            Customer::lockForUpdate()->findOrFail($customer->id);
            self::expire($customer);

            if ($choice === self::POINTS) {
                $label = self::redeemOn() && self::byValue() && $points >= self::smallest() && $points % self::unitPoints() === 0
                    ? __('loyalty.off', ['amount' => Money::format(self::worth($points))]) : null;
            } else {
                $option = collect(self::shopOptions())->firstWhere('id', $choice);
                [$label, $points] = [$option['label'] ?? null, $option['points'] ?? null];
            }

            if ($label === null || $points < 1 || self::sum($customer) < $points) {
                throw new InvalidArgumentException('Not enough points for this reward.');
            }

            $customer->loyaltyEntries()->create([
                'type' => LoyaltyEntryType::Redeemed, 'points' => -$points,
                'reason' => Str::limit(__('loyalty.in_shop', ['reward' => $label]), 197), 'user_id' => $by->id,
            ]);
        });
    }

    /**
     * The steps and gifts that can be used now.
     *
     * @return list<array{id: string, label: string, points: int}>
     */
    public static function shopOptions(): array
    {
        $steps = self::redeemOn() && ! self::byValue() ? self::rewards() : [];

        return [
            ...array_map(fn (array $step): array => ['id' => $step['id'], 'label' => self::label($step), 'points' => (int) $step['points']], $steps),
            ...array_map(fn (array $gift): array => ['id' => $gift['id'], 'label' => $gift['title'], 'points' => (int) $gift['points']], self::giftsOn() ? self::gifts() : []),
        ];
    }

    /**
     * Sets the balance to zero. The history stays, with who did it and why.
     */
    public static function reset(Customer $customer, string $reason, User $by): bool
    {
        return DB::transaction(function () use ($customer, $reason, $by): bool {
            Customer::lockForUpdate()->findOrFail($customer->id);
            self::expire($customer);

            if (($left = self::sum($customer)) === 0) {
                return false;
            }

            $customer->loyaltyEntries()->create(['type' => LoyaltyEntryType::Reset, 'points' => -$left, 'reason' => $reason, 'user_id' => $by->id]);

            return true;
        });
    }

    /**
     * Sets every customer's balance to zero.
     *
     * @return int how many customers had points
     */
    public static function resetAll(string $reason, User $by): int
    {
        $count = 0;
        Customer::whereHas('loyaltyEntries')->eachById(function (Customer $customer) use ($reason, $by, &$count): void {
            $count += (int) self::reset($customer, $reason, $by);
        });

        return $count;
    }

    /**
     * Records points that ran out, so that new points do not bring the old ones back.
     */
    public static function expire(Customer $customer): void
    {
        if (self::hasExpired($customer) && ($left = self::sum($customer)) > 0) {
            $customer->loyaltyEntries()->create(['type' => LoyaltyEntryType::Expired, 'points' => -$left]);
        }
    }

    /** The largest part of an invoice's products that points may pay. */
    private static function mostFils(float $subtotal): int
    {
        return (int) floor(self::fils($subtotal) * (float) (config('shop.loyalty.max_percent') ?? 100) / 100 + self::EPSILON);
    }

    private static function fils(float $jod): int
    {
        return (int) round($jod * 1000);
    }

    /** "Every N points": they are used N at a time, so nobody pays points for nothing. */
    private static function unitPoints(): int
    {
        return max(1, (int) config('shop.loyalty.value_points'));
    }

    private static function unitFils(): int
    {
        return self::fils((float) config('shop.loyalty.value_jod'));
    }

    /** The fewest points that can be used at their value, as a whole number of units. */
    private static function smallest(): int
    {
        return (int) ceil(max(1, (int) config('shop.loyalty.min_points')) / self::unitPoints()) * self::unitPoints();
    }

    private static function write(Customer $customer, LoyaltyEntryType $type, int $points, Order $order): void
    {
        LoyaltyEntry::firstOrCreate(['order_id' => $order->id, 'type' => $type], ['customer_id' => $customer->id, 'points' => $points]);
    }

    private static function hasExpired(Customer $customer): bool
    {
        $months = (int) config('shop.loyalty.expiry_months');
        $last = $months > 0 ? $customer->loyaltyEntries()->latest('id')->first() : null;

        return $last !== null && $last->created_at->lt(now()->subMonths($months));
    }

    private static function sum(Customer $customer): int
    {
        return max(0, (int) $customer->loyaltyEntries()->sum('points'));
    }
}
