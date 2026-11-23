<?php

namespace App\Console\Commands\Saas;

use App\SuperAdmin;
use App\Tenancy\PlatformAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RecoverPlatformAdmin extends Command
{
    protected $signature = 'saas:recover-admin {email}';
    protected $description = 'Recover an enabled platform account using trusted server access; resets password, MFA and sessions';

    public function handle()
    {
        if (!config('tenancy.enabled')) { $this->error('Tenancy is disabled.'); return 1; }
        $admin = SuperAdmin::where('email', $this->argument('email'))->firstOrFail();
        if (!$admin->platform_enabled) { $this->error('An owner must enable this account first.'); return 1; }
        if (!$this->confirm('Reset password and MFA, and revoke sessions for ' . $admin->email . '?')) { return 1; }
        $password = $this->secret('New password (at least 12 characters)');
        if (strlen((string) $password) < 12) { $this->error('Password is too short.'); return 1; }
        DB::connection(config('tenancy.central_connection'))->transaction(function () use ($admin, $password) {
            $admin = SuperAdmin::where('id', $admin->id)->lockForUpdate()->firstOrFail();
            $admin->forceFill(['password' => Hash::make($password), 'mfa_secret' => null, 'mfa_confirmed_at' => null,
                'mfa_recovery_hashes' => null, 'mfa_last_counter' => null, 'security_version' => $admin->security_version + 1,
                'remember_token' => \Illuminate\Support\Str::random(60)])->save();
            PlatformAccess::audit('administrator_recovered_via_console', $admin->id);
        });
        $this->info('Account recovered. Its role is unchanged. The administrator must sign in and enroll in MFA again.');
        return 0;
    }
}
