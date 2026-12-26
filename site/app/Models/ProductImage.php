<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One picture of a product. The main one is also the product's "image", which is what the storefront shows. A picture
 * can belong to one colour, when the product has colours.
 */
class ProductImage extends Model
{
    use HasFactory, LogsChanges;

    protected $fillable = ['product_id', 'path', 'is_main', 'option_value_id', 'sort', 'client_key'];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function colour(): BelongsTo
    {
        return $this->belongsTo(OptionValue::class, 'option_value_id');
    }

    public function changeLabel(): string
    {
        return (string) $this->product?->changeLabel();
    }
}
