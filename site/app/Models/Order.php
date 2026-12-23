<?php

namespace App\Models;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * An order as Baianati Platform saves it: the customer, the channel (delivery with its address and band fee, pickup,
 * table or street unit), totals, payment, and lines that are snapshots of the cart when it was placed.
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'number', 'reference', 'customer_id', 'customer_name', 'customer_phone', 'channel', 'delivery_method',
        'sales_unit_id', 'sales_unit_name', 'table_code', 'address', 'distance_km', 'car_type', 'car_color',
        'subtotal', 'delivery_fee', 'discount', 'total', 'payment_method', 'payment_status', 'receipt_path',
        'notes', 'prep_minutes', 'status', 'locale',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'channel' => OrderChannel::class,
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'address' => 'array',
            'distance_km' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'prep_minutes' => 'integer',
        ];
    }

    /**
     * Tracking links carry the random reference, never the order number.
     */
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
     * Moves the order on and records who did it. Only the next step (or Cancelled, with a reason) is allowed.
     */
    public function moveTo(OrderStatus $to, ?User $by = null, ?string $reason = null): void
    {
        if (! $this->status->canMoveTo($to, $this->channel)) {
            throw new InvalidArgumentException("Order {$this->number} cannot move from {$this->status->value} to {$to->value}.");
        }
        if ($to === OrderStatus::Cancelled && blank($reason)) {
            throw new InvalidArgumentException('A cancelled order needs a reason.');
        }

        DB::transaction(function () use ($to, $by, $reason): void {
            $from = $this->status;
            $this->update(['status' => $to]);
            $this->statusChanges()->create([
                'from_status' => $from->value,
                'to_status' => $to->value,
                'user_id' => $by?->id,
                'reason' => $reason,
            ]);
        });
    }

    /**
     * Where the order goes, as the team reads it: the address, the table, or the street unit and car.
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
        return $this->statusChanges->firstWhere('to_status', OrderStatus::Cancelled)?->reason;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesUnit(): BelongsTo
    {
        return $this->belongsTo(SalesUnit::class);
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
