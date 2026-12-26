<?php

namespace App\Shop;

use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * The menu as the storefront shows it: visible categories in the platform's order, each with the items of its
 * section (orderable ones and the ones shown as unavailable). Items hidden from the menu never appear.
 */
class Catalog
{
    /** @var Collection<int, Category>|null */
    private ?Collection $sections = null;

    /**
     * @return Collection<int, Category>
     */
    public function sections(): Collection
    {
        return $this->sections ??= Category::query()
            ->onMenu()
            ->with(['sectionProducts' => fn ($query) => $query->onMenu()->with('optionGroups.values')])
            ->get()
            ->filter(fn (Category $category): bool => $category->sectionProducts->isNotEmpty())
            ->values();
    }

    /**
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        return $this->sections()->flatMap->sectionProducts->values();
    }

    public function product(int $id): ?Product
    {
        return $this->products()->firstWhere('id', $id);
    }

    /**
     * What the storefront scripts need (item sheet, story buttons, prices), in the current language.
     *
     * @return array{categories: list<array<string, mixed>>, products: list<array<string, mixed>>, busy_minutes: int}
     */
    public function forScript(): array
    {
        return [
            'busy_minutes' => ShopStatus::extraMinutes(),
            'categories' => $this->sections()->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->tr('name'),
                'img' => $category->image_tab ? asset($category->image_tab) : null,
                'tile' => $category->image ? asset($category->image) : null,
            ])->all(),
            'products' => $this->products()->map(fn (Product $product): array => [
                'id' => $product->id,
                'cat' => $product->category_id,
                'name' => $product->tr('name'),
                'desc' => $product->tr('description'),
                'price' => $product->unitPrice(),
                // The platform charges the sale price and shows the regular price struck through
                'regular' => $product->sale_price !== null ? (float) $product->price : null,
                'prep' => $product->prep_time_min,
                'available' => $product->isOrderable(),
                'img' => $product->imageUrl(),
                'full' => $product->fullImageUrl(),
                'options' => $product->optionGroups->map(fn (OptionGroup $group): array => [
                    'id' => $group->id,
                    'name' => $group->tr('name'),
                    'type' => $group->type,
                    'required' => $group->required,
                    'values' => $group->values->map(fn (OptionValue $value): array => [
                        'id' => $value->id,
                        'name' => $value->tr('name'),
                        'price' => (float) $value->price,
                    ])->all(),
                ])->all(),
            ])->all(),
        ];
    }
}
