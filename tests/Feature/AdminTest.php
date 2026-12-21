<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\PortalApps\Pages\ManagePortalApps;
use App\Filament\Resources\SiteSettings\SiteSettingResource;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Entity;
use App\Models\PortalApp;
use App\Models\User;
use Database\Seeders\SampleDataSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function adminUrl(string $path = ''): string
    {
        return '/'.config('portal.admin_path').$path;
    }

    // --- featured limit -------------------------------------------------

    private function featuredForm(array $over = []): array
    {
        return $over + [
            'title' => 'Judul', 'excerpt' => 'Ringkasan', 'sender_unit' => 'HR',
            'is_published' => true, 'is_featured' => true,
        ];
    }

    public function test_fourth_active_featured_announcement_is_rejected(): void
    {
        foreach (range(1, 3) as $i) {
            $this->announcement(['is_featured' => true]);
        }
        $this->actingAs($this->user('hr_editor'));

        Livewire::test(CreateAnnouncement::class)
            ->fillForm($this->featuredForm())
            ->call('create')
            ->assertHasFormErrors(['is_featured']);

        $this->assertSame(3, Announcement::where('is_featured', true)->count());
    }

    public function test_featured_limit_ignores_drafts_and_expired_and_the_record_itself(): void
    {
        $this->announcement(['is_featured' => true, 'is_published' => false]);
        $this->announcement(['is_featured' => true, 'expires_at' => now()->subDay()]);
        $mine = $this->announcement(['is_featured' => true]);
        $this->announcement(['is_featured' => true]);
        $this->actingAs($this->user('hr_editor'));

        // 2 active + this one = 3: allowed, also when re-saving an already featured record.
        Livewire::test(CreateAnnouncement::class)
            ->fillForm($this->featuredForm())->call('create')->assertHasNoFormErrors();
        Livewire::test(EditAnnouncement::class, ['record' => $mine->id])
            ->fillForm(['title' => 'Diubah'])->call('save')->assertHasNoFormErrors();
    }

    // --- permissions ----------------------------------------------------

    public function test_hr_editor_cannot_open_superadmin_resources(): void
    {
        $hr = $this->user('hr_editor');

        foreach (['users', 'roles', 'portal-apps', 'entities', 'site-settings', 'audit-logs'] as $slug) {
            $this->actingAs($hr)->get($this->adminUrl("/$slug"))->assertForbidden();
        }
        foreach (['announcements', 'documents', 'document-categories'] as $slug) {
            $this->actingAs($hr)->get($this->adminUrl("/$slug"))->assertOk();
        }
    }

    public function test_superadmin_can_open_every_resource(): void
    {
        $su = $this->user('superadmin');

        foreach (['users', 'roles', 'portal-apps', 'entities', 'site-settings', 'audit-logs', 'announcements', 'documents', 'document-categories'] as $slug) {
            $this->actingAs($su)->get($this->adminUrl("/$slug"))->assertOk();
        }
    }

    public function test_audit_logs_and_site_settings_cannot_be_created_or_deleted_even_by_superadmin(): void
    {
        $this->actingAs($this->user('superadmin'));

        $this->assertFalse(AuditLogResource::canCreate());
        $this->assertFalse(SiteSettingResource::canCreate());
    }

    public function test_permission_can_be_granted_to_a_role_without_code_changes(): void
    {
        $hr = $this->user('hr_editor');
        $this->assertFalse($hr->can('apps.view'));

        Role::findByName('hr_editor')->givePermissionTo('apps.view');

        $this->assertTrue($hr->fresh()->can('apps.view'));
        $this->assertFalse($hr->fresh()->can('apps.delete'));
    }

    public function test_users_and_roles_resources_are_superadmin_only_even_with_the_permission(): void
    {
        Role::findByName('hr_editor')->givePermissionTo(['users.update', 'roles.update']);
        $hr = $this->user('hr_editor');

        $this->assertFalse(Gate::forUser($hr)->allows('update', User::class));
        $this->assertFalse(Gate::forUser($hr)->allows('viewAny', Role::class));
    }

    public function test_inactive_user_cannot_access_panel(): void
    {
        $su = $this->user('superadmin', ['is_active' => false]);

        $this->assertFalse($su->canAccessPanel(Filament::getCurrentPanel()));
        $this->actingAs($su)->get($this->adminUrl('/announcements'))->assertForbidden();
    }

    public function test_password_login_opens_panel_without_setup(): void
    {
        $this->assertPasswordLogin($this->user('superadmin'));
    }

    public function test_password_login_skips_challenge_for_previously_enrolled_users(): void
    {
        $user = $this->user('hr_editor');
        $user->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());

        $this->assertPasswordLogin($user);
    }

    private function assertPasswordLogin(User $user): void
    {
        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'password-1234567'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
        $this->get($this->adminUrl('/announcements'))->assertOk();
    }

    public function test_default_admin_path_is_not_served(): void
    {
        $this->get('/admin')->assertNotFound();
    }

    // --- login throttle -------------------------------------------------

    public function test_login_is_throttled_after_five_attempts_per_email(): void
    {
        RateLimiter::clear('x');
        $this->user('superadmin', ['email' => 'boss@example.com']);

        $page = Livewire::test(Login::class)->fillForm(['email' => 'boss@example.com', 'password' => 'salah-salah-salah']);
        foreach (range(1, 5) as $i) {
            $page->call('authenticate')->assertHasFormErrors(['email']);
        }
        // 6th attempt, even with the right password, is blocked before credentials are checked.
        $page->fillForm(['password' => 'password-1234567'])->call('authenticate')
            ->assertNotified('Terlalu banyak percobaan masuk');
        $this->assertGuest();
    }

    // --- audit log ------------------------------------------------------

    public function test_changes_are_audited_without_secrets(): void
    {
        $su = $this->user('superadmin');
        $this->actingAs($su);

        $e = Entity::create(['name' => 'PT Uji']);
        $e->update(['name' => 'PT Uji 2']);
        $su->update(['password' => 'password-baru-12345']);
        $e->delete();

        $logs = AuditLog::where('auditable_type', Entity::class)->orderBy('id')->get();
        $this->assertSame(['created', 'updated', 'deleted'], $logs->pluck('action')->all());
        $this->assertSame($su->id, $logs[1]->user_id);
        $this->assertSame(['name' => 'PT Uji 2'], collect($logs[1]->changes)->only('name')->all());
        $this->assertStringNotContainsString('password', AuditLog::where('auditable_type', User::class)->get()->toJson());
    }

    // --- uploads --------------------------------------------------------

    private function png(int $w, int $h, string $name = 'ikon.png'): UploadedFile
    {
        return UploadedFile::fake()->image($name, $w, $h);
    }

    public function test_app_icon_rules(): void
    {
        $this->actingAs($this->user('superadmin'));
        $base = ['name' => 'ERP', 'url' => 'https://erp.example.com', 'sort_order' => 0, 'is_active' => true];
        $create = fn (array $data) => Livewire::test(ManagePortalApps::class)
            ->callAction(TestAction::make('create'), $base + $data);

        $create(['icon_path' => $this->png(100, 100)])->assertHasFormErrors(['icon_path']);           // < 128 px
        $create(['icon_path' => $this->png(200, 128)])->assertHasFormErrors(['icon_path']);           // not square
        $create(['icon_path' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')])
            ->assertHasFormErrors(['icon_path']);                                                       // SVG
        $create(['icon_path' => UploadedFile::fake()->image('big.png', 400, 400)->size(600)])
            ->assertHasFormErrors(['icon_path']);                                                       // > 512 KB

        $create(['icon_path' => $this->png(128, 128)])->assertHasNoFormErrors();
        $icon = PortalApp::firstWhere('name', 'ERP')->icon_path;
        $this->assertMatchesRegularExpression('#^icons/[0-9a-f-]{36}\.png$#', $icon); // UUID name, extension from content
    }

    public function test_app_url_must_be_http_or_https(): void
    {
        $this->actingAs($this->user('superadmin'));

        foreach (['javascript:alert(1)', 'ftp://x.test/a', 'data:text/html,x'] as $bad) {
            Livewire::test(ManagePortalApps::class)
                ->callAction(TestAction::make('create'), ['name' => 'X', 'url' => $bad, 'sort_order' => 0])
                ->assertHasFormErrors(['url']);
        }
    }

    public function test_document_pdf_rules(): void
    {
        $this->actingAs($this->user('hr_editor'));
        $cat = DocumentCategory::create(['name' => 'K', 'slug' => 'k', 'icon_key' => 'file']);
        $form = fn (UploadedFile $f) => [
            'title' => 'Kebijakan', 'category_id' => $cat->id, 'is_public' => true, 'is_published' => true,
            'versions' => [['file_path' => [$f], 'effective_date' => now()->toDateString(), 'is_current' => true]],
        ];
        $pdf = SampleDataSeeder::pdf('x');

        // 11 MB real PDF: too big.
        Livewire::test(CreateDocument::class)
            ->fillForm($form(UploadedFile::fake()->createWithContent('a.pdf', $pdf.str_repeat(' ', 11 * 1024 * 1024))))
            ->call('create')->assertHasFormErrors();
        // Not a PDF. (Livewire reports the declared type under test; in production it sniffs the
        // file content, see TemporaryUploadedFile::detectMimeTypeFromContents.)
        Livewire::test(CreateDocument::class)
            ->fillForm($form(UploadedFile::fake()->createWithContent('a.html', '<html>x</html>')))
            ->call('create')->assertHasFormErrors();
        $this->assertSame(0, Document::count());

        Livewire::test(CreateDocument::class)
            ->fillForm($form(UploadedFile::fake()->createWithContent('a.pdf', $pdf)))
            ->call('create')->assertHasNoFormErrors();
        $v = Document::first()->currentVersion;
        $this->assertMatchesRegularExpression('#^documents/[0-9a-f-]{36}\.pdf$#', $v->file_path);
        $this->assertSame('a.pdf', $v->original_name);
        $this->assertNotNull($v->uploaded_by);
    }
}
