<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ActivityActorTest extends TestCase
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
        $this->temporary = sys_get_temp_dir() . '/cgbod-actor-' . bin2hex(random_bytes(8));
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

    private function owner()
    {
        $admin = new SuperAdmin(['name' => 'Platform', 'email' => 'owner@example.test', 'password' => Hash::make('platform-password')]);
        $admin->forceFill(['platform_role' => 'owner'])->save();
        session()->flush();
        $admin = $admin->fresh();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version' => $admin->security_version]);
        return $admin;
    }

    private function admin($name, $email)
    {
        $admin = new SuperAdmin(['name' => $name, 'email' => $email, 'password' => Hash::make('platform-password')]);
        $admin->forceFill(['platform_role' => 'owner'])->save();
        return $admin->fresh();
    }

    private function event($tenantId, $event, $actorId)
    {
        return DB::connection('saas_central')->table('saas_events')->insertGetId([
            'tenant_id' => $tenantId, 'actor_id' => $actorId, 'event' => $event, 'created_at' => now(),
        ]);
    }

    private function labels($response)
    {
        $labels = [];
        foreach ($response->viewData('events') as $event) {
            $labels[$event->event] = $event->actor_label;
        }
        return $labels;
    }

    public function test_overview_shows_super_admin_name_and_system_for_background_events()
    {
        $this->owner();
        $actor = $this->admin('Jemsheed Thaikkat', 'jem@example.test');
        $tenant = Tenant::first();
        $this->event($tenant->id, 'registered', $actor->id);
        $this->event($tenant->id, 'provisioned', null);

        $response = $this->get('http://devsaas.cgbod.test/tenants')->assertOk();
        $labels = $this->labels($response);
        $this->assertSame('Jemsheed Thaikkat', $labels['registered']);
        $this->assertSame('System', $labels['provisioned']);
        $response->assertSeeInOrder(['registered', '· Jemsheed Thaikkat'], false)
            ->assertSeeInOrder(['provisioned', '· System'], false)
            ->assertDontSee('Platform administrator #');
    }

    public function test_tenant_detail_shows_super_admin_name_and_system_in_activity_log()
    {
        $this->owner();
        $actor = $this->admin('Ameen & Co', 'ameen@example.test');
        $tenant = Tenant::first();
        $this->event($tenant->id, 'provision_requested', $actor->id);
        $this->event($tenant->id, 'dns_succeeded', null);

        $response = $this->get('http://devsaas.cgbod.test/tenants/' . $tenant->id)->assertOk();
        $labels = $this->labels($response);
        $this->assertSame('Ameen & Co', $labels['provision_requested']);
        $this->assertSame('System', $labels['dns_succeeded']);
        $response->assertSee('· Ameen &amp; Co', false)->assertSee('· System', false)
            ->assertDontSee('System / operator')->assertDontSee('Platform administrator #');
    }

    public function test_actor_falls_back_to_email_then_deleted_admin()
    {
        $this->owner();
        $nameless = $this->admin('', 'noname@example.test');
        $gone = $this->admin('Gone Admin', 'gone@example.test');
        $tenant = Tenant::first();
        $this->event($tenant->id, 'updated', $nameless->id);
        $this->event($tenant->id, 'suspended', $gone->id);
        DB::connection('saas_central')->table('super_admins')->where('id', $gone->id)->delete();

        foreach (['http://devsaas.cgbod.test/tenants', 'http://devsaas.cgbod.test/tenants/' . $tenant->id] as $url) {
            $response = $this->get($url)->assertOk();
            $labels = $this->labels($response);
            $this->assertSame('noname@example.test', $labels['updated'], $url);
            $this->assertSame('Deleted admin', $labels['suspended'], $url);
            $response->assertSee('· noname@example.test', false)->assertSee('· Deleted admin', false);
        }
    }

    public function test_detail_activity_pagination_keeps_actor_labels()
    {
        $this->owner();
        $actor = $this->admin('Paged Admin', 'paged@example.test');
        $tenant = Tenant::first();
        for ($i = 0; $i < 18; $i++) {
            $this->event($tenant->id, 'updated', $i % 2 ? null : $actor->id);
        }
        $response = $this->get('http://devsaas.cgbod.test/tenants/' . $tenant->id . '?activity_page=2')->assertOk();
        $this->assertCount(3, $response->viewData('events'));
        foreach ($response->viewData('events') as $event) {
            $this->assertContains($event->actor_label, ['Paged Admin', 'System']);
        }
    }
}
