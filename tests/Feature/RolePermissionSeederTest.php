<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    public function test_local_seeding_creates_admin_once_and_preserves_changes(): void
    {
        $this->app['env'] = 'local';
        config(['portal.local_superadmin_password' => 'password']);
        $this->seed(RolePermissionSeeder::class);

        $user = User::where('email', 'admin@gandasari.com')->sole();
        $this->assertTrue($user->is_active && $user->hasRole('superadmin'));
        $this->assertTrue(Hash::check('password', $user->password));

        $user->update(['password' => 'changed-password']);
        $this->seed(RolePermissionSeeder::class);
        $this->assertTrue(Hash::check('changed-password', $user->refresh()->password));
    }

    public function test_production_skips_local_admin_even_with_password_configured(): void
    {
        $this->app['env'] = 'production';
        config(['portal.local_superadmin_password' => 'password']);
        app(RolePermissionSeeder::class)->run();
        $this->assertDatabaseMissing('users', ['email' => 'admin@gandasari.com']);
    }
}
