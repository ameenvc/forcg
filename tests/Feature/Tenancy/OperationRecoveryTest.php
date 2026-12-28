<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OperationRecoveryTest extends TestCase
{
    private $temporary;

    public function createApplication()
    {
        foreach (['TENANCY_ENABLED' => 'true', 'TENANCY_SOURCE_CONNECTION' => 'sqlite',
            'TENANCY_BASE_DOMAIN' => 'cgbod.test', 'TENANCY_HOST_PREFIX' => 'tenant.', 'TENANCY_ADMIN_DOMAIN' => 'devsaas.cgbod.test',
            'TENANCY_SCHEME' => 'http', 'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA='] as $key => $value) {
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
        return parent::createApplication();
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['tenancy.readiness.automatic' => false]);
        $this->temporary = sys_get_temp_dir() . '/cgbod-domain-' . bin2hex(random_bytes(8));
        mkdir($this->temporary, 0750, true);
        config(['tenancy.storage_root' => $this->temporary . '/storage']);
        require_once database_path('migrations/central/2026_11_07_000000_create_saas_tenants_table.php');
        (new \CreateSaasTenantsTable)->up();
        require_once database_path('migrations/central/2026_11_19_000000_add_hosting_node_to_saas_tenants.php');
        (new \AddHostingNodeToSaasTenants)->up();
        require_once database_path('migrations/central/2026_11_19_010000_create_saas_operations_table.php');
        (new \CreateSaasOperationsTable)->up();
        require_once database_path('migrations/central/2026_11_19_020000_create_saas_cloudflare_tables.php');
        (new \CreateSaasCloudflareTables)->up();
        require_once database_path('migrations/central/2026_11_23_000000_add_platform_security.php');
        (new \AddPlatformSecurity)->up();
        require_once database_path('migrations/central/2026_11_30_000000_add_tenant_modules.php');
        (new \AddTenantModules)->up();
        require_once database_path('migrations/central/2026_12_01_000000_add_operation_recovery.php');
        (new \AddOperationRecovery)->up();
        require_once database_path('migrations/central/2026_12_01_010000_create_saas_readiness_checks.php');
        (new \CreateSaasReadinessChecks)->up();
        require_once database_path('migrations/central/2026_12_28_000000_add_trial_ends_at_to_saas_tenants.php');
        (new \AddTrialEndsAtToSaasTenants)->up();

        touch($this->temporary . '/alpha.sqlite');
        Tenant::create(['name' => 'Alpha', 'slug' => 'alpha', 'database_name' => $this->temporary . '/alpha.sqlite',
            'owner_email' => 'alpha@example.test', 'plan' => 'starter', 'status' => 'active', 'provisioned_at' => now()]);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->end();
        File::deleteDirectory($this->temporary);
        parent::tearDown();
        foreach (['TENANCY_ENABLED', 'TENANCY_SOURCE_CONNECTION', 'TENANCY_BASE_DOMAIN', 'TENANCY_HOST_PREFIX',
            'TENANCY_ADMIN_DOMAIN', 'TENANCY_SCHEME', 'APP_KEY'] as $key) {
            unset($_ENV[$key], $_SERVER[$key]);
        }
    }

    private function owner($role = 'owner')
    {
        $admin = new SuperAdmin(['name' => 'Platform', 'email' => $role . '@example.test', 'password' => Hash::make('platform-password')]);
        $admin->forceFill(['platform_role' => $role])->save();
        session()->flush();
        $admin = $admin->fresh();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version' => $admin->security_version]);
        return $admin;
    }

    private function operation($tenant, $status = 'running', $type = 'provision', $node = 'local')
    {
        return \Illuminate\Support\Facades\DB::connection('saas_central')->table('saas_operations')->insertGetId([
            'tenant_id' => $tenant->id, 'hosting_node' => $node, 'status' => $status, 'type' => $type,
            'password_hash' => 'sensitive-old-hash', 'step' => 'database_created', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_reconciliation_clears_interrupted_credentials_and_preserves_checkpoint()
    {
        $tenant = Tenant::first(); $tenant->update(['status' => 'provisioning', 'provisioned_at' => null, 'provisioning_step' => 'database_created']);
        $id = $this->operation($tenant);
        $other = app(\App\Tenancy\TenantManager::class)->register(['name' => 'Remote', 'slug' => 'remote', 'owner_email' => 'remote@example.test', 'plan' => 'starter']);
        $remote = $this->operation($other, 'running', 'provision', 'europe');
        $service = app(\App\Tenancy\TenantOperations::class);
        $this->assertSame(1, $service->reconcile());
        $row = \Illuminate\Support\Facades\DB::connection('saas_central')->table('saas_operations')->find($id);
        $this->assertSame('interrupted', $row->status); $this->assertNull($row->password_hash);
        $this->assertSame('failed', $tenant->fresh()->status); $this->assertSame('database_created', $tenant->fresh()->provisioning_step);
        $this->assertSame('running', \Illuminate\Support\Facades\DB::connection('saas_central')->table('saas_operations')->find($remote)->status);
        $this->assertSame(0, $service->reconcile());
        $this->assertGreaterThan(0, $service->enqueue($tenant->fresh(), 'provision', 'replacement-owner-password'));
    }

    public function test_committed_activation_is_reconciled_as_success_without_repeating_setup()
    {
        $tenant = Tenant::first(); $tenant->update(['provisioning_step' => 'complete']); $id = $this->operation($tenant);
        app(\App\Tenancy\TenantOperations::class)->reconcile();
        $this->assertDatabaseHas('saas_operations', ['id' => $id, 'status' => 'succeeded', 'password_hash' => null], 'saas_central');
        $this->assertSame('active', $tenant->fresh()->status);
    }

    public function test_queued_cancel_is_scoped_and_does_not_change_workspace_status()
    {
        $this->owner(); $tenant = Tenant::first(); $id = $this->operation($tenant, 'queued', 'reset_password');
        $this->post('http://devsaas.cgbod.test/tenants/' . $tenant->id . '/operations/' . $id . '/cancel')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('saas_operations', ['id' => $id, 'status' => 'cancelled', 'password_hash' => null], 'saas_central');
        $this->assertSame('active', $tenant->fresh()->status);
        $running = $this->operation($tenant, 'running', 'reset_password');
        $this->post('http://devsaas.cgbod.test/tenants/' . $tenant->id . '/operations/' . $running . '/cancel')->assertSessionHasErrors('operation');
        $other = app(\App\Tenancy\TenantManager::class)->register(['name' => 'Beta', 'slug' => 'beta', 'owner_email' => 'b@example.test', 'plan' => 'starter']);
        $this->post('http://devsaas.cgbod.test/tenants/' . $other->id . '/operations/' . $running . '/cancel')->assertNotFound();
    }

    public function test_read_only_cannot_cancel_and_cancelled_work_is_not_processed()
    {
        $tenant = Tenant::first(); $id = $this->operation($tenant, 'queued', 'reset_password'); $this->owner('read_only');
        $this->post('http://devsaas.cgbod.test/tenants/' . $tenant->id . '/operations/' . $id . '/cancel')->assertForbidden();
        app(\App\Tenancy\TenantOperations::class)->cancel($tenant, $id);
        $this->assertSame(0, app(\App\Tenancy\TenantOperations::class)->process());
    }
    public function test_reconciliation_recovers_orphaned_cli_setup_and_cancel_updates_dns_result()
    {
        $tenant = Tenant::first(); $tenant->update(['status' => 'provisioning', 'provisioned_at' => null, 'provisioning_step' => 'schema_ready']);
        $this->assertSame(1, app(\App\Tenancy\TenantOperations::class)->reconcile());
        $this->assertSame('failed', $tenant->fresh()->status);
        $id = $this->operation($tenant, 'queued', 'sync_dns');
        \Illuminate\Support\Facades\DB::connection('saas_central')->table('saas_dns_records')->insert([
            'tenant_id' => $tenant->id, 'hostname' => 'alpha.cgbod.test', 'hosting_node' => 'local', 'status' => 'queued', 'message' => 'Queued', 'created_at' => now(), 'updated_at' => now(),
        ]);
        app(\App\Tenancy\TenantOperations::class)->cancel($tenant, $id);
        $this->assertDatabaseHas('saas_dns_records', ['tenant_id' => $tenant->id, 'status' => 'cancelled'], 'saas_central');
    }

}
