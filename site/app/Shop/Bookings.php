<?php

namespace App\Shop;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingBlock;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Shop\Push\StaffPush;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Advance bookings for the categories in config('shop.booking_categories') (Car Decoration, Opening Stands), with
 * the rules of docs/BRIEF.md 8.9: times cut from the working hours, a few bookings per time, a notice, a last day and
 * closed days. Every write checks the time again under one lock, so two customers never take the same one.
 */
final class Bookings
{
    public const FREE = 'free';

    public const FULL = 'full';

    public const BLOCKED = 'blocked';

    public const SOON = 'soon';

    public static function isBookable(?Product $product): bool
    {
        if (! $product || ! $product->available || ! $product->listed_on_menu || $product->draft) {
            return false;
        }

        $categories = config('shop.booking_categories');

        // A category hidden from the menu hides its products everywhere, so they cannot be booked either
        return Category::whereKey($categories)->where('visible', true)
            ->where(fn ($query) => $query->whereKey($product->category_id)->orWhereIn('id', $product->categories()->select('categories.id')))
            ->exists();
    }

    /** The text without spaces and with 0-9 for Arabic and Persian digits. */
    public static function digits(string $typed): string
    {
        return (string) preg_replace('/\s+/u', '', strtr($typed, array_combine(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            array_map(strval(...), [...range(0, 9), ...range(0, 9)]),
        )));
    }

    /**
     * Reads a date typed as day/month/year (also with - or . and Arabic digits).
     *
     * @throws BookingRefused
     */
    public static function parseDate(string $typed): Carbon
    {
        if (! preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', self::digits($typed), $m)) {
            throw new BookingRefused('format');
        }

        if (! checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            throw new BookingRefused('invalid');
        }

        return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
    }

    public static function lastDay(): Carbon
    {
        return today()->addDays((int) config('shop.booking.horizon_days') - 1);
    }

    /**
     * The day is one the shop takes bookings on.
     *
     * @throws BookingRefused
     */
    public static function checkDay(Carbon $date): void
    {
        $reason = match (true) {
            $date->lt(today()) => 'past',
            $date->gt(self::lastDay()) => 'far',
            self::hours($date) === null => 'closed',
            BookingBlock::whereDate('date', $date)->whereNull('time')->exists() => 'blocked_day',
            default => null,
        };

        if ($reason) {
            throw new BookingRefused($reason);
        }
    }

    /**
     * Every time of a day with its state. [$except] is the booking being moved, which does not stand in its own way.
     *
     * @return list<array{time: string, label: string, state: string}>
     */
    public static function times(Carbon $date, ?Booking $except = null, bool $forTeam = false): array
    {
        $hours = self::hours($date);

        if (! $hours) {
            return [];
        }

        $taken = Booking::active()->whereDate('date', $date)->when($except, fn ($query) => $query->whereKeyNot($except->getKey()))->pluck('time')->map(self::minutes(...));
        $blocks = BookingBlock::whereDate('date', $date)->pluck('time');
        $wholeDay = $blocks->contains(null);
        $blocked = $blocks->filter()->map(self::minutes(...));
        // The team may book a time today without the notice customers need
        $earliest = $forTeam ? now() : now()->addHours((int) config('shop.booking.notice_hours'));
        $step = max(15, (int) config('shop.booking.slot_minutes'));
        $times = [];
        // Bookings made before the length of a booking changed may start between today's times, so overlaps count
        $overlaps = fn (int $minute): callable => fn (int $other): bool => abs($other - $minute) < $step;

        for ($minute = self::minutes($hours['from']); $minute + $step <= self::minutes($hours['to']); $minute += $step) {
            $time = sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60);
            $times[] = [
                'time' => $time,
                'label' => Booking::timeLabel($time),
                'state' => match (true) {
                    $wholeDay || $blocked->contains($overlaps($minute)) => self::BLOCKED,
                    $date->copy()->setTimeFromTimeString($time)->lt($earliest) => self::SOON,
                    $taken->filter($overlaps($minute))->count() >= (int) config('shop.booking.capacity') => self::FULL,
                    default => self::FREE,
                },
            ];
        }

