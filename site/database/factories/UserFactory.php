<?php

namespace Database\Factories;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * A staff account from before permissions existed: it works the orders and sees the day's sales.
     */
    public function staff(): static
    {
        return $this->allowedTo(...Permission::existingStaff());
    }

    /**
     * A staff account with exactly these permissions; none means a new account.
     */
    public function allowedTo(Permission ...$permissions): static
    {
        return $this->state(['role' => UserRole::Staff, 'permissions' => array_column($permissions, 'value')]);
    }

    public function disabled(): static
    {
        return $this->state(['disabled_at' => now()]);
    }

    public function owner(): static
    {
        return $this->state(['role' => UserRole::Owner]);
    }
}
