<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class DocumentVersion extends Model
{
    protected $fillable = [
        'document_id', 'version', 'file_path', 'original_name', 'size',
        'effective_date', 'is_current', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['effective_date' => 'date', 'is_current' => 'boolean'];
    }

    protected static function booted(): void
    {
        // One current version per document: unset siblings before saving a current one.
        static::saving(function (self $v) {
            $v->size ??= Storage::disk('private')->size($v->file_path);
            $v->uploaded_by ??= auth()->id();
            if (! $v->version) {
                $v->version = (int) static::where('document_id', $v->document_id)->max('version') + 1;
            }
            if ($v->is_current) {
                static::where('document_id', $v->document_id)
                    ->where('id', '!=', $v->id ?? 0)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }
        });
        static::deleted(fn (self $v) => Storage::disk('private')->delete($v->file_path));
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopeCurrent(Builder $q): void
    {
        $q->where('is_current', true);
    }
}
