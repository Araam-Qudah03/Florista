<?php

namespace App\Models;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Shop\DeliveryEstimate;
use App\Shop\DeliveryQuote;
use App\Shop\Loyalty;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'number', 'reference', 'customer_id', 'customer_name', 'customer_phone', 'channel', 'delivery_method',
        'sales_unit_id', 'sales_unit_name', 'table_code', 'address', 'distance_km', 'express',
        'delivery_from_minutes', 'delivery_to_minutes', 'delivery_due_from', 'delivery_due_to', 'arrival_set', 'car_type', 'car_color',
        'subtotal', 'delivery_fee', 'discount', 'points_used', 'points_rule', 'points_left', 'points_earned', 'total', 'payment_method', 'payment_status', 'receipt_path',
        'payment_reference', 'payment_note', 'payment_reviewed_at', 'payment_reviewed_by', 'notes', 'prep_minutes', 'status', 'locale',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'channel' => OrderChannel::class,
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'payment_reviewed_at' => 'datetime',
            'address' => 'array',
            'distance_km' => 'decimal:2',
            'express' => 'boolean',
            'delivery_from_minutes' => 'integer',
            'delivery_to_minutes' => 'integer',
            'delivery_due_from' => 'datetime',
            'delivery_due_to' => 'datetime',
            'arrival_set' => 'boolean',
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'discount' => 'decimal:2',
            'points_used' => 'integer',
            'points_rule' => 'array',
            'points_left' => 'integer',
            'points_earned' => 'integer',
            'total' => 'decimal:2',
            'prep_minutes' => 'integer',
        ];
    }

    /** "خصم نقاط الولاء (20 نقطة)", or null when no points were used. */
    public function pointsLabel(?string $locale = null): ?string
    {
        return $this->points_used > 0
            ? __(($this->points_rule['way'] ?? null) === 'gift' ? 'loyalty.line_gift' : 'loyalty.line', ['n' => $this->points_used], $locale)
            : null;
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /**
     * Orders still on the live board.
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNotIn('status', [OrderStatus::Completed, OrderStatus::Cancelled]);
    }

    /**
     * Moves the order on and records the change. Only the next step (or Cancelled, with a reason) is allowed.
     * Accepting a delivery may carry the arrival time the team chose, in minutes from now.
     */
    public function moveTo(OrderStatus $to, ?User $by = null, ?string $reason = null, ?int $arrivalMinutes = null): void
    {
        if (! $this->status->canMoveTo($to, $this->channel)) {
            throw new InvalidArgumentException("Order {$this->number} cannot move from {$this->status->value} to {$to->value}.");
        }
        if ($to === OrderStatus::Cancelled && blank($reason)) {
            throw new InvalidArgumentException('A cancelled order needs a reason.');
        }

        // Normal delivery is told as a day, so only fast delivery takes a time
        $chosen = $to === OrderStatus::Confirmed && $this->channel === OrderChannel::Delivery && $this->express ? $arrivalMinutes : null;

        DB::transaction(function () use ($to, $by, $reason, $chosen): void {
            $from = $this->status;
            $this->update(['status' => $to, ...($chosen === null ? $this->dueTimes($to) : $this->chosenArrival($chosen))]);
            $this->statusChanges()->create([
                'from_status' => $from->value,
                'to_status' => $to->value,
                'user_id' => $by?->id,
                'reason' => $reason,
            ]);

            match ($to) {
                OrderStatus::Completed => Loyalty::earn($this),
                OrderStatus::Cancelled => Loyalty::giveBack($this),
                default => null,
            };
        });
    }

    /**
     * The team changes the arrival time of an accepted fast delivery that is still on its way through the shop.
     */
    public function setArrival(int $minutes, User $by): void
    {
        if ($this->channel !== OrderChannel::Delivery || ! $this->express || $this->status === OrderStatus::Pending || ! $this->status->isOpen()) {
            throw new InvalidArgumentException("Order {$this->number} takes no arrival time now.");
        }

        DB::transaction(function () use ($minutes, $by): void {
            $before = $this->delivery_due_to?->toIso8601String();
            $this->update($this->chosenArrival($minutes));

            ChangeLog::create([
                'user_id' => $by->id,
                'user_name' => $by->name,
                'action' => 'updated',
                'subject_type' => 'order',
                'subject_id' => $this->id,
                'subject_label' => '#'.$this->number,
                'changes' => ['arrival_at' => [$before, $this->delivery_due_to->toIso8601String()]],
                'source' => 'api',
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function chosenArrival(int $minutes): array
    {
        return [
            // An order from before estimates existed gets this one
            'delivery_from_minutes' => $this->delivery_from_minutes ?? $minutes,
            'delivery_to_minutes' => $this->delivery_to_minutes ?? $minutes,
            'delivery_due_from' => now()->addMinutes($minutes),
            'delivery_due_to' => now()->addMinutes($minutes),
            'arrival_set' => true,
        ];
    }

    /**
     * The time of a fast delivery starts when the shop accepts the order and is set again when the driver leaves, unless
     * the team chose it. A normal delivery keeps its day, which becomes today when the driver leaves.
     *
     * @return array<string, Carbon>
     */
    private function dueTimes(OrderStatus $to): array
    {
        if ($this->delivery_from_minutes === null || $this->arrival_set) {
            return [];
        }

        if (! $this->express) {
            return $to === OrderStatus::OnTheWay || ($to === OrderStatus::Confirmed && ! $this->delivery_due_to)
                ? ['delivery_due_from' => now(), 'delivery_due_to' => now()->endOfDay()->startOfSecond()]
                : [];
        }

        $minutes = match ($to) {
            OrderStatus::Confirmed => [$this->delivery_from_minutes, $this->delivery_to_minutes],
            OrderStatus::OnTheWay => DeliveryEstimate::driveMinutes((float) $this->distance_km),
            default => null,
        };

        return $minutes ? ['delivery_due_from' => now()->addMinutes($minutes[0]), 'delivery_due_to' => now()->addMinutes($minutes[1])] : [];
    }

    /**
     * When the delivery arrives, in words: a day for normal delivery; for fast delivery a length of time until the
     * shop accepts the order, then a time of day.
     * Null when there is nothing to expect: not a delivery, finished, cancelled, or placed before estimates existed.
     */
    public function arrivalLabel(?string $locale = null): ?string
    {
        if ($this->delivery_from_minutes === null || ! $this->status->isOpen()) {
            return null;
        }
        if (! $this->delivery_due_from) {
            return DeliveryEstimate::label($this->delivery_from_minutes, $this->delivery_to_minutes, $locale);
        }

        if (! $this->express) {
            return DeliveryQuote::dayLabel($this->delivery_due_to, $locale);
        }

        if ($this->arrival_set) {
            $about = __('orders.arrival_about', ['time' => Booking::timeLabel($this->delivery_due_to->format('H:i'), $locale)], $locale);

            return DeliveryQuote::onDay($this->delivery_due_to, $about, $locale);
        }

        return DeliveryQuote::windowLabel($this->delivery_due_from, $this->delivery_due_to, $locale);
    }

    /** The kind of delivery the customer picked; null for other channels. */
    public function deliveryTypeLabel(?string $locale = null): ?string
    {
        return $this->channel === OrderChannel::Delivery ? __($this->express ? 'checkout.fast' : 'checkout.normal', [], $locale) : null;
    }

    /**
     * Past the latest time the customer was told.
     */
    public function isLate(): bool
    {
        return $this->status->isOpen() && $this->delivery_due_to !== null && $this->delivery_due_to->isPast();
    }

    /**
     * The team checked the CliQ receipt and the transfer arrived: record the bank's transfer reference.
     */
    public function confirmPayment(User $by, string $reference): void
    {
        $this->reviewPayment(PaymentStatus::Paid, $by, reference: trim($reference));
    }

    /**
     * The CliQ transfer did not arrive or does not match: the reason is shown to the customer.
     */
    public function rejectPayment(User $by, string $reason): void
    {
        $this->reviewPayment(PaymentStatus::Rejected, $by, note: trim($reason));
    }

    public function awaitsPaymentReview(): bool
    {
        return $this->payment_method === PaymentMethod::Cliq && $this->payment_status === PaymentStatus::AwaitingReview;
    }

    private function reviewPayment(PaymentStatus $to, User $by, ?string $reference = null, ?string $note = null): void
    {
        if (! $this->awaitsPaymentReview()) {
            throw new InvalidArgumentException("Order {$this->number} has no CliQ payment waiting for review.");
        }
        if ($to === PaymentStatus::Paid && blank($reference)) {
            throw new InvalidArgumentException('A confirmed CliQ payment needs the transfer reference.');
        }
        if ($to === PaymentStatus::Rejected && blank($note)) {
            throw new InvalidArgumentException('A rejected CliQ payment needs a reason.');
        }

        $this->update([
            'payment_status' => $to,
            'payment_reference' => $reference,
            'payment_note' => $note,
            'payment_reviewed_at' => now(),
            'payment_reviewed_by' => $by->id,
        ]);
    }

    /**
     * Google Maps link for the driver: the pin when the address has one, otherwise a search for the address text
     * in the shop's city.
     */
    public function mapUrl(): string
    {
        $address = $this->address ?? [];

        if (isset($address['lat'], $address['lng'])) {
            return 'https://www.google.com/maps/search/?api=1&query='.$address['lat'].','.$address['lng'];
        }

        $text = collect([$address['building'] ?? null, $address['street'] ?? null, config('shop.contact.city.en')])->filter()->implode(', ');

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($text);
    }

    /**
     * Where the order goes, as the team reads it: the table and sales unit, the car, or the address.
     */
    public function placeLabel(?string $locale = null): string
    {
        return match ($this->channel) {
            OrderChannel::Delivery => collect([$this->address['building'] ?? null, $this->address['street'] ?? null])->filter()->implode('، '),
            OrderChannel::Pickup => $this->channel->label($locale),
            OrderChannel::Table, OrderChannel::Street => ($this->salesUnit?->label($locale) ?? $this->sales_unit_name)
                .($this->channel === OrderChannel::Street ? ' — '.$this->car_type.' / '.$this->car_color : ''),
        };
    }

    public function cancelReason(): ?string
    {
        return $this->statusChanges->firstWhere('to_status', OrderStatus::Cancelled->value)?->reason;
    }

    public function paymentReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_reviewed_by');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesUnit(): BelongsTo
    {
        return $this->belongsTo(SalesUnit::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusChange::class)->orderBy('id');
    }
}
