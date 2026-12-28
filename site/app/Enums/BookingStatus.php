<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * An advance booking: the customer asks (pending), the shop confirms it, or suggests another time and waits for the
 * customer's answer. Pending, suggested and confirmed bookings hold their time.
 */
enum BookingStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Suggested = 'suggested';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    /**
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Pending, self::Suggested, self::Confirmed];
    }

    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }

    /**
     * Where the team may move it. "Suggested" comes only with a new time (Bookings::move).
     *
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::Pending, self::Suggested => [self::Confirmed, self::Rejected],
            self::Confirmed => [self::Completed, self::Cancelled],
            self::Completed, self::Rejected, self::Cancelled => [self::Pending],
        };
    }

    /** The statuses that turn a customer away need the permission to cancel. */
    public function permission(): Permission
    {
        return in_array($this, [self::Rejected, self::Cancelled], true) ? Permission::OrdersCancel : Permission::OrdersStatus;
    }

    public function label(?string $locale = null): string
    {
        return __('booking.status.'.$this->value, [], $locale);
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Suggested => 'info',
            self::Confirmed => 'success',
            self::Rejected, self::Cancelled => 'danger',
            self::Completed => 'gray',
        };
    }
}
