<?php

namespace App\Http\Resources\V1;

use App\Enums\Permission;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Product;
use App\Models\ProductImage;
use App\Shop\ProductEditor;
use App\Shop\ProductPictures;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product for the app's product screens. The cost price is never here.
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $editor = new ProductEditor($user);
        $content = $editor->editsContent($this->resource);

        return [
            'id' => $this->id,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'description_ar' => $this->description_ar,
            'description_en' => $this->description_en,
            'category' => ['id' => $this->category_id, 'name_ar' => $this->category?->name_ar, 'name_en' => $this->category?->name_en, 'visible' => (bool) $this->category?->visible],
            'price' => $this->unitPrice(),
            'old_price' => $this->sale_price !== null ? (float) $this->price : null,
            'stock_qty' => $this->stock_qty,
            'available' => $this->available,
            'state' => $this->state(),
            'state_label' => __('admin.product.state.'.$this->state()),
            'missing' => $this->missingToPublish(),
            'image_url' => $this->image ? $this->imageUrl() : null,
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn (ProductImage $image): array => [
                'id' => $image->id,
                'url' => asset($image->path),
                'full_url' => ProductPictures::fullUrl($image->path),
                'is_main' => $image->is_main,
                'colour_id' => $image->option_value_id,
                'client_key' => $image->client_key,
            ])->values()),
            'options' => $this->whenLoaded('optionGroups', fn () => $this->optionGroups->map(fn (OptionGroup $group): array => [
                'id' => $group->id,
                'kind' => $group->kind(),
                'name_ar' => $group->name_ar,
                'name_en' => $group->name_en,
                'values' => $group->values->map(fn (OptionValue $value): array => [
                    'id' => $value->id,
                    'name_ar' => $value->name_ar,
                    'name_en' => $value->name_en,
                    'stock_qty' => $value->stock_qty,
                ])->values(),
            ])->values()),
            'can' => [
                'edit' => $content,
                'price' => $user->allows(Permission::ProductsPrice),
                'stock' => $user->allows(Permission::ProductsStock),
                'publish' => $this->draft && $editor->publishes($this->resource),
                'hide' => ! $this->draft && $user->allows(Permission::ProductsHide),
                'delete' => $user->isOwner(),
            ],
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
