<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantDetailTest extends TestCase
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

    public function test_owner_can_review_and_update_workspace_from_control_center()
    {
        $this->owner(); $tenant = Tenant::first();
        $tenant->update(['status' => 'pending', 'provisioned_at' => null]);
        $url = 'http://devsaas.cgbod.test/tenants/' . $tenant->id;
        $this->get($url)->assertOk()->assertSee('TENANT CONTROL CENTER')->assertSee('Modules & workspace access', false)
            ->assertSee('Queue workspace setup')->assertSee('Not checked')->assertSee('No centrally verified backup');
        $this->from($url)->patch($url, ['name' => 'Reviewed Alpha', 'plan' => 'starter', 'modules_mode' => 'custom', 'modules' => ['riskmanagement']])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Reviewed Alpha');
        $this->assertSame(['riskmanagement'], $tenant->fresh()->enabled_modules);
        $this->assertNull(app(TenantContext::class)->tenant);
    }

    public function test_read_only_can_inspect_but_cannot_use_mutating_forms()
    {
        $this->owner('read_only'); $tenant = Tenant::first();
        $url = 'http://devsaas.cgbod.test/tenants/' . $tenant->id;
        $this->get($url)->assertOk()->assertSee('Current module selection')->assertDontSee('Save workspace changes')
            ->assertDontSee('Queue workspace setup')->assertDontSee('Apply DNS')->assertDontSee('New owner password');
        $this->patch($url, ['name' => 'Changed', 'plan' => 'starter'])->assertForbidden();
    }

    public function test_history_is_tenant_scoped_and_operation_credentials_are_never_loaded()
    {
        $this->owner(); $tenant = Tenant::first();
        $other = app(\App\Tenancy\TenantManager::class)->register(['name' => 'Private Beta', 'slug' => 'beta', 'owner_email' => 'beta@example.test', 'plan' => 'starter']);
        $db = \Illuminate\Support\Facades\DB::connection('saas_central');
        foreach ([$tenant->id, $other->id] as $id) {
            $db->table('saas_operations')->insert(['tenant_id' => $id, 'hosting_node' => 'local', 'type' => 'reset_password', 'password_hash' => 'secret-hash-' . $id, 'status' => 'succeeded', 'created_at' => now(), 'updated_at' => now()]);
            $db->table('saas_events')->insert(['tenant_id' => $id, 'event' => 'private_event_' . $id, 'created_at' => now()]);
        }
        $response = $this->get('http://devsaas.cgbod.test/tenants/' . $tenant->id)->assertOk();
        $response->assertSee('Private event ' . $tenant->id)->assertDontSee('Private event ' . $other->id)->assertDontSee('secret-hash');
        $this->assertCount(1, $response->viewData('operations'));
        $this->assertFalse(property_exists($response->viewData('operations')->first(), 'password_hash'));
    }

    public function test_detail_requires_platform_login_and_missing_tenants_return_404()
    {
        $this->get('http://devsaas.cgbod.test/tenants/1')->assertRedirect('http://devsaas.cgbod.test/login');
        $this->owner();
        $this->get('http://devsaas.cgbod.test/tenants/999999')->assertNotFound();
        $this->get('http://devsaas.cgbod.test/tenants')->assertOk()->assertSee('View Alpha');
    }
}
