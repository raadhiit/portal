<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentCategory extends Model
{
    public const ICONS = ['sun', 'clock', 'heart', 'plane', 'shield', 'file'];

    protected $fillable = ['name', 'slug', 'icon_key', 'sort_order'];

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'category_id');
    }
}
