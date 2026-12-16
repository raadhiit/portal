<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class CreateSuperadmin extends Command
{
    protected $signature = 'portal:create-superadmin {email : Login email} {--name= : Display name}';

    protected $description = 'Create a superadmin account. The password is always prompted, there is no default.';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $name = $this->option('name') ?: $this->ask('Nama');
        $password = $this->secret('Kata sandi (min. 12 karakter)');

        $v = Validator::make(
            compact('name', 'email', 'password') + ['password_confirmation' => $this->secret('Ulangi kata sandi')],
            [
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:12|confirmed',
            ],
        );
        if ($v->fails()) {
            $this->error($v->errors()->first());

            return self::FAILURE;
        }

        // Make sure the role exists even if the seeder has not run yet.
        if (! Role::where('name', 'superadmin')->exists()) {
            $this->callSilently('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);
        }

        User::create(['name' => $name, 'email' => $email, 'password' => $password, 'is_active' => true])
            ->assignRole('superadmin');

        $this->info("Superadmin $email dibuat. 2FA akan diminta saat login pertama.");

        return self::SUCCESS;
    }
}
