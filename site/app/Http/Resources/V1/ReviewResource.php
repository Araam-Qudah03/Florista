<?php

namespace App\Http\Resources\V1;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer' => $this->name,
            'rating' => $this->rating,
            'text' => $this->text,
            // null: the review is about the shop, not one product
            'product' => $this->product ? ['id' => $this->product->id, 'name' => $this->product->tr('name')] : null,
            'status' => $this->status(),
            'status_label' => __('admin.review.status.'.$this->status()),
            'reply' => $this->reply,
            'replied_by' => $this->replier?->name,
            'replied_at' => $this->replied_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
