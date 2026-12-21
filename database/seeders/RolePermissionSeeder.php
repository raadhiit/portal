<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(bool $seedLocalAdmin = true): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::names() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // superadmin gets everything through Gate::before (AppServiceProvider), no rows needed.
        $superadmin = Role::findOrCreate('superadmin', 'web');

        $hr = Role::findOrCreate('hr_editor', 'web');
        if ($hr->wasRecentlyCreated || ! app()->isProduction()) {
            $hr->syncPermissions(collect(Permissions::HR_RESOURCES)
                ->flatMap(fn ($r) => array_map(fn ($a) => "$r.$a", Permissions::ACTIONS))->all());
        }

        $password = config('portal.local_superadmin_password');
        if ($seedLocalAdmin && app()->environment('local') && filled($password)) {
            $user = User::firstOrCreate(['email' => 'admin@gandasari.com'], [
                'name' => 'Superadmin',
                'password' => $password,
                'is_active' => true,
            ]);

            if ($user->wasRecentlyCreated) {
                $user->assignRole($superadmin);
            }
        }
    }
}
