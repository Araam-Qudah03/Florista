<?php

namespace App\Shop;

use App\Enums\LoyaltyEntryType;
use App\Models\Customer;
use App\Models\LoyaltyEntry;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Loyalty points. The owner sets every number in the web admin (config shop.loyalty); it stays off until then.
 * Points are earned on what the customer paid for the products when the order is completed, spent at checkout as a
 * discount on the products that the customer picks from the owner's list, and given back when the order is cancelled. Delivery fees neither earn nor get discounts.
 */
final class Loyalty
{
    /** Guards the rounding of prices such as 0.29 × 100 = 28.999… */
    private const EPSILON = 0.000001;

    public static function isOn(): bool
    {
        return config('shop.loyalty.enabled')
            && (float) config('shop.loyalty.points_per_jod') > 0
            && self::rewards() !== [];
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
     * The discounts the owner wrote, cheapest first.
     *
     * @return list<array{id: string, title: string|null, points: int, type: string, value: float}>
     */
    public static function rewards(): array
    {
        return array_values(collect(config('shop.loyalty.rewards'))->sortBy('points')->all());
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
     * Every discount on this basket, and what the customer still misses for it.
     *
     * @return array{balance: int, rewards: list<array{id: string, label: string, points: int, discount: float, missing: int, too_big: bool, ok: bool}>}
     */
    public static function offers(Customer $customer, float $subtotal): array
    {
        $balance = self::balance($customer);
        $most = $subtotal * (float) (config('shop.loyalty.max_percent') ?? 100) / 100;

        return ['balance' => $balance, 'rewards' => self::isOn() ? array_map(function (array $reward) use ($balance, $subtotal, $most): array {
            $percent = $reward['type'] === 'percent';
            $discount = $percent ? min($most, $subtotal * (float) $reward['value'] / 100) : (float) $reward['value'];
            $discount = floor($discount * 100 + self::EPSILON) / 100;
            $missing = max(0, (int) $reward['points'] - $balance);
            // A fixed discount bigger than allowed is not cut down: the customer would lose a part of their points
            $tooBig = $discount <= 0 || $discount > $most + self::EPSILON;

            return [
                'id' => $reward['id'], 'label' => self::label($reward), 'points' => (int) $reward['points'],
                'discount' => $discount, 'missing' => $missing, 'too_big' => $tooBig, 'ok' => $missing === 0 && ! $tooBig,
            ];
        }, self::rewards()) : []];
    }

    /**
     * The points and the discount of the reward the customer picked, or null when they cannot have it (any more).
     *
     * @return array{points: int, discount: float}|null
     */
    public static function offer(Customer $customer, float $subtotal, string $rewardId): ?array
    {
        $offer = collect(self::offers($customer, $subtotal)['rewards'])->firstWhere('id', $rewardId);

        return $offer && $offer['ok'] ? ['points' => $offer['points'], 'discount' => $offer['discount']] : null;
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
     * The customer uses a reward in the shop itself, without an order on the site: the owner takes its points here and
     * gives the discount at the cashier.
     */
    public static function redeemInShop(Customer $customer, string $rewardId, User $by): void
    {
        DB::transaction(function () use ($customer, $rewardId, $by): void {
            Customer::lockForUpdate()->findOrFail($customer->id);
            self::expire($customer);
            $reward = collect(self::rewards())->firstWhere('id', $rewardId);

            if (! self::isOn() || ! $reward || self::sum($customer) < (int) $reward['points']) {
                throw new InvalidArgumentException('Not enough points for this reward.');
            }

            $customer->loyaltyEntries()->create([
                'type' => LoyaltyEntryType::Redeemed, 'points' => -(int) $reward['points'],
                'reason' => __('loyalty.in_shop', ['reward' => self::label($reward)]), 'user_id' => $by->id,
            ]);
        });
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
