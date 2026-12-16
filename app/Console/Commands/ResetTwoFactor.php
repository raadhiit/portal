<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;

class ResetTwoFactor extends Command
{
    protected $signature = 'portal:reset-2fa {email : Email of the user} {--force : Skip confirmation}';

    protected $description = 'Remove a user\'s 2FA secret and recovery codes; they must set up 2FA again at next login.';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Pengguna tidak ditemukan.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm("Reset 2FA untuk {$user->email}? Verifikasi identitas orangnya dulu.")) {
            return self::FAILURE;
        }

        // Plain query: this must not depend on model events (and the audit entry is explicit below).
        User::whereKey($user->id)->update(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null]);
        AuditLog::create([
            'action' => 'updated', 'auditable_type' => User::class, 'auditable_id' => $user->id,
            'changes' => ['two_factor' => 'reset via artisan'], 'created_at' => now(),
        ]);

        $this->info("2FA {$user->email} direset. Pengguna diminta set-up ulang saat login berikutnya.");

        return self::SUCCESS;
    }
}
