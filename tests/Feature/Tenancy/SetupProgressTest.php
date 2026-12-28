<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetupProgressTest extends TestCase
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
        $this->temporary = sys_get_temp_dir() . '/cgbod-progress-' . bin2hex(random_bytes(8));
        mkdir($this->temporary, 0750, true);
        config(['tenancy.storage_root' => $this->temporary . '/storage']);
        foreach ([
            '2026_11_07_000000_create_saas_tenants_table.php' => 'CreateSaasTenantsTable',
            '2026_11_19_000000_add_hosting_node_to_saas_tenants.php' => 'AddHostingNodeToSaasTenants',
            '2026_11_19_010000_create_saas_operations_table.php' => 'CreateSaasOperationsTable',
            '2026_11_19_020000_create_saas_cloudflare_tables.php' => 'CreateSaasCloudflareTables',
            '2026_11_23_000000_add_platform_security.php' => 'AddPlatformSecurity',
            '2026_11_30_000000_add_tenant_modules.php' => 'AddTenantModules',
            '2026_12_01_000000_add_operation_recovery.php' => 'AddOperationRecovery',
            '2026_12_01_010000_create_saas_readiness_checks.php' => 'CreateSaasReadinessChecks',
            '2026_12_28_000000_add_trial_ends_at_to_saas_tenants.php' => 'AddTrialEndsAtToSaasTenants',
        ] as $file => $class) {
            require_once database_path('migrations/central/' . $file);
            (new $class)->up();
        }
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

    private function admin($role = 'owner')
    {
        $admin = new SuperAdmin(['name' => 'Platform', 'email' => $role . '@example.test', 'password' => Hash::make('platform-password')]);
        $admin->forceFill(['platform_role' => $role])->save();
        session()->flush();
        $admin = $admin->fresh();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version' => $admin->security_version]);
        return $admin;
    }

    private function tenant($slug, array $attributes = [])
    {
        return Tenant::create(array_merge(['name' => ucfirst($slug), 'slug' => $slug, 'database_name' => 'tenant_' . $slug,
            'owner_email' => $slug . '@example.test', 'plan' => 'starter', 'status' => 'pending'], $attributes));
    }

    private function operation($tenant, $status, $step = null)
    {
        return DB::connection('saas_central')->table('saas_operations')->insertGetId(['tenant_id' => $tenant->id, 'hosting_node' => 'local',
            'type' => 'provision', 'status' => $status, 'step' => $step, 'password_hash' => 'secret-operation-hash', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_directory_shows_stage_progress_for_queued_running_and_failed_setup()
    {
        $this->admin();
        $queued = $this->tenant('queued');
        $this->operation($queued, 'queued');
        $running = $this->tenant('running', ['status' => 'provisioning', 'provisioning_step' => 'schema_initializing']);
        $this->operation($running, 'running', 'schema_initializing');
        $failed = $this->tenant('broken', ['status' => 'failed', 'provisioning_step' => 'database_created']);
        $this->operation($failed, 'failed', 'database_created');
        $idle = $this->tenant('idle');

        $page = $this->get('http://devsaas.cgbod.test/tenants')->assertOk();
        $page->assertSee('Setup queued')->assertSee('aria-valuetext="Setup queued, stage 0 of 7"', false)
            ->assertSee('Preparing tables')->assertSee('aria-valuetext="Preparing tables, stage 3 of 7"', false)
            ->assertSee('Operator review required.')->assertSee('Stopped: database created')
            ->assertSee('data-setup-active="1"', false)->assertSee('js/saas-setup-progress.js')
            ->assertDontSee('secret-operation-hash');
        $page->assertSee('data-setup-cell="' . $idle->id . '"><span class="saas-status saas-status-pending">Pending</span>', false);
    }

    public function test_directory_does_not_poll_when_no_setup_is_queued_or_running()
    {
        $this->admin();
        $this->tenant('idle');
        $this->tenant('live', ['status' => 'active', 'provisioned_at' => now(), 'provisioning_step' => 'complete']);
        $this->get('http://devsaas.cgbod.test/tenants')->assertOk()->assertSee('data-setup-active="0"', false)->assertDontSee('saas-setup-bar');
    }

    public function test_detail_shows_setup_progress()
    {
        $this->admin();
        $running = $this->tenant('running', ['status' => 'provisioning', 'provisioning_step' => 'owner_initializing']);
        $this->operation($running, 'running', 'owner_initializing');
        $this->get('http://devsaas.cgbod.test/tenants/' . $running->id)->assertOk()->assertSee('Setup progress')
            ->assertSee('Creating owner account')->assertSee('aria-valuetext="Creating owner account, stage 5 of 7"', false)->assertSee('data-setup-detail="' . $running->id . '"', false);
    }

    public function test_status_endpoint_requires_super_admin_session_and_returns_only_progress_fields()
    {
        $tenant = $this->tenant('running', ['status' => 'provisioning', 'provisioning_step' => 'schema_ready', 'provisioning_token' => 'secret-provisioning-token']);
        $this->operation($tenant, 'running', 'schema_ready');
        $url = 'http://devsaas.cgbod.test/tenants/setup-status?ids=' . $tenant->id;
        $this->get($url)->assertRedirect('http://devsaas.cgbod.test/login');

        $this->admin('read_only');
        $response = $this->getJson($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $data = $response->json();
        $this->assertSame(['tenants'], array_keys($data));
        $this->assertSame(['id', 'status', 'stage', 'progress'], array_keys($data['tenants'][0]));
        $this->assertSame(['id' => $tenant->id, 'status' => 'provisioning', 'stage' => 'schema_ready', 'progress' => 4], $data['tenants'][0]);
        $response->assertDontSee('secret-operation-hash')->assertDontSee('secret-provisioning-token')->assertDontSee('running@example.test');

        $tenant->update(['status' => 'active', 'provisioned_at' => now(), 'provisioning_step' => 'complete']);
        $this->assertSame(['id' => $tenant->id, 'status' => 'active', 'stage' => 'complete', 'progress' => 7], $this->getJson($url)->json('tenants.0'));
    }

    public function test_status_endpoint_reports_queued_and_failed_setup()
    {
        $this->admin();
        $queued = $this->tenant('queued');
        $this->operation($queued, 'queued');
        $failed = $this->tenant('broken', ['status' => 'failed', 'provisioning_step' => 'database_creating']);
        $rows = collect($this->getJson('http://devsaas.cgbod.test/tenants/setup-status?ids=' . $queued->id . ',' . $failed->id . ',abc,-3')->assertOk()->json('tenants'))->keyBy('id');
        $this->assertCount(2, $rows);
        $this->assertSame('queued', $rows[$queued->id]['stage']);
        $this->assertSame(0, $rows[$queued->id]['progress']);
        $this->assertSame('failed', $rows[$failed->id]['status']);
        $this->assertSame(1, $rows[$failed->id]['progress']);
    }
}
