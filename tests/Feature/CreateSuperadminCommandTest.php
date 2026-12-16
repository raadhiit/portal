<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class CreateSuperadminCommandTest extends TestCase
{
    public function test_creates_a_superadmin_with_the_prompted_password(): void
    {
        $this->artisan('portal:create-superadmin', ['email' => 'it@example.com', '--name' => 'IT'])
            ->expectsQuestion('Kata sandi (min. 12 karakter)', 'kata-sandi-panjang')
            ->expectsQuestion('Ulangi kata sandi', 'kata-sandi-panjang')
            ->assertSuccessful();

        $u = User::firstWhere('email', 'it@example.com');
        $this->assertTrue($u->hasRole('superadmin'));
        $this->assertTrue($u->is_active);
        $this->assertNotSame('kata-sandi-panjang', $u->password); // hashed
    }

    public function test_rejects_a_short_password(): void
    {
        $this->artisan('portal:create-superadmin', ['email' => 'it@example.com', '--name' => 'IT'])
            ->expectsQuestion('Kata sandi (min. 12 karakter)', 'pendek')
            ->expectsQuestion('Ulangi kata sandi', 'pendek')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
