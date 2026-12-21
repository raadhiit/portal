<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->callWith(RolePermissionSeeder::class, ['seedLocalAdmin' => false]);
            SiteSetting::current();

            if (Storage::disk('private')->exists('portal.json')) {
                $this->call(PortalDataSeeder::class);
            }

            if (Storage::disk('private')->exists('employees.csv')) {
                $this->call(EmployeeSeeder::class);
            } else {
                $this->command?->warn('employees.csv tidak tersedia. Impor karyawan dilewati.');
            }
        });
    }
}
