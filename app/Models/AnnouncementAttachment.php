<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AnnouncementAttachment extends Model
{
    protected $fillable = ['announcement_id', 'path', 'original_name', 'mime', 'size'];

    protected static function booted(): void
    {
        // mime/size come from the stored file's content, never from the client.
        static::saving(function (self $a) {
            $disk = Storage::disk('private');
            $a->mime ??= $disk->mimeType($a->path);
            $a->size ??= $disk->size($a->path);
        });
        static::deleted(fn (self $a) => Storage::disk('private')->delete($a->path));
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }
}
