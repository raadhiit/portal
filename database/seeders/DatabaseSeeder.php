<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        // Never put placeholder content on a production site.
        if (! app()->isProduction()) {
            $this->call(SampleDataSeeder::class);
        }
    }
}
