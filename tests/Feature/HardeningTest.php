<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PortalApp;
use App\Models\SiteSetting;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    public function test_replacing_or_deleting_an_app_icon_removes_the_old_file(): void
    {
        $up = Storage::disk('uploads');
        $up->put('icons/a.png', 'x');
        $up->put('icons/b.png', 'x');
        $app = PortalApp::create(['name' => 'ERP', 'url' => 'https://e.test', 'icon_path' => 'icons/a.png']);

        $app->update(['name' => 'ERP 2']);
        $up->assertExists('icons/a.png'); // unrelated edit keeps the icon

        $app->update(['icon_path' => 'icons/b.png']);
        $up->assertMissing('icons/a.png');
        $up->assertExists('icons/b.png');

        $app->delete();
        $up->assertMissing('icons/b.png');
    }

    public function test_replacing_the_logo_removes_the_old_file(): void
    {
        $up = Storage::disk('uploads');
        $up->put('logo/a.png', 'x');
        $up->put('logo/b.png', 'x');
        $s = SiteSetting::current();
        $s->update(['logo_path' => 'logo/a.png']);

        $s->update(['logo_path' => 'logo/b.png']);
        $up->assertMissing('logo/a.png');

        $s->update(['logo_path' => null]);
        $up->assertMissing('logo/b.png');
    }

    public function test_the_last_active_superadmin_cannot_be_deactivated_or_deleted(): void
    {
        $only = $this->user('superadmin');

        $this->assertThrows(fn () => $only->update(['is_active' => false]), ValidationException::class);
        $this->assertThrows(fn () => $only->delete(), ValidationException::class);
        $this->assertTrue($only->fresh()->is_active);
        $this->assertTrue($only->isLastActiveSuperadmin());
    }

    public function test_a_superadmin_can_be_removed_when_another_active_one_exists(): void
    {
        $a = $this->user('superadmin');
        $b = $this->user('superadmin');

        $a->update(['is_active' => false]);
        $this->assertFalse($a->fresh()->is_active);
        // now $b is the last one
        $this->assertThrows(fn () => $b->update(['is_active' => false]), ValidationException::class);
        // an inactive superadmin does not count, and can be deleted
        $a->delete();
        $this->assertNull(User::find($a->id));
    }

    public function test_inactive_superadmin_does_not_count_as_a_replacement(): void
    {
        $this->user('superadmin', ['is_active' => false]);
        $active = $this->user('superadmin');

        $this->assertThrows(fn () => $active->delete(), ValidationException::class);
    }

    public function test_other_users_are_unaffected_by_the_last_superadmin_guard(): void
    {
        $this->user('superadmin');
        $hr = $this->user('hr_editor');

        $hr->update(['is_active' => false]);
        $hr->delete();

        $this->assertNull(User::find($hr->id));
    }

    public function test_reset_2fa_clears_secret_and_recovery_codes_and_is_audited(): void
    {
        $u = $this->user('hr_editor');
        $u->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        $u->saveAppAuthenticationRecoveryCodes(['aaaa-bbbb']);

        $this->artisan('portal:reset-2fa', ['email' => $u->email, '--force' => true])->assertSuccessful();

        $u = $u->fresh();
        $this->assertNull($u->app_authentication_secret);
        $this->assertNull($u->app_authentication_recovery_codes);
        $this->assertTrue(AuditLog::where('auditable_id', $u->id)->where('auditable_type', User::class)
            ->get()->contains(fn ($l) => ($l->changes['two_factor'] ?? null) === 'reset via artisan'));
    }

    public function test_reset_2fa_asks_for_confirmation_and_rejects_unknown_users(): void
    {
        $u = $this->user('hr_editor');
        $u->saveAppAuthenticationSecret('SECRET');

        $this->artisan('portal:reset-2fa', ['email' => $u->email])->expectsConfirmation(
            "Reset 2FA untuk {$u->email}? Verifikasi identitas orangnya dulu.", 'no'
        )->assertFailed();
        $this->assertNotNull($u->fresh()->app_authentication_secret);

        $this->artisan('portal:reset-2fa', ['email' => 'nobody@example.com', '--force' => true])->assertFailed();
    }
}