        return $times;
    }

    /**
     * @param  array{name: string, phone: string, notes: ?string, date_text: string}  $customer
     *
     * @throws BookingRefused
     */
    public static function create(Product $product, Carbon $date, string $time, array $customer): Booking
    {
        $booking = self::locked(function () use ($product, $date, $time, $customer): Booking {
            if (! self::isBookable($product)) {
                throw new BookingRefused('product');
            }

            self::checkDay($date);
            self::claim($date, $time);

            return Booking::create([
                ...$customer,
                'reference' => self::reference(),
                'product_id' => $product->id,
                'product_ar' => $product->name_ar,
                'product_en' => (string) $product->name_en,
                'date' => $date->toDateString(),
                'time' => $time,
                'status' => BookingStatus::Pending,
                'history' => [self::entry(BookingStatus::Pending)],
                'locale' => app()->getLocale(),
            ]);
        });

        StaffPush::newBooking($booking);

        return $booking;
    }

    /**
     * @throws BookingRefused
     */
    public static function setStatus(Booking $booking, BookingStatus $to, User $user): void
    {
        self::locked(function () use ($booking, $to, $user): void {
            $booking->refresh();

            if (! in_array($to, $booking->status->next(), true)) {
                throw new BookingRefused('stale');
            }

            // Opening a closed booking again needs its time to be free
            if ($to->isActive() && ! $booking->status->isActive()) {
                self::checkDay($booking->date);
                self::claim($booking->date, $booking->time, $booking, true);
            }

            $booking->update(['status' => $to, 'history' => [...$booking->history, self::entry($to, $user)]]);
        });
    }

    /**
     * Moves a booking to another free time. A suggestion holds the new time until the customer answers.
     *
     * @throws BookingRefused
     */
    public static function move(Booking $booking, Carbon $date, string $time, User $user, bool $suggest = false): void
    {
        self::locked(function () use ($booking, $date, $time, $user, $suggest): void {
            $booking->refresh();

            if (! $booking->status->isActive() || ($suggest && $booking->status === BookingStatus::Confirmed)) {
                throw new BookingRefused('stale');
            }

            if ($booking->date->isSameDay($date) && $booking->time === $time) {
                throw new BookingRefused('same');
            }

            self::checkDay($date);
            self::claim($date, $time, $booking, true);

            $status = $suggest ? BookingStatus::Suggested : $booking->status;
            $note = $booking->date->toDateString().' '.$booking->time.' → '.$date->toDateString().' '.$time;

            $booking->update([
                'requested_date' => $booking->requested_date ?? $booking->date,
                'requested_time' => $booking->requested_time ?? $booking->time,
                'date' => $date->toDateString(),
                'time' => $time,
                'status' => $status,
                'history' => [...$booking->history, self::entry($status, $user, $note)],
            ]);
        });
    }

    /** Closes a day, or one time of it, for new bookings. Closing it twice keeps one entry. */
    public static function close(string $date, ?string $time, ?string $reason, User $user): BookingBlock
    {
        $block = BookingBlock::whereDate('date', $date)->where('time', $time)->first() ?? new BookingBlock(['date' => $date, 'time' => $time]);
        $block->fill(['reason' => $reason, 'user_id' => $user->id])->save();

        return $block;
    }

    /**
     * @throws BookingRefused
     */
    private static function claim(Carbon $date, string $time, ?Booking $except = null, bool $forTeam = false): void
    {
        $state = collect(self::times($date, $except, $forTeam))->firstWhere('time', $time)['state'] ?? 'closed';

        if ($state !== self::FREE) {
            throw new BookingRefused(match ($state) {
                self::FULL => 'taken',
                self::BLOCKED => 'blocked',
                self::SOON => 'soon',
                default => 'closed',
            });
        }
    }

    /**
     * @return array{from: string, to: string}|null
     */
    private static function hours(Carbon $date): ?array
    {
        $day = config('shop.booking.days')[$date->dayOfWeek] ?? null;

        return $day && ($day['open'] ?? false) ? ['from' => $day['from'], 'to' => $day['to']] : null;
    }

    private static function minutes(string $time): int
    {
        [$hour, $minute] = explode(':', $time);

        return (int) $hour * 60 + (int) $minute;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    private static function locked(callable $work): mixed
    {
        try {
            return Cache::lock('bookings', 15)->block(8, fn () => DB::transaction($work));
        } catch (LockTimeoutException) {
            throw new BookingRefused('busy');
        }
    }

    /**
     * @return array{at: string, status: string, by: string|null, note: string|null}
     */
    private static function entry(BookingStatus $status, ?User $user = null, ?string $note = null): array
    {
        return ['at' => now()->toIso8601String(), 'status' => $status->value, 'by' => $user?->name, 'note' => $note];
    }

    private static function reference(): string
    {
        do {
            $reference = 'B'.random_int(100000, 999999);
        } while (Booking::where('reference', $reference)->exists());

        return $reference;
    }
}
