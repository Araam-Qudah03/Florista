<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database: the أزهار فلوريستا catalogue from data/menu.json and, in local builds, the
     * dev team account. No sales units are seeded: the shop's admin shows none and it has never had an order, so no
     * table codes exist (source/admin-audit.md). They are added with `php artisan shop:units` when needed.
     */
    public function run(): void
    {
        $this->call([CatalogSeeder::class, DevStaffSeeder::class]);
    }
}
