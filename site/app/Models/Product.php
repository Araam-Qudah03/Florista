<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasTranslations;

    protected $fillable = [
        'id', 'sku', 'slug', 'legacy_slug', 'category_id', 'name_ar', 'name_en', 'description_ar', 'description_en',
        'price', 'sale_price', 'cost_price', 'prep_time_min', 'image', 'available', 'listed_on_menu', 'stock_qty', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'prep_time_min' => 'integer',
            'available' => 'boolean',
            'listed_on_menu' => 'boolean',
            'stock_qty' => 'integer',
            'sort' => 'integer',
        ];
    }

    /**
     * The menu section the item shows in.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withPivot('sort');
    }

    /**
     * @return HasMany<OptionGroup, $this>
     */
    public function optionGroups(): HasMany
    {
        return $this->hasMany(OptionGroup::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * Items that appear on /menu at all (available or shown as unavailable).
     */
    #[Scope]
    protected function onMenu(Builder $query): void
    {
        $query->where('listed_on_menu', true);
    }

    /**
     * Shown on the menu and orderable right now.
     */
    public function isOrderable(): bool
    {
        return $this->listed_on_menu && $this->available;
    }

    /**
     * The price a customer pays for one plain item (the sale price when one is set).
     */
    public function unitPrice(): float
    {
        return (float) ($this->sale_price ?? $this->price);
    }

    public function imageUrl(): string
    {
        return asset($this->image ?: 'images/site/emblem-pink.png');
    }

    /** The full-size original for the item sheet (images/products-full), or the card image when there is none. */
    public function fullImageUrl(): string
    {
        $fullPath = 'images/products-full/'.basename((string) $this->image);

        return $this->image && file_exists(public_path($fullPath)) ? asset($fullPath) : $this->imageUrl();
    }
}
