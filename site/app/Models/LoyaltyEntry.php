<?php

namespace App\Models;

use App\Enums\LoyaltyEntryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change of a customer's points. Written only by App\Shop\Loyalty; never edited or deleted.
 */
class LoyaltyEntry extends Model
{
    protected $fillable = ['customer_id', 'order_id', 'type', 'points', 'reason', 'user_id'];

    protected function casts(): array
    {
        return ['type' => LoyaltyEntryType::class, 'points' => 'integer'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
