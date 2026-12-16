<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\DB;

/**
 * Read-only view of workspace setup progress, derived only from recorded stages.
 * Never exposes operation credentials.
 */
class TenantSetupProgress
{
    /** Recorded provisioning_step values in order, after the queued start. */
    const STAGES = ['database_creating', 'database_created', 'schema_initializing', 'schema_ready', 'owner_initializing', 'owner_ready', 'complete'];

    const LABELS = [
        'queued' => 'Setup queued',
        'starting' => 'Starting setup',
        'database_creating' => 'Creating database',
        'database_created' => 'Database created',
        'schema_initializing' => 'Preparing tables',
        'schema_ready' => 'Tables ready',
        'owner_initializing' => 'Creating owner account',
        'owner_ready' => 'Owner account ready',
        'complete' => 'Setup complete',
    ];

    public static function max()
    {
        return count(self::STAGES);
    }

    /** Latest provision operation per tenant, without credential columns. */
    public static function latestProvisionOperations($tenantIds)
    {
        $table = DB::connection(config('tenancy.central_connection'))->table('saas_operations');
        $latest = DB::connection(config('tenancy.central_connection'))->table('saas_operations')
            ->selectRaw('MAX(id)')->where('type', 'provision')->whereIn('tenant_id', $tenantIds)->groupBy('tenant_id');
        return $table->select('id', 'tenant_id', 'status', 'step')->whereIn('id', $latest)->get()->keyBy('tenant_id');
    }

    public static function latestProvisionOperation($tenantId)
    {
        return DB::connection(config('tenancy.central_connection'))->table('saas_operations')
            ->select('id', 'tenant_id', 'status', 'step')->where('tenant_id', $tenantId)->where('type', 'provision')
            ->orderByDesc('id')->first();
    }

    /**
     * state: idle | queued | running | failed.
     * progress: number of recorded stages reached (0 = queued, max = complete).
     */
    public static function describe($tenant, $operation)
    {
        $status = $tenant->status;
        $opStatus = $operation ? $operation->status : null;
        $stage = null;
        foreach ([$tenant->provisioning_step, $operation ? $operation->step : null] as $candidate) {
            if ($candidate && in_array($candidate, self::STAGES, true)) { $stage = $candidate; break; }
        }
        $state = 'idle';
        if ($status === 'failed' && !$tenant->provisioned_at) {
            $state = 'failed';
        } elseif (in_array($status, ['pending', 'provisioning'], true) && !$tenant->provisioned_at) {
            if ($status === 'provisioning' || $opStatus === 'running') {
                $state = 'running';
            } elseif ($status === 'pending' && $opStatus === 'queued') {
                $state = 'queued';
            }
        }
        if ($state === 'queued' || ($state === 'running' && !$stage)) {
            $key = $state === 'queued' ? 'queued' : 'starting';
            $progress = 0;
        } else {
            $key = $stage ?: ($state === 'failed' ? null : 'starting');
            $progress = $stage ? array_search($stage, self::STAGES, true) + 1 : 0;
        }
        if ($status === 'active' && $tenant->provisioned_at) { $key = 'complete'; $progress = self::max(); }
        return [
            'state' => $state,
            'status' => $status,
            'stage' => $key,
            'label' => $key && isset(self::LABELS[$key]) ? self::LABELS[$key] : 'Setup stopped',
            'progress' => (int) $progress,
            'max' => self::max(),
            // Keep checking while setup is queued or running.
            'watch' => in_array($state, ['queued', 'running'], true),
        ];
    }
}
