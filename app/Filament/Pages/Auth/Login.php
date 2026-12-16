<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Filament throttles login per IP only; contract section 6 asks for 5/minute per IP+email.
 */
class Login extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        $key = 'admin-login:'.sha1(strtolower((string) ($this->data['email'] ?? '')).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            Notification::make()
                ->title('Terlalu banyak percobaan masuk')
                ->body('Coba lagi dalam '.RateLimiter::availableIn($key).' detik.')
                ->danger()->send();

            return null;
        }
        RateLimiter::hit($key, 60);

        return parent::authenticate();
    }
}
