<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_locale_is_indonesian(): void
    {
        $this->assertSame('id', app()->getLocale());
    }

    public function test_every_laravel_validation_message_is_translated_not_a_raw_key(): void
    {
        $messages = require lang_path('id/validation.php');
        $english = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');

        // Same keys as the framework's English file, so nothing falls back to English.
        $this->assertSame([], array_diff(array_keys($english), array_keys($messages)));

        $v = Validator::make(
            ['name' => '', 'email' => 'bukan-email', 'password' => 'pendek', 'title' => str_repeat('x', 200), 'age' => 3, 'file' => 'x'],
            [
                'name' => 'required', 'email' => 'email', 'password' => 'min:12|confirmed',
                'title' => 'max:150', 'age' => 'min:5|numeric', 'file' => 'image|mimes:png|dimensions:min_width=100',
                'missing' => 'required', 'role' => 'in:a,b',
            ],
        );
        $errors = $v->errors()->all();

        $this->assertNotEmpty($errors);
        foreach ($errors as $e) {
            $this->assertStringNotContainsString('validation.', $e);
        }
        $all = implode("\n", $errors);
        $this->assertStringContainsString('Nama wajib diisi.', $all);
        $this->assertStringContainsString('Email harus berupa alamat email yang valid.', $all);
        $this->assertStringContainsString('Kata sandi minimal 12 karakter.', $all);
        $this->assertStringContainsString('Konfirmasi kata sandi tidak cocok.', $all);
        $this->assertStringContainsString('Judul tidak boleh lebih dari 150 karakter.', $all);
        $this->assertStringContainsString('Age minimal 5.', $all);
    }

    public function test_unique_and_dimensions_messages_are_natural(): void
    {
        $this->user('hr_editor', ['email' => 'ada@example.com']);

        $v = Validator::make(['email' => 'ada@example.com'], ['email' => 'unique:users,email']);

        $this->assertSame(['Email sudah digunakan.'], $v->errors()->all());
        $this->assertSame('Dimensi gambar ikon tidak valid.', __('validation.dimensions', ['attribute' => 'ikon']));
        $this->assertSame('Ikon harus berupa gambar.', __('validation.image', ['attribute' => 'ikon']));
        $this->assertSame('Ukuran ikon tidak boleh lebih dari 512 KB.', __('validation.max.file', ['attribute' => 'ikon', 'max' => 512]));
    }

    public function test_auth_pagination_and_passwords_are_translated(): void
    {
        foreach (['auth.failed', 'auth.throttle', 'passwords.reset', 'passwords.user', 'pagination.next', 'pagination.previous'] as $key) {
            $this->assertNotSame($key, __($key), $key);
            $this->assertStringNotContainsString('Please', __($key));
        }
    }

    public function test_create_superadmin_shows_a_translated_error_for_a_short_password(): void
    {
        $this->artisan('portal:create-superadmin', ['email' => 'it@example.com', '--name' => 'IT'])
            ->expectsQuestion('Kata sandi (min. 12 karakter)', 'pendek')
            ->expectsQuestion('Ulangi kata sandi', 'pendek')
            ->expectsOutputToContain('Kata sandi minimal 12 karakter.')
            ->assertFailed();

        $this->artisan('portal:create-superadmin', ['email' => 'bukan-email', '--name' => 'IT'])
            ->expectsQuestion('Kata sandi (min. 12 karakter)', 'kata-sandi-panjang')
            ->expectsQuestion('Ulangi kata sandi', 'beda-sekali-ya')
            ->expectsOutputToContain('Email harus berupa alamat email yang valid.')
            ->assertFailed();
    }

    public function test_login_error_is_localized(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->user('superadmin', ['email' => 'a@example.com']);

        $bad = Livewire::test(Login::class)->fillForm(['email' => 'a@example.com', 'password' => 'salah-salah'])
            ->call('authenticate');
        $this->assertStringContainsString('Kredensial', $bad->html());
    }

    public function test_cms_forms_render_without_raw_translation_keys(): void
    {
        $su = $this->user('superadmin');
        $this->actingAs($su);
        $path = '/'.config('portal.admin_path');

        foreach (['/documents/create', '/announcements/create', '/users', '/audit-logs'] as $p) {
            $html = $this->get($path.$p)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('#filament[-\w]*::[\w/.-]+#', strip_tags($html), $p);
            $this->assertStringNotContainsString('validation.', strip_tags($html), $p);
        }
        $this->assertStringContainsString('(wajib diisi)', $this->get($path.'/documents/create')->getContent());
    }
}
