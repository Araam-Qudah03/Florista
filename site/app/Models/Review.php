<?php

namespace App\Models;

use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A customer review. Shown on the home page only after the shop approves it.
 */
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    protected $fillable = ['name', 'rating', 'text', 'source', 'approved', 'sort', 'locale'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'approved' => 'boolean',
            'sort' => 'integer',
        ];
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
