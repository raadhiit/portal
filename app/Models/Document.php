<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Document extends Model
{
    protected $fillable = ['type', 'category_id', 'title', 'entity_id', 'is_public', 'is_published'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        // DB cascade would orphan the PDFs; delete versions through Eloquent so files go too.
        static::deleting(fn (self $d) => $d->versions->each->delete());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'category_id');
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(DocumentVersion::class)->where('is_current', true);
    }

    public function scopePublished(Builder $q): void
    {
        $q->where('is_published', true);
    }

    public function scopePublic(Builder $q): void
    {
        $q->where('is_public', true);
    }

    /** What the public site may show: published, public, HR policy, with a current version. */
    public function scopeVisible(Builder $q): void
    {
        $q->published()->public()->where('type', 'hr_policy')->whereHas('currentVersion');
    }
}
