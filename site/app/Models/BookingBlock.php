<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A day, or one time of a day, closed for new bookings. Bookings already made are not touched.
 *
 * @property Carbon $date
 */
class BookingBlock extends Model
{
    use LogsChanges;

    protected $fillable = ['date', 'time', 'reason', 'user_id'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }

    public function changeLabel(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        return Booking::dayLabel($this->date).' · '.($this->time ? Booking::timeLabel($this->time) : __('booking.whole_day'));
    }
}
