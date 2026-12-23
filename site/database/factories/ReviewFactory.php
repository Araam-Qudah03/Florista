<?php

namespace Database\Factories;

use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test data only; the shop's real reviews are never seeded.
 *
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'rating' => fake()->numberBetween(3, 5),
            'text' => fake()->sentence(12),
            'source' => 'customer',
            'approved' => false,
        ];
    }

    public function approved(): static
    {
        return $this->state(['approved' => true]);
    }
}
