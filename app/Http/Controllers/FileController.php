<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Streams private files after checking visibility flags (contract section 7). */
class FileController extends Controller
{
    public function document(DocumentVersion $version)
    {
        abort_unless(
            $version->is_current && Document::visible()->whereKey($version->document_id)->exists(),
            404,
        );

        return $this->stream($version->file_path, $version->original_name, 'application/pdf');
    }

    public function attachment(AnnouncementAttachment $attachment)
    {
        abort_unless(Announcement::published()->whereKey($attachment->announcement_id)->exists(), 404);

        return $this->stream($attachment->path, $attachment->original_name, $attachment->mime);
    }

    private function stream(string $path, string $name, string $mime): Response
    {
        $disk = Storage::disk('private');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $name, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
