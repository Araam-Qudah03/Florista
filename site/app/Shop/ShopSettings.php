<?php

namespace App\Shop;

use App\Models\ChangeLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Shop settings the team changes: the shop status (open, busy, paused; see App\Shop\ShopStatus) and the
 * settings pages of the web admin. config/shop.php holds the shop's values as set on Baianati Platform
 * (source/admin-audit.md); a value saved here is laid over its config key when the app boots, so the storefront
 * keeps reading config('shop.…'). The CliQ holder's name is saved here (database), never in project files.
 */
final class ShopSettings
{
    public const SHOP_STATUS = 'shop_status';

    private const CACHE_KEY = 'shop_settings';

    /**
     * Config keys (under "shop.") that the web admin may change.
     */
    public const EDITABLE = [
        'name.ar',
        'name.en',
        'tagline.ar',
        'tagline.en',
        'home.featured',
        'home.occasions',
        'home.reviews_max',
        'booking_categories',
        SiteTexts::SETTING,
        'payments.cash.enabled',
        'payments.visa_on_delivery.enabled',
        'payments.cliq.enabled',
        'payments.cliq.alias',
        'payments.cliq.account_name',
        'delivery.enabled',
        'delivery.bands',
        'delivery.zones',
        'delivery.prep_minutes',
        'delivery.express.enabled',
        'delivery.express.area',
        'delivery.express.bands',
        'delivery.express.max_km',
        'delivery.express.minutes_from',
        'delivery.express.minutes_to',
        'delivery.base_minutes',
        'delivery.minutes_per_km',
        'delivery.origin.lat',
        'delivery.origin.lng',
        'delivery.origin.address',
        'pickup.enabled',
        'sales_units.call_waiter',
        'sales_units.order_popup.title.ar',
        'sales_units.order_popup.title.en',
        'sales_units.order_popup.text.ar',
        'sales_units.order_popup.text.en',
        'booking.days',
        'booking.slot_minutes',
        'booking.capacity',
        'booking.horizon_days',
        'booking.notice_hours',
        'loyalty.enabled',
        'loyalty.points_per_jod',
        'loyalty.redeem',
        'loyalty.way',
        'loyalty.value_points',
        'loyalty.value_jod',
        'loyalty.min_points',
        'loyalty.rewards',
        'loyalty.gifts_on',
        'loyalty.gifts',
        'loyalty.max_percent',
        'loyalty.expiry_months',
        'policies.wrong_order.ar',
        'policies.wrong_order.en',
        'contact.phones',
        'contact.whatsapp',
        'contact.email',
        'contact.instagram',
        'contact.facebook',
        'contact.address.ar',
        'contact.address.en',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $saved = self::saved()) ? $saved[$key] : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::setMany([$key => $value]);
    }

    /**
     * Save several settings at once. Editable config keys also change config('shop.…') for the rest of the request.
     *
     * @param  array<string, mixed>  $values
     */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if ($key !== self::SHOP_STATUS && ! in_array($key, self::EDITABLE, true)) {
                throw new InvalidArgumentException("Unknown shop setting [{$key}].");
            }
        }

        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                DB::table('shop_settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'updated_at' => now(), 'created_at' => now()],
                );
            }
        });

        Cache::forget(self::CACHE_KEY);

        foreach ($values as $key => $value) {
            if (in_array($key, self::EDITABLE, true)) {
                config()->set('shop.'.$key, $value);
            }
        }
    }

    /**
     * Writes a change of settings to the change log: who, what and when. Payment details are never copied there.
     *
     * @param  array<string, array{mixed, mixed}>  $changes  field => [before, after]
     */
    public static function log(string $label, array $changes): void
    {
        $user = auth()->user();

        if ($changes === [] || ! $user instanceof User) {
            return;
        }

        ChangeLog::create([
            'user_id' => $user->id,
            'user_name' => Str::limit($user->name, 77),
            'action' => 'updated',
            'subject_type' => 'setting',
            'subject_id' => 0,
            'subject_label' => Str::limit($label, 250),
            'changes' => collect($changes)->map(fn (array $change, string $field): array => str_starts_with($field, 'payments.') ? [null, 'changed'] : $change)->all(),
            'source' => 'admin',
        ]);
    }

    /**
     * Lay the saved admin values over config('shop'). Called once at boot.
     */
    public static function apply(): void
    {
        try {
            $saved = self::saved();
        } catch (QueryException) {
            // Before the first migration there is nothing to apply.
            return;
        }

        foreach (Arr::only($saved, self::EDITABLE) as $key => $value) {
            config()->set('shop.'.$key, $value);
        }
    }

    /**
     * The current values of the editable settings, saved or from config/shop.php.
     *
     * @return array<string, mixed>
     */
    public static function current(): array
    {
        return collect(self::EDITABLE)->mapWithKeys(fn (string $key): array => [$key => config('shop.'.$key)])->all();
    }

    /**
     * @return array<string, mixed>
     */
    private static function saved(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => DB::table('shop_settings')->pluck('value', 'key')
            ->map(fn (string $value): mixed => json_decode($value, true))
            ->all());
    }
}
