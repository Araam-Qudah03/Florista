<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database: the أزهار فلوريستا catalogue from data/menu.json. No sales units are
     * seeded: the shop has no table or street QR codes today (source/admin-audit.md).
     */
    public function run(): void
    {
        $this->call([CatalogSeeder::class]);
    }
}
