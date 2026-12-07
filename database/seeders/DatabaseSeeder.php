<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Production uses "php artisan school:install" instead.
        if (app()->isProduction()) {
            $this->command?->error('Demo data is not seeded in production.');

            return;
        }

        $this->call(DemoSeeder::class);
    }
}
