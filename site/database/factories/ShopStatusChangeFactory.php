<?php

namespace Database\Factories;

use App\Models\ShopStatusChange;
use App\Shop\ShopStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShopStatusChange>
 */
class ShopStatusChangeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'status' => ShopStatus::OPEN,
            'extra_minutes' => null,
            'ends_at' => null,
            'user_id' => null,
            'source' => 'test',
        ];
    }

    public function busy(int $extraMinutes = 20): static
    {
        return $this->state(fn (): array => ['status' => ShopStatus::BUSY, 'extra_minutes' => $extraMinutes]);
    }
}
