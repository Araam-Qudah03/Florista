<?php

namespace App\Http\Resources\V1;

use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ContactMessage
 */
class ContactMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->fullName(),
            'phone' => $this->phone,
            // For wa.me links; null when the customer left no phone number
            'whatsapp' => $this->phone ? preg_replace('/^0/', '962', $this->phone) : null,
            'email' => $this->email,
            'message' => $this->message,
            'locale' => $this->locale,
            'new' => $this->read_at === null,
            'reply' => $this->reply,
            'replied_by' => $this->replier?->name,
            'replied_at' => $this->replied_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
