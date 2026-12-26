<?php

namespace Database\Factories;

use App\Models\AdminLoginLink;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminLoginLink>
 */
class AdminLoginLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->owner(),
            'token_hash' => AdminLoginLink::hashOf(fake()->regexify('[A-Za-z0-9]{64}')),
            'expires_at' => now()->addSeconds(AdminLoginLink::LIFETIME_SECONDS),
            'used_at' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subSecond()]);
    }

    public function used(): static
    {
        return $this->state(fn (): array => ['used_at' => now()]);
    }
}
