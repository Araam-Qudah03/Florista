<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Local builds only: a team account for the live orders screen, opened with the one-tap dev sign-in on /ops/login.
 * Its password is random and never shown or stored anywhere else. Real accounts are created with `php artisan
 * shop:staff`.
 */
class DevStaffSeeder extends Seeder
{
    public const EMAIL = 'dev-team@florista.test';

    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        User::firstOrCreate(['email' => self::EMAIL], ['name' => 'فريق فلوريستا (تطوير)', 'password' => Str::random(40), 'role' => UserRole::Owner]);
    }
}
