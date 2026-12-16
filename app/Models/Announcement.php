<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Announcement extends Model
{
    protected $fillable = [
        'title', 'excerpt', 'body', 'sender_unit', 'entity_id',
        'published_at', 'expires_at', 'is_published', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn (self $a) => $a->attachments->each->delete());
    }

    /** Carousel slots in use: featured, published and not expired (contract: max 3). */
    public static function activeFeaturedCount(?int $exceptId = null): int
    {
        return static::where('is_featured', true)->where('is_published', true)->notExpired()
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->count();
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(AnnouncementAttachment::class);
    }

    /** Published flag set and publish date reached (null date = immediately). */
    public function scopePublished(Builder $q): void
    {
        $q->where('is_published', true)
            ->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeNotExpired(Builder $q): void
    {
        $q->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Shape the views receive (contract section 5). */
    public function card(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'date' => $this->published_at ?? $this->created_at,
            'sender_unit' => $this->sender_unit,
            'entity' => $this->entity?->name,
            'url' => route('announcements.show', ['id' => $this->id, 'slug' => Str::slug($this->title) ?: 'pengumuman']),
        ];
    }
}
