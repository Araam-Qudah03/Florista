<?php

namespace App\Shop;

use App\Enums\Permission;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The numbers on the app's sections: what arrived since the account last opened each one. What the team already
 * answered is not counted. Orders are not here: their number and alarm stay until an order is accepted.
 */
final class Unseen
{
    public const SECTIONS = ['bookings', 'reviews', 'messages'];

    /**
     * @return array<string, int> Zero for a section the account may not open
     */
    public static function counts(User $user): array
    {
        $counts = [];

        foreach (self::SECTIONS as $section) {
            $counts[$section] = $user->allows(self::permission($section))
                ? self::waiting($section)->where('id', '>', $user->seen[$section] ?? 0)->count()
                : 0;
        }

        return $counts;
    }

    public static function mark(User $user, string $section): void
    {
        $newest = (int) self::waiting($section)->max('id');

        if ($newest > ($user->seen[$section] ?? 0)) {
            // Opening a screen is not a change worth an entry in the change log
            $user->forceFill(['seen' => [...$user->seen ?? [], $section => $newest]])->saveQuietly();
        }
    }

    public static function permission(string $section): Permission
    {
        return match ($section) {
            'bookings' => Permission::OrdersView,
            'reviews' => Permission::ReviewsManage,
            'messages' => Permission::MessagesManage,
        };
    }

    /**
     * @return Builder<covariant Booking|Review|ContactMessage>
     */
    private static function waiting(string $section): Builder
    {
        return match ($section) {
            'bookings' => Booking::query()->waiting(),
            'reviews' => Review::query()->where('approved', false)->whereNull('hidden_at'),
            'messages' => ContactMessage::query()->whereNull('read_at'),
        };
    }
}
