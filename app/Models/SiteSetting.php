<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SiteSetting extends Model
{
    protected $fillable = ['site_name', 'logo_path', 'hr_contact_email', 'hr_contact_phone'];

    protected static function booted(): void
    {
        // Remove the old logo file when it is replaced or cleared.
        static::updated(function (self $s) {
            if ($s->wasChanged('logo_path') && $s->getOriginal('logo_path')) {
                Storage::disk('uploads')->delete($s->getOriginal('logo_path'));
            }
        });
    }

    /** The single settings row (created with defaults if missing). */
    public static function current(): self
    {
        return static::first() ?? static::create([
            'site_name' => 'Portal Karyawan Gandasari',
            'hr_contact_email' => 'hr@example.com',
        ]);
    }

    /** The `$site` array every view receives (contract section 5). */
    public static function view(): array
    {
        return static::current()->toView();
    }

    /** Shape the views receive (contract section 5). */
    public function toView(): array
    {
        return [
            'name' => $this->site_name,
            'logo_url' => $this->logo_path ? Storage::disk('uploads')->url($this->logo_path) : null,
            'hr_contact_email' => $this->hr_contact_email,
            'hr_contact_phone' => $this->hr_contact_phone,
        ];
    }
}
