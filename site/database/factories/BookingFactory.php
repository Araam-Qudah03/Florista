<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test data only.
 *
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $date = today()->addDays(5);

        return [
            'reference' => 'B'.fake()->unique()->numerify('######'),
            'product_ar' => 'زينة سيارة',
            'product_en' => 'Car decoration',
            'date' => $date->toDateString(),
            'time' => '12:00',
            'date_text' => $date->format('d/m/Y'),
            'name' => fake()->firstName(),
            'phone' => '079'.fake()->numerify('#######'),
            'status' => BookingStatus::Pending,
            'history' => [],
        ];
    }
}
