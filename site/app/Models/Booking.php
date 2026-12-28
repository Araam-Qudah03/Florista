<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\LogsChanges;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One advance booking. Created and moved only through App\Shop\Bookings, which guards the times.
 *
 * @property BookingStatus $status
 * @property Carbon $date
 * @property list<array{at: string, status: string, by: string|null, note: string|null}> $history
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory, LogsChanges;

    protected $fillable = [
        'reference', 'product_id', 'product_ar', 'product_en', 'date', 'time', 'date_text', 'requested_date', 'requested_time',
        'name', 'phone', 'notes', 'status', 'history', 'locale',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'requested_date' => 'date:Y-m-d',
            'status' => BookingStatus::class,
            'history' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function changeLabel(): string
    {
        return $this->reference.' · '.$this->product_ar;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::active());
    }

    /** Still to be answered by the shop. */
    public function scopeWaiting(Builder $query): void
    {
        $query->where('status', BookingStatus::Pending);
    }

    public function productName(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'en' && $this->product_en !== '' ? $this->product_en : $this->product_ar;
    }

    public function whenLabel(?string $locale = null): string
    {
        return self::dayLabel($this->date, $locale).' · '.self::timeLabel($this->time, $locale);
    }

    /** The first time the customer asked for, when the shop moved the booking. */
    public function requestedLabel(): ?string
    {
        if (! $this->requested_date || ($this->requested_date->isSameDay($this->date) && $this->requested_time === $this->time)) {
            return null;
        }

        return self::dayLabel($this->requested_date).' · '.self::timeLabel((string) $this->requested_time);
    }

    public static function dayLabel(Carbon $date, ?string $locale = null): string
    {
        return $date->copy()->locale($locale ?? app()->getLocale())->translatedFormat('l j F Y');
    }

    public static function timeLabel(string $time, ?string $locale = null): string
    {
        $at = Carbon::createFromFormat('H:i', $time);
        $arabic = ($locale ?? app()->getLocale()) === 'ar';

        return $at->format('g:i').' '.($arabic ? ($at->hour < 12 ? 'ص' : 'م') : $at->format('A'));
    }

    public function whatsappUrl(?string $text = null): string
    {
        return 'https://wa.me/'.preg_replace('/^0/', '962', $this->phone).($text ? '?text='.rawurlencode($text) : '');
    }

    /** The message that offers the customer the suggested time, in the customer's language. */
    public function suggestionText(): string
    {
        return __('booking.suggest_text', [
            'name' => $this->name,
            'product' => $this->productName($this->locale),
            'ref' => $this->reference,
            'when' => $this->whenLabel($this->locale),
        ], $this->locale);
    }
}
