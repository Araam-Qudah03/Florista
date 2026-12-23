<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderLine>
 */
class OrderLineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'name_ar' => 'باقة ورد تجريبية',
            'name_en' => 'Test Bouquet',
            'unit_price' => 25.0,
            'qty' => 1,
            'options' => [],
            'note' => null,
            'total' => 25.0,
        ];
    }
}
