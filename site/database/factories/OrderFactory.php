<?php

namespace Database\Factories;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SalesUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numberBetween(1001, 99999),
            'reference' => Str::lower(Str::random(10)),
            'customer_id' => Customer::factory(),
            'customer_name' => fn (array $attributes): string => Customer::find($attributes['customer_id'])->name,
            'customer_phone' => fn (array $attributes): string => Customer::find($attributes['customer_id'])->phone,
            'channel' => OrderChannel::Pickup,
            'delivery_method' => 'pickup',
            'subtotal' => 25.0,
            'delivery_fee' => 0,
            'discount' => 0,
            'total' => 25.0,
            'payment_method' => PaymentMethod::Cash,
            'payment_status' => PaymentStatus::Unpaid,
            'prep_minutes' => 0,
            'status' => OrderStatus::Pending,
            'locale' => 'ar',
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function delivery(float $km = 4, float $fee = 2): static
    {
        return $this->state(fn (array $attributes): array => [
            'channel' => OrderChannel::Delivery,
            'delivery_method' => 'delivery',
            'address' => ['building' => 'Rose Building', 'street' => 'University Street', 'apartment' => '4', 'floor' => '2', 'directions' => ''],
            'distance_km' => $km,
            'delivery_fee' => $fee,
            'total' => $attributes['subtotal'] + $fee,
        ]);
    }

    public function atTable(?SalesUnit $unit = null): static
    {
        return $this->state(function () use ($unit): array {
            $unit ??= SalesUnit::factory()->create();

            return [
                'channel' => OrderChannel::Table,
                'delivery_method' => 'pickup',
                'sales_unit_id' => $unit->id,
                'sales_unit_name' => $unit->name,
                'table_code' => $unit->code,
            ];
        });
    }

    /**
     * Paid by CliQ with an uploaded receipt that waits for the team's review.
     */
    public function cliq(string $receiptPath = 'receipts/test-receipt.jpg'): static
    {
        return $this->state([
            'payment_method' => PaymentMethod::Cliq,
            'payment_status' => PaymentStatus::AwaitingReview,
            'receipt_path' => $receiptPath,
        ]);
    }
}
