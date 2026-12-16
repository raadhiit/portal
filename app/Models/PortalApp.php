<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PortalApp extends Model
{
    protected $table = 'apps';

    protected $fillable = ['name', 'url', 'description', 'icon_path', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Remove the old icon file when it is replaced or the app is deleted.
        static::updated(function (self $a) {
            if ($a->wasChanged('icon_path') && $a->getOriginal('icon_path')) {
                Storage::disk('uploads')->delete($a->getOriginal('icon_path'));
            }
        });
        static::deleted(fn (self $a) => $a->icon_path && Storage::disk('uploads')->delete($a->icon_path));
    }

    public function scopeActive(Builder $q): void
    {
        $q->where('is_active', true);
    }

    public function iconUrl(): ?string
    {
        return $this->icon_path ? Storage::disk('uploads')->url($this->icon_path) : null;
    }

    /** First letter of at most the first 2 words of the name. */
    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))
            ->take(2)
            ->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))
            ->implode('');
    }
}
