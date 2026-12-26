<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsChanges;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasTranslations, LogsChanges;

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
            'draft' => 'boolean',
            'created_by' => 'integer',
            'stock_qty' => 'integer',
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // A draft is never on the menu. The web admin's "on the menu" switch publishes it once nothing is missing.
        static::saving(function (Product $product): void {
            if ($product->draft && $product->listed_on_menu) {
                $complete = $product->missingToPublish() === [];
                $product->draft = ! $complete;
                $product->listed_on_menu = $complete;
            }
        });

        // The web admin sets one picture: it becomes the main one in the list of pictures
        static::saved(function (Product $product): void {
            if (! $product->wasRecentlyCreated && ! $product->wasChanged('image')) {
                return;
            }

            $main = $product->images()->where('is_main', true)->first();

            if (! $product->image) {
                $main?->update(['is_main' => false]);
            } elseif ($main?->path !== $product->image) {
                $main?->update(['is_main' => false]);
                $product->images()->updateOrCreate(['path' => $product->image], ['is_main' => true]);
            }
        });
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
     * Its pictures, the main one first.
     *
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_main')->orderBy('sort')->orderBy('id');
    }

    /**
     * @return HasMany<OrderLine, $this>
     */
    public function orderLines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    /** In an order, old or new: such a product is hidden, never deleted. */
    public function wasOrdered(): bool
    {
        return $this->orderLines()->exists();
    }

    /**
     * What is still needed before it can go on the site.
     *
     * @return list<string>
     */
    public function missingToPublish(): array
    {
        $missing = array_filter(['name_ar', 'name_en', 'description_ar', 'description_en'], fn (string $field): bool => blank($this->{$field}));

        return [...array_values($missing), ...($this->unitPrice() > 0 ? [] : ['price'])];
    }

    /** "draft", "published" or "hidden". */
    public function state(): string
    {
        return $this->draft ? 'draft' : ($this->listed_on_menu ? 'published' : 'hidden');
    }

    /**
     * The colours and sizes this product already has: the only options with a stock of their own.
     *
     * @return Collection<int, OptionValue>
     */
    public function stockedValues(): Collection
    {
        return $this->optionGroups()->with('values')->get()->filter(fn (OptionGroup $group): bool => $group->kind() !== null)->flatMap->values->values();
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
