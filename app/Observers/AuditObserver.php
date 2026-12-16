<?php

namespace App\Observers;

use App\Http\Controllers\HomeController;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AuditObserver
{
    /** Never write secrets into the audit trail. */
    private const HIDDEN = ['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'];

    public function created(Model $m): void
    {
        $this->log('created', $m, $m->getAttributes());
    }

    public function updated(Model $m): void
    {
        $this->log('updated', $m, $m->getChanges());
    }

    public function deleted(Model $m): void
    {
        $this->log('deleted', $m, []);
    }

    private function log(string $action, Model $m, array $changes): void
    {
        // Any content change invalidates the cached Home page (contract section 7).
        Cache::forget(HomeController::CACHE_KEY);

        $changes = array_diff_key($changes, array_flip(self::HIDDEN));
        if ($action === 'updated' && array_diff_key($changes, ['updated_at' => 1]) === []) {
            return; // e.g. remember_token refresh on login
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => $m->getMorphClass(),
            'auditable_id' => $m->getKey(),
            'changes' => $changes,
            'ip' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
