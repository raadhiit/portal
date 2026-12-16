<?php

namespace Database\Seeders;

use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::names() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // superadmin gets everything through Gate::before (AppServiceProvider), no rows needed.
        Role::findOrCreate('superadmin', 'web');

        $hr = Role::findOrCreate('hr_editor', 'web');
        $hr->syncPermissions(collect(Permissions::HR_RESOURCES)
            ->flatMap(fn ($r) => array_map(fn ($a) => "$r.$a", Permissions::ACTIONS))->all());
    }
}
