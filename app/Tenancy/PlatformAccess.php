<?php

namespace App\Tenancy;

use App\SuperAdmin;
use Illuminate\Support\Facades\DB;

class PlatformAccess
{
    public static function roles()
    {
        return [
            // Owner (*) is the only role with tenants.delete; it is deliberately not part of operator.
            'owner' => ['*'],
            'operator' => ['tenants.view', 'tenants.check', 'tenants.create', 'tenants.modules', 'tenants.update', 'tenants.suspend', 'tenants.provision', 'tenants.password', 'dns.read', 'dns.apply'],
            'support' => ['tenants.view', 'tenants.check', 'tenants.password'],
            'billing' => ['tenants.view', 'tenants.plan'],
            'read_only' => ['tenants.view'],
        ];
    }

    public static function allows(SuperAdmin $admin, $permission)
    {
        if (!$admin->platform_enabled) { return false; }
        $permissions = self::roles()[$admin->platform_role] ?? [];
        return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
    }

    public static function audit($event, $subjectId = null, array $details = [])
    {
        DB::connection(config('tenancy.central_connection'))->table('saas_security_events')->insert([
            'actor_id' => auth('superadmin')->id(), 'subject_id' => $subjectId, 'event' => $event,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
            'details' => json_encode($details), 'created_at' => now(),
        ]);
    }
}
