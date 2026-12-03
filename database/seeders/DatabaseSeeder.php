<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Outside production this loads the demo household
     * (see DemoSeeder for the sign-in details); production is set up with app:create-owner.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Nothing to seed in production. Use php artisan app:create-owner.');

            return;
        }

        $this->call(DemoSeeder::class);
    }
}
