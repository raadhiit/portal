<?php

namespace Tests\Feature;

use App\Models\AnnouncementAttachment;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileAccessTest extends TestCase
{
    public function test_public_current_document_streams_inline_with_nosniff(): void
    {
        $v = $this->document()->currentVersion;

        $r = $this->get(route('files.document', $v))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('inline', $r->headers->get('Content-Disposition'));
    }

    public function test_non_public_document_is_404(): void
    {
        $v = $this->document(['is_public' => false])->currentVersion;

        $this->get(route('files.document', $v))->assertNotFound();
    }

    public function test_unpublished_document_is_404(): void
    {
        $v = $this->document(['is_published' => false])->currentVersion;

        $this->get(route('files.document', $v))->assertNotFound();
    }

    public function test_old_version_is_404_after_a_new_one_becomes_current(): void
    {
        $doc = $this->document();
        $old = $doc->currentVersion;
        $new = $this->version($doc, true);

        $this->assertFalse($old->fresh()->is_current);
        $this->assertSame(1, $doc->versions()->current()->count());
        $this->get(route('files.document', $old))->assertNotFound();
        $this->get(route('files.document', $new))->assertOk();
    }

    public function test_sop_document_is_404_in_v1(): void
    {
        $v = $this->document(['type' => 'sop'])->currentVersion;

        $this->get(route('files.document', $v))->assertNotFound();
    }

    public function test_missing_file_on_disk_is_404_and_unknown_id_is_404(): void
    {
        $v = $this->document()->currentVersion;
        Storage::disk('private')->delete($v->file_path);

        $this->get(route('files.document', $v))->assertNotFound();
        $this->get('/berkas/dokumen/99999')->assertNotFound();
        $this->get('/berkas/lampiran/99999')->assertNotFound();
    }

    public function test_private_storage_is_not_reachable_by_url(): void
    {
        $v = $this->document()->currentVersion;

        $this->get('/storage/'.$v->file_path)->assertNotFound();
        $this->get('/'.$v->file_path)->assertNotFound();
    }

    public function test_attachment_follows_the_announcement_visibility(): void
    {
        Storage::disk('private')->put('attachments/a.pdf', '%PDF-1.4 test');
        $ok = $this->announcement();
        $draft = $this->announcement(['is_published' => false]);
        $make = fn ($a) => AnnouncementAttachment::create([
            'announcement_id' => $a->id, 'path' => 'attachments/a.pdf', 'original_name' => 'a.pdf',
        ]);

        $att = $make($ok);
        $this->assertSame('application/pdf', $att->mime); // detected from content, not client input
        $this->get(route('files.attachment', $att))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('files.attachment', $make($draft)))->assertNotFound();
    }

    public function test_deleting_a_document_removes_its_files(): void
    {
        $doc = $this->document();
        $path = $doc->currentVersion->file_path;

        $doc->delete();

        Storage::disk('private')->assertMissing($path);
    }
}
