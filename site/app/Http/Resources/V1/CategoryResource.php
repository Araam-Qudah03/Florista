<?php

namespace App\Http\Resources\V1;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A menu category as the dashboard app's admin screen shows it.
 *
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasProducts = (int) ($this->section_products_count ?? $this->sectionProducts()->count()) > 0
            || $this->products()->exists();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'visible' => (bool) $this->visible,
            'sort' => $this->sort,
            'home_sort' => $this->home_sort,
            'products_count' => (int) ($this->section_products_count ?? $this->sectionProducts()->count()),
            'image_url' => $this->image ? asset($this->image) : null,
            'image_tab_url' => $this->image_tab ? asset($this->image_tab) : null,
            'can_delete' => ! $hasProducts,
        ];
    }
}
