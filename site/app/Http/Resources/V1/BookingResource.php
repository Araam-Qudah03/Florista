<?php

namespace App\Http\Resources\V1;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        return [
            'reference' => $this->reference,
            'product' => $this->productName(),
            'image_url' => $this->product?->imageUrl(),
            'date' => $this->date->toDateString(),
            'time' => $this->time,
            'when_label' => $this->whenLabel(),
            'day_label' => Booking::dayLabel($this->date),
            'time_label' => Booking::timeLabel($this->time),
            // What the customer first asked for, when the shop moved the booking
            'requested_label' => $this->requestedLabel(),
            'customer_name' => $this->name,
            'customer_phone' => $this->phone,
            'notes' => $this->notes,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            // The buttons this account may press, in order
            'next' => collect($this->status->next())
                ->filter(fn (BookingStatus $to): bool => $user->allows($to->permission()))
                ->map(fn (BookingStatus $to): array => [
                    'status' => $to->value,
                    'label' => __('booking.action.'.($this->status === BookingStatus::Suggested && $to === BookingStatus::Confirmed ? 'accepted' : $to->value)),
                ])->values(),
            'can_move' => $this->status->isActive() && $user->allows(BookingStatus::Confirmed->permission()),
            'whatsapp_url' => $this->whatsappUrl($this->status === BookingStatus::Suggested ? $this->suggestionText() : null),
            'history' => collect($this->history)->map(fn (array $entry): array => [
                'at' => $entry['at'],
                'status' => $entry['status'],
                'status_label' => __('booking.status.'.$entry['status']),
                'by' => $entry['by'],
                'note' => $entry['note'],
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
