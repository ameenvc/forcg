<?php

namespace App\Console\Commands\Saas;

use App\Tenancy\TenantOperations;
use Illuminate\Console\Command;

class ProcessTenantOperations extends Command
{
    protected $signature = 'tenants:process-operations {--reconcile-only : Mark abandoned operations after acquiring the node lock}';
    protected $description = 'Process dashboard provisioning and owner password actions assigned to this node';

    public function handle(TenantOperations $operations)
    {
        if (!config('tenancy.enabled')) { $this->error('Tenancy is disabled.'); return 1; }
        try {
            if ($this->option('reconcile-only')) { $this->info('Reconciled ' . $operations->reconcile() . ' operations.'); }
            else { $this->info('Processed ' . $operations->process() . ' tenant operations.'); }
        } catch (\RuntimeException $e) { $this->error('Processor unavailable; check node locking and server logs.'); return 1; }
        return 0;
    }
}
