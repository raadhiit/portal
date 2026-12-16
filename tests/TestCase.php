<?php

namespace Tests;

use App\Models\Announcement;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\DocumentVersion;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Fallback views so controller tests do not depend on the FE worktree's templates.
        view()->addLocation(base_path('tests/stubs/views'));

        Storage::fake('private');
        Storage::fake('uploads');
        $this->seed(RolePermissionSeeder::class);
    }

    protected function user(string $role, array $attrs = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attrs + [
            'name' => "User $n", 'email' => "user$n@example.com", 'password' => 'password-1234567', 'is_active' => true,
        ])->assignRole($role);
    }

    protected function announcement(array $attrs = []): Announcement
    {
        return Announcement::create($attrs + [
            'title' => 'Judul '.uniqid(), 'excerpt' => 'Ringkasan', 'sender_unit' => 'HR',
            'published_at' => now()->subDay(), 'is_published' => true, 'is_featured' => false,
        ]);
    }

    /** A document with one current version whose PDF exists on the private disk. */
    protected function document(array $attrs = [], bool $current = true): Document
    {
        $cat = DocumentCategory::first() ?? DocumentCategory::create(['name' => 'Cuti & Izin', 'slug' => 'cuti-izin', 'icon_key' => 'sun']);
        $doc = Document::create($attrs + [
            'title' => 'Dokumen '.uniqid(), 'category_id' => $cat->id, 'is_public' => true, 'is_published' => true,
        ]);
        $this->version($doc, $current);

        return $doc;
    }

    protected function version(Document $doc, bool $current): DocumentVersion
    {
        $path = 'documents/'.uniqid().'.pdf';
        Storage::disk('private')->put($path, SampleDataSeeder::pdf('test'));

        return DocumentVersion::create([
            'document_id' => $doc->id, 'file_path' => $path, 'original_name' => 'kebijakan.pdf',
            'effective_date' => now()->toDateString(), 'is_current' => $current,
        ]);
    }
}
