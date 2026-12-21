<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->call(ProductionSeeder::class);

            return;
        }

        $this->call(RolePermissionSeeder::class);

        // Never put placeholder content on a production site.
        if (app()->environment('local', 'testing')) {
            $this->call(SampleDataSeeder::class);
        }
    }
}
