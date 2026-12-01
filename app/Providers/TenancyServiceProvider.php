<?php

namespace App\Providers;

use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class TenancyServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(TenantContext::class);
        $this->app->singleton(\App\Tenancy\NodeOperationLock::class);
        if (config('tenancy.enabled')) {
            $this->app->make(TenantContext::class)->configureCentral();
            config(['elfinder.route.middleware' => ['web', 'tenant.application', 'auth:web,admin']]);
        }
    }

    public function boot()
    {
        if (!config('tenancy.enabled')) {
            return;
        }
        $this->app['events']->listen(\Illuminate\Console\Events\CommandStarting::class, function ($event) {
            if (in_array($event->command, config('tenancy.tenant_commands'), true)
                && !app(TenantContext::class)->tenant) {
                throw new RuntimeException('Run company tasks with tenants:run and an explicit tenant selection.');
            }
            $tenant = app(TenantContext::class)->tenant;
            if ($tenant && in_array($event->command, config('tenancy.tenant_commands'), true)) {
                $required = \App\Tenancy\TenantModules::commandModules($event->command);
                if (!\App\Tenancy\TenantModules::allows($tenant, $required)) { throw new RuntimeException('The command module is disabled for this tenant.'); }
                config(['tenancy.active_module_keys' => $required]);
            }
        });
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            if (!app(TenantContext::class)->tenant) { return; }
            foreach ($view->getData() as $name => $value) {
                if (is_object($value) && isset($value->riskmanagement) && isset($value->auditmanagement)) {
                    $view->with($name, \App\Tenancy\TenantModules::mask($value));
                }
            }
        });
        \App\ModenaDisable::retrieved(function ($model) {
            $masked = \App\Tenancy\TenantModules::mask($model);
            if ($masked !== $model) { $model->setRawAttributes($masked->getAttributes(), true); }
        });
        \App\Tenancy\Hosting::nodes();
        // Shared transport, tenant context restored before queued models are deserialized.
        config([
            'queue.connections.database.connection' => config('tenancy.central_connection'),
            'queue.failed.database' => config('tenancy.central_connection'),
            'queue.connections.database.queue' => 'tenants-' . config('tenancy.node_id'),
        ]);
        Queue::createPayloadUsing(function ($connection, $queue, $payload) {
            $tenant = app(TenantContext::class)->tenant;
            $route = !app()->runningInConsole() && app()->bound('request') ? request()->route() : null;
            $modules = $route ? \App\Tenancy\TenantModules::forRoute($route, request())
                : config('tenancy.active_module_keys', null);
            if (!$modules) { $modules = \App\Tenancy\TenantModules::forJob($payload['displayName'] ?? ''); }
            return ['tenant_modules' => $modules, 'tenant_id' => $tenant ? $tenant->id : null,
                'hosting_node' => $tenant ? \App\Tenancy\Hosting::nodeId($tenant) : config('tenancy.node_id')];
        });
        $this->app->singleton('queue.worker', function ($app) {
            return new \App\Tenancy\TenantWorker(
                $app['queue'], $app['events'], $app[\Illuminate\Contracts\Debug\ExceptionHandler::class],
                function () use ($app) { return $app->isDownForMaintenance(); }
            );
        });
    }
}
