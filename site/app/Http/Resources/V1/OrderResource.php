<?php

namespace App\Http\Resources\V1;

use App\Enums\OrderChannel;
use App\Enums\Permission;
use App\Models\Order;
use App\Models\OrderStatusChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One order for the dashboard app: the live card fields always; address, history and receipt on the detail
 * endpoint (when the relations are loaded).
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * Google Maps link for the driver: the pin when the address has one, otherwise a search for the address text
     * in the shop's city.
     */
    private function mapUrl(): string
    {
        $address = $this->address ?? [];

        if (isset($address['lat'], $address['lng'])) {
            return 'https://www.google.com/maps/search/?api=1&query='.$address['lat'].','.$address['lng'];
        }

        $text = collect([$address['building'] ?? null, $address['street'] ?? null, config('shop.contact.city.en')])->filter()->implode(', ');

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($text);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Without the permission there is no next step and no cancel, so older builds hide the buttons too
        $moves = $request->user()?->allows(Permission::OrdersStatus) ?? false;
        $next = $moves ? $this->status->next($this->channel) : null;

        return [
            'id' => $this->id,
            'number' => $this->number,
            'reference' => $this->reference,
            'created_at' => $this->created_at->toIso8601String(),
            'age_minutes' => (int) $this->created_at->diffInMinutes(now()),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'next_status' => $this->status->isOpen() && $next ? $next->value : null,
            'next_label' => $this->status->isOpen() && $next ? __('admin.order.next.'.$next->value) : null,
            'can_cancel' => $this->status->isOpen() && ($request->user()?->allows(Permission::OrdersCancel) ?? false),
            'channel' => $this->channel->value,
            'channel_label' => $this->channel->label(),
            'place' => $this->channel === OrderChannel::Pickup ? null : $this->placeLabel(),
            'sales_unit' => $this->sales_unit_id ? [
                'id' => $this->sales_unit_id,
                'name' => $this->sales_unit_name,
                'label' => $this->salesUnit?->label(),
                'table_code' => $this->table_code,
            ] : null,
            'customer' => ['name' => $this->customer_name, 'phone' => $this->customer_phone],
            'payment' => [
                'method' => $this->payment_method->value,
                'method_label' => $this->payment_method->label(),
                'status' => $this->payment_status->value,
                'status_label' => $this->payment_status->label(),
                'reference' => $this->payment_reference,
                'note' => $this->payment_note,
                'receipt_url' => $this->receipt_path ? route('api.v1.orders.receipt', $this->resource) : null,
            ],
            'lines' => OrderLineResource::collection($this->whenLoaded('lines')),
            'notes' => $this->notes,
            'prep_minutes' => $this->prep_minutes,
            'totals' => [
                'subtotal' => (float) $this->subtotal,
                'delivery_fee' => (float) $this->delivery_fee,
                'discount' => (float) $this->discount,
                'total' => (float) $this->total,
            ],
            'address' => $this->when($this->channel === OrderChannel::Delivery, fn (): array => [
                'building' => $this->address['building'] ?? null,
                'street' => $this->address['street'] ?? null,
                'apartment' => $this->address['apartment'] ?? null,
                'floor' => $this->address['floor'] ?? null,
                'directions' => $this->address['directions'] ?? null,
                'distance_km' => $this->distance_km !== null ? (float) $this->distance_km : null,
                'map_url' => $this->mapUrl(),
            ]),
            'car' => $this->when($this->channel === OrderChannel::Street, fn (): array => [
                'type' => $this->car_type,
                'color' => $this->car_color,
            ]),
            'history' => $this->whenLoaded('statusChanges', fn () => $this->statusChanges->map(fn (OrderStatusChange $change): array => [
                'status' => $change->to_status->value,
                'status_label' => $change->to_status->label(),
                'at' => $change->created_at->toIso8601String(),
                'by' => $change->user?->name,
                'reason' => $change->reason,
            ])->values()),
        ];
    }
}
