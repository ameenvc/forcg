<?php

namespace App\Console\Commands\Saas;

use App\Tenancy\Tenant;
use App\Tenancy\TenantOperations;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class CheckTenantReadiness extends Command
{
    protected $signature = 'tenants:check-readiness {--tenant=} {--all}';
    protected $description = 'Queue public readiness checks for active provisioned tenants on this node';

    public function handle(TenantOperations $operations)
    {
        if (!config('tenancy.enabled')) { $this->error('Tenancy is disabled.'); return 1; }
        if ((bool) $this->option('tenant') === (bool) $this->option('all')) { $this->error('Choose exactly one of --tenant=slug or --all.'); return 1; }
        $tenants = Tenant::hostedLocally()->where('status', 'active')->whereNotNull('provisioned_at')
            ->when($this->option('tenant'), function ($query) { $query->where('slug', $this->option('tenant')); })->get();
        if ($tenants->isEmpty()) { $this->error('No eligible tenants matched on this node.'); return 1; }
        $queued = 0;
        foreach ($tenants as $tenant) {
            try { $operations->enqueue($tenant, 'check_readiness'); $queued++; }
            catch (ValidationException $e) { $this->line($tenant->slug . ': skipped (another operation is queued or running).'); }
        }
        $this->info('Queued ' . $queued . ' readiness checks. Run tenants:process-operations on this node to collect results.');
        return 0;
    }
}
