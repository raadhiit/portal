<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\SiteSetting;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'production';
        config(['portal.local_superadmin_password' => 'password']);
    }

    public function test_clean_install_skips_samples_and_local_credentials(): void
    {
        app(DatabaseSeeder::class)->run();
        foreach (['users', 'apps', 'entities', 'employees', 'documents', 'document_categories', 'announcements'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertSame('', SiteSetting::sole()->hr_contact_email);
        $this->expectException(RuntimeException::class);
        app(SampleDataSeeder::class)->run();
    }

    public function test_repeated_import_preserves_admin_changes(): void
    {
        Storage::disk('private')->put('employees.csv', "nama,email\nAyu,ayu@example.org\nAyu,AYU@example.org\n");
        Storage::disk('private')->put('portal.json', json_encode([
            'entities' => ['PT A'], 'categories' => [['name' => 'Cuti']],
            'apps' => [['name' => 'Mail', 'url' => 'https://mail.example.org']],
        ]));
        app(DatabaseSeeder::class)->run();
        Employee::sole()->update(['nama' => 'Ayu Baru']);
        SiteSetting::sole()->update(['hr_contact_email' => 'hr@example.org']);
        Role::findByName('hr_editor')->givePermissionTo('employees.view');
        app(DatabaseSeeder::class)->run();
        $this->assertTrue(Role::findByName('hr_editor')->hasPermissionTo('employees.view'));
        $this->assertSame('Ayu Baru', Employee::sole()->nama);
        $this->assertSame('hr@example.org', SiteSetting::sole()->hr_contact_email);
        foreach (['entities', 'document_categories', 'apps'] as $table) {
            $this->assertDatabaseCount($table, 1);
        }
    }

    public function test_bad_csv_rolls_back_import(): void
    {
        Storage::disk('private')->put('employees.csv', "nama,email\nAyu,ayu@example.org\nBudi,invalid\n");
        try {
            app(DatabaseSeeder::class)->run();
            $this->fail('Expected the invalid email to stop the import.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('baris 3', $e->getMessage());
        }
        $this->assertDatabaseCount('employees', 0);
    }
}
