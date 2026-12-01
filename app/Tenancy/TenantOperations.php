<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TenantOperations
{
    private function table()
    {
        return DB::connection(config('tenancy.central_connection'))->table('saas_operations');
    }

    public function enqueue(Tenant $tenant, $type, $password = null)
    {
        if (!in_array($type, ['provision', 'reset_password', 'sync_dns', 'check_readiness'], true) || (!in_array($type, ['sync_dns', 'check_readiness'], true) && strlen((string) $password) < 12)) {
            throw new RuntimeException('Invalid tenant operation.');
        }
        $hash = in_array($type, ['sync_dns', 'check_readiness'], true) ? null : Hash::make($password);
        return DB::connection(config('tenancy.central_connection'))->transaction(function () use ($tenant, $type, $hash) {
            $tenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
            $allowed = $type === 'check_readiness' || ($type === 'provision' ? !$tenant->provisioned_at && in_array($tenant->status, ['pending', 'failed'], true)
                : $tenant->provisioned_at && in_array($tenant->status, ['active', 'suspended'], true));
            if (!$allowed || $this->table()->where('tenant_id', $tenant->id)->whereIn('status', ['queued', 'running'])->exists()) {
                throw ValidationException::withMessages(['operation' => 'This workspace is not ready for this action or already has an action in progress.']);
            }
            if ($type === 'sync_dns') {
                try { app(CloudflareDns::class)->markQueued($tenant); }
                catch (DnsException $e) { throw ValidationException::withMessages(['operation' => $e->getMessage()]); }
            }
            $id = $this->table()->insertGetId([
                'tenant_id' => $tenant->id, 'actor_id' => Auth::guard('superadmin')->id(),
                'hosting_node' => Hosting::nodeId($tenant), 'type' => $type, 'password_hash' => $hash,
                'status' => 'queued', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($type === 'check_readiness') { app(TenantReadiness::class)->queued($tenant, $id); }
            app(TenantManager::class)->audit($tenant, $type . '_requested', ['operation_id' => $id]);
            return $id;
        });
    }

    public function cancel(Tenant $tenant, $id)
    {
        return DB::connection(config('tenancy.central_connection'))->transaction(function () use ($tenant, $id) {
            $tenant = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
            $operation = $this->table()->where('id', $id)->where('tenant_id', $tenant->id)->first();
            $changed = $this->table()->where('id', $id)->where('tenant_id', $tenant->id)->where('status', 'queued')
                ->update(['status' => 'cancelled', 'password_hash' => null, 'finished_at' => now(), 'updated_at' => now()]);
            if (!$changed) { throw ValidationException::withMessages(['operation' => 'Only a queued action can be cancelled. Refresh to check its current status.']); }
            if ($operation && $operation->type === 'sync_dns') {
                DB::connection(config('tenancy.central_connection'))->table('saas_dns_records')->where('tenant_id', $tenant->id)->where('status', 'queued')
                    ->update(['status' => 'cancelled', 'message' => 'Queued DNS action cancelled.', 'checked_at' => now(), 'updated_at' => now()]);
            }
            if ($operation && $operation->type === 'check_readiness') { app(TenantReadiness::class)->finishPending($tenant, $id, 'cancelled'); }
            app(TenantManager::class)->audit($tenant, 'operation_cancelled', ['operation_id' => (int) $id]);
        });
    }

    public function reconcile()
    {
        return app(NodeOperationLock::class)->run(function () {
            $operations = $this->table()->where('hosting_node', config('tenancy.node_id'))->where('status', 'running')->get();
            foreach ($operations as $operation) {
                DB::connection(config('tenancy.central_connection'))->transaction(function () use ($operation) {
                    $tenant = Tenant::where('id', $operation->tenant_id)->lockForUpdate()->first();
                    $complete = $operation->type === 'provision' && $tenant && Hosting::isLocal($tenant) && $tenant->provisioning_step === 'complete' && $tenant->provisioned_at;
                    $this->table()->where('id', $operation->id)->where('status', 'running')->update([
                        'status' => $complete ? 'succeeded' : 'interrupted', 'password_hash' => null, 'finished_at' => now(), 'updated_at' => now(),
                    ]);
                    if ($tenant) {
                        app(TenantReadiness::class)->finishPending($tenant, $operation->id, 'interrupted');
                        if (!$complete && $operation->type === 'provision' && $tenant->status === 'provisioning' && Hosting::isLocal($tenant)) { $tenant->update(['status' => 'failed']); }
                        app(TenantManager::class)->audit($tenant, $complete ? 'provision_reconciled' : 'operation_interrupted', ['operation_id' => $operation->id]);
                    }
                });
            }
            $orphans = Tenant::hostedLocally()->where('status', 'provisioning')->whereNull('provisioned_at')->get();
            foreach ($orphans as $tenant) {
                $tenant->update(['status' => 'failed']);
                app(TenantManager::class)->audit($tenant, 'setup_interrupted');
            }
            return count($operations) + count($orphans);
        });
    }

    public function process($limit = 10)
    {
        return app(NodeOperationLock::class)->run(function () use ($limit) {
            $this->reconcile();
            return $this->processClaimed($limit);
        });
    }

    private function processClaimed($limit)
    {
        $ids = $this->table()->where('hosting_node', config('tenancy.node_id'))->where('status', 'queued')
            ->orderBy('id')->limit($limit)->pluck('id');
        foreach ($ids as $id) {
            if (!$this->table()->where('id', $id)->where('status', 'queued')->update([
                'status' => 'running', 'step' => 'starting', 'heartbeat_at' => now(), 'started_at' => now(), 'updated_at' => now(),
            ])) { continue; }
            app(NodeOperationLock::class)->assertHeld();
            $operation = $this->table()->where('id', $id)->first();
            $context = app(TenantContext::class);
            $status = 'failed';
            unset($tenant);
            try {
                $tenant = Tenant::findOrFail($operation->tenant_id);
                Hosting::assertLocal($tenant);
                $this->table()->where('id', $id)->update(['step' => $operation->type, 'heartbeat_at' => now()]);
                if ($operation->type === 'provision') {
                    app(TenantProvisioner::class)->provision($tenant, $operation->password_hash);
                    // DNS failures leave the successfully provisioned database and owner intact.
                    try {
                        $dns = app(CloudflareDns::class);
                        if ($dns->automatic()) { $dns->sync($tenant->fresh()); }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Automatic DNS requires review', ['tenant_id' => $tenant->id, 'exception_type' => get_class($e)]);
                    }
                } elseif ($operation->type === 'sync_dns') {
                    if (!$tenant->provisioned_at || !in_array($tenant->status, ['active', 'suspended'], true)) { throw new DnsException('Workspace is not provisioned.'); }
                    if (!app(CloudflareDns::class)->sync($tenant)) { throw new DnsException('DNS setup requires review.'); }
                } elseif ($operation->type === 'check_readiness') {
                    if (!app(TenantReadiness::class)->check($tenant, $id)) { throw new RuntimeException('Readiness checks did not pass.'); }
                } elseif ($operation->type === 'reset_password') {
                    if (!$tenant->provisioned_at || !in_array($tenant->status, ['active', 'suspended'], true)) {
                        throw new RuntimeException('Workspace is not provisioned.');
                    }
                    $context->activate($tenant, true);
                    DB::connection('tenant')->transaction(function () use ($tenant, $operation) {
                        // Change only the registered owner; never target another client or platform account.
                        foreach (['users', 'admins'] as $table) {
                            $query = DB::connection('tenant')->table($table)->where('email', $tenant->owner_email);
                            if ($query->count() !== 1) { throw new RuntimeException('Owner account requires operator review.'); }
                            $query->update(['password' => $operation->password_hash, 'remember_token' => Str::random(60)]);
                        }
                    });
                } else { throw new RuntimeException('Unknown tenant operation.'); }
                if (in_array($operation->type, ['provision', 'sync_dns'], true) && config('tenancy.readiness.automatic')) {
                    try { app(TenantReadiness::class)->check($tenant->fresh(), $id); }
                    catch (\Throwable $e) {
                        app(TenantReadiness::class)->finishPending($tenant, $id, 'failed');
                        \Illuminate\Support\Facades\Log::warning('Automatic readiness requires review', ['tenant_id' => $tenant->id, 'exception_type' => get_class($e)]);
                    }
                }
                $status = 'succeeded';
            } catch (\Throwable $e) {
                if (isset($tenant)) { app(TenantReadiness::class)->finishPending($tenant, $id, 'failed'); }
                if ($operation->type === 'sync_dns' && isset($tenant)) {
                    app(CloudflareDns::class)->failPending($tenant);
                }
                // No SQL, credential material, or customer data is copied into the dashboard/logs.
                \Illuminate\Support\Facades\Log::warning('Tenant operation requires review', ['operation_id' => $id, 'exception_type' => get_class($e)]);
            } finally {
                $context->end();
                app(NodeOperationLock::class)->assertHeld();
                $this->table()->where('id', $id)->update([
                    'status' => $status, 'step' => $status === 'succeeded' ? 'complete' : $this->table()->where('id', $id)->value('step'), 'heartbeat_at' => now(), 'password_hash' => null, 'finished_at' => now(), 'updated_at' => now(),
                ]);
                DB::connection(config('tenancy.central_connection'))->table('saas_events')->insert([
                    'tenant_id' => $operation->tenant_id, 'actor_id' => $operation->actor_id,
                    'event' => $operation->type . '_' . $status, 'details' => json_encode(['operation_id' => $id]), 'created_at' => now(),
                ]);
            }
        }
        return count($ids);
    }
}
