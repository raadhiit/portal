<?php

namespace App\Models;

use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    use HasRoles;

    public const LAST_SUPERADMIN_MESSAGE = 'Superadmin aktif terakhir tidak bisa dinonaktifkan, dihapus, atau dicabut perannya.';

    protected static function booted(): void
    {
        // Safety net (artisan/tinker too): the portal must never lose its last active superadmin.
        static::updating(function (self $u) {
            if ($u->isDirty('is_active') && ! $u->is_active && $u->getOriginal('is_active') && $u->isLastActiveSuperadmin()) {
                throw ValidationException::withMessages(['is_active' => self::LAST_SUPERADMIN_MESSAGE]);
            }
        });
    }

    /** Overridden (not a `deleting` listener): HasRoles detaches roles in its own deleting listener first. */
    public function delete()
    {
        if ($this->isLastActiveSuperadmin()) {
            throw ValidationException::withMessages(['user' => self::LAST_SUPERADMIN_MESSAGE]);
        }

        return parent::delete();
    }

    /** True if this is an active superadmin and no other active superadmin exists. */
    public function isLastActiveSuperadmin(): bool
    {
        return $this->exists
            && $this->getOriginal('is_active')
            && $this->hasRole('superadmin')
            && ! static::role('superadmin')->where('is_active', true)->whereKeyNot($this->getKey())->exists();
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    /** Inactive users cannot log in (contract section 6). */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    public function saveAppAuthenticationRecoveryCodes(?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }
}
