<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * A customer review. Shown on the home page only after the shop approves it. The shop approves, hides and replies;
 * what the customer wrote and their stars never change.
 */
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory, LogsChanges;

    protected $fillable = ['order_id', 'name', 'rating', 'text', 'source', 'approved', 'sort', 'locale'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'approved' => 'boolean',
            'sort' => 'integer',
            'hidden_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Review $review): void {
            if ($review->isDirty(['name', 'rating', 'text', 'source', 'product_id', 'order_id', 'locale'])) {
                throw new LogicException('What a customer wrote in a review cannot be changed.');
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    /** "pending", "approved" or "hidden". */
    public function status(): string
    {
        return $this->approved ? 'approved' : ($this->hidden_at ? 'hidden' : 'pending');
    }

    /**
     * Approved reviews in the shop's order.
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('approved', true)->orderBy('sort')->orderByDesc('id');
    }
}
