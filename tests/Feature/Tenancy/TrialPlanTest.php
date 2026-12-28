<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TrialPlanTest extends TestCase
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

    public function test_trial_plan_is_available_after_the_existing_plans()
    {
        $this->assertSame(['starter', 'professional', 'enterprise', 'trial'], config('tenancy.plans'));
        $this->assertSame('starter', config('tenancy.plans')[0]);
        $this->assertSame(\App\Tenancy\TenantModules::keys(), \App\Tenancy\TenantModules::defaults('trial'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::connection('saas_central')->hasColumn('saas_tenants', 'trial_ends_at'));
    }

    public function test_register_trial_tenant_with_shortlisted_modules_and_trial_end_date()
    {
        $this->owner();
        $shortlist = ['objectives', 'compliance', 'documentmanagement', 'energyperformance', 'change_log'];
        $this->post('http://devsaas.cgbod.test/tenants', [
            'form_context' => 'create-tenant', 'name' => 'Trial Org', 'slug' => 'trial-org', 'owner_email' => 'trial@example.test',
            'plan' => 'trial', 'trial_ends_at' => '2027-01-11', 'modules_mode' => 'custom', 'modules' => $shortlist,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $tenant = Tenant::where('slug', 'trial-org')->firstOrFail();
        $this->assertSame('trial', $tenant->plan);
        $this->assertSame('2027-01-11', $tenant->trialEndsAt());
        $this->assertSame($shortlist, $tenant->enabled_modules);
        $event = \Illuminate\Support\Facades\DB::connection('saas_central')->table('saas_events')->where('tenant_id', $tenant->id)->where('event', 'registered')->first();
        $this->assertSame('2027-01-11', json_decode($event->details, true)['trial_ends_at']);

        // Updating the trial end date is saved and audited; clearing it removes the date.
        $url = 'http://devsaas.cgbod.test/tenants/' . $tenant->id;
        $this->patch($url, ['name' => 'Trial Org', 'plan' => 'trial', 'trial_ends_at' => '2027-02-01'])->assertSessionHasNoErrors();
        $this->assertSame('2027-02-01', $tenant->fresh()->trialEndsAt());
        $event = \Illuminate\Support\Facades\DB::connection('saas_central')->table('saas_events')->where('tenant_id', $tenant->id)->where('event', 'updated')->orderByDesc('id')->first();
        $details = json_decode($event->details, true);
        $this->assertSame('2027-01-11', $details['before']['trial_ends_at']);
        $this->assertSame('2027-02-01', $details['after']['trial_ends_at']);
        $this->patch($url, ['name' => 'Trial Org', 'plan' => 'trial', 'trial_ends_at' => ''])->assertSessionHasNoErrors();
        $this->assertNull($tenant->fresh()->trialEndsAt());

        // Updates that do not submit the field keep the saved date.
        $this->patch($url, ['name' => 'Trial Org', 'plan' => 'trial', 'trial_ends_at' => '2027-02-01'])->assertSessionHasNoErrors();
        $this->patch($url, ['name' => 'Trial Org Renamed', 'plan' => 'trial'])->assertSessionHasNoErrors();
        $this->assertSame('2027-02-01', $tenant->fresh()->trialEndsAt());

        $this->patch($url, ['name' => 'Trial Org', 'plan' => 'trial', 'trial_ends_at' => 'not-a-date'])->assertSessionHasErrors('trial_ends_at');
        $this->assertSame('2027-02-01', $tenant->fresh()->trialEndsAt());
        $this->post('http://devsaas.cgbod.test/tenants', ['name' => 'Bad', 'slug' => 'bad-trial', 'owner_email' => 'bad@example.test', 'plan' => 'trial', 'trial_ends_at' => 'yesterday-ish'])
            ->assertSessionHasErrors('trial_ends_at');
    }

    public function test_trial_end_date_is_shown_in_directory_and_detail_without_suspending()
    {
        $this->owner();
        $future = now()->addDays(14)->format('Y-m-d');
        $trial = app(\App\Tenancy\TenantManager::class)->register(['name' => 'Trial Org', 'slug' => 'trial-org', 'owner_email' => 'trial@example.test', 'plan' => 'trial', 'trial_ends_at' => $future]);
        $expired = app(\App\Tenancy\TenantManager::class)->register(['name' => 'Expired Org', 'slug' => 'expired-org', 'owner_email' => 'expired@example.test', 'plan' => 'trial', 'trial_ends_at' => '2026-12-20']);
        $endsLabel = 'Trial · ends ' . \Carbon\Carbon::parse($future)->format('M j, Y');

        $this->get('http://devsaas.cgbod.test/tenants')->assertOk()->assertSee($endsLabel)->assertSee('Trial expired · Dec 20, 2026')
            ->assertSee('id="tenant-trial-ends"', false)->assertSee('Optional. Informational only; workspaces are not auto-suspended.');
        $this->get('http://devsaas.cgbod.test/tenants/' . $trial->id)->assertOk()->assertSee($endsLabel)->assertSee('value="' . $future . '"', false);
        $detail = $this->get('http://devsaas.cgbod.test/tenants/' . $expired->id)->assertOk()->assertSee('Trial expired · Dec 20, 2026')->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($detail, 'Trial expired · Dec 20, 2026'));
        $this->assertSame('pending', $expired->fresh()->status);
        $this->get('http://devsaas.cgbod.test/tenants/' . Tenant::where('slug', 'alpha')->value('id'))->assertOk()->assertDontSee('Trial · ends')->assertDontSee('Trial expired');
    }

    public function test_register_modal_shows_workspace_modules_expanded_and_edit_stays_compact()
    {
        $this->owner();
        $html = $this->get('http://devsaas.cgbod.test/tenants')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="createTenantModal".*?modal-dialog modal-lg/s', $html);
        preg_match('/id="createTenantModal".*?<details class="mt-4 mb-3" data-module-picker([^>]*)>/s', $html, $create);
        $this->assertStringContainsString(' open', $create[1]);
        preg_match('/id="editTenant\d+".*?<details class="mt-4 mb-3" data-module-picker([^>]*)>/s', $html, $edit);
        $this->assertStringNotContainsString(' open', $edit[1]);
        $this->assertStringContainsString('Change Log', $create[0] . $html);
        $this->assertStringContainsString('Energy Performance', $html);
    }

    public function test_energy_performance_and_change_log_are_listed_and_enforced()
    {
        $this->owner();
        $keys = \App\Tenancy\TenantModules::keys();
        $this->assertCount(28, $keys);
        $this->assertContains('energyperformance', $keys);
        $this->assertContains('change_log', $keys);
        $labels = array_column(\App\Tenancy\TenantModules::catalogAlphabetical(), 'label');
        $this->assertContains('Energy Performance', $labels);
        $this->assertContains('Change Log', $labels);
        $sorted = $labels;
        natcasesort($sorted);
        $this->assertSame(array_values($sorted), $labels);

        $cases = [
            ['EnergyController@index', 'user/energy-performance', ['energyperformance']],
            ['EnergyAdminController@index', 'admin/energy-access', ['energyperformance']],
            ['EnergyIngestController@store', 'api/energy/readings', ['energyperformance']],
            ['ChangeLogController@changelogreg', 'user/change-log', ['change_log']],
            ['ChangeLogController@changelogreg', 'user/context/changelogreg', ['change_log']],
            ['AdminController@changeLogSettings', 'admin/change-log/settings', ['change_log']],
            ['AdminController@viewchangecategory', 'admin/changeCategories', ['change_log']],
            ['AdminController@addRequestReviewer', 'admin/addRequestReviewer', ['change_log']],
            ['ContextController@issuereg', 'user/contextmgmt', ['contextmanagement']],
            ['ContextController@interestparty', 'user/context/interestparty', ['contextmanagement']],
        ];
        foreach ($cases as [$controller, $uri, $expected]) {
            $route = new \Illuminate\Routing\Route('GET', $uri, ['uses' => 'App\\Http\\Controllers\\' . $controller, 'controller' => 'App\\Http\\Controllers\\' . $controller]);
            $this->assertSame($expected, \App\Tenancy\TenantModules::forRoute($route), $uri);
        }
        foreach ([['changes', ['change_log']], ['issues', ['contextmanagement']]] as [$kind, $expected]) {
            $route = new \Illuminate\Routing\Route('GET', 'user/context/records/{kind}/{id}', ['uses' => 'App\\Http\\Controllers\\ContextController@record', 'controller' => 'App\\Http\\Controllers\\ContextController@record']);
            $route->bind(request());
            $route->setParameter('kind', $kind);
            $this->assertSame($expected, \App\Tenancy\TenantModules::forRoute($route), 'records ' . $kind);
        }

        $tenant = Tenant::first();
        $tenant->update(['enabled_modules' => ['contextmanagement', 'change_log', 'energyperformance']]);
        $this->assertNotSame(403, $this->get('http://tenant.alpha.cgbod.test/user/change-log')->getStatusCode());
        $this->assertNotSame(403, $this->get('http://tenant.alpha.cgbod.test/user/energy-performance')->getStatusCode());
        $tenant->update(['enabled_modules' => ['contextmanagement']]);
        $this->get('http://tenant.alpha.cgbod.test/user/change-log')->assertForbidden();
        $this->get('http://tenant.alpha.cgbod.test/user/context/changelogreg')->assertForbidden();
        $this->get('http://tenant.alpha.cgbod.test/user/energy-performance')->assertForbidden();
        $this->get('http://tenant.alpha.cgbod.test/admin/energy-access')->assertForbidden();
        $this->get('http://tenant.alpha.cgbod.test/admin/change-log/settings')->assertForbidden();
        $this->assertNotSame(403, $this->get('http://tenant.alpha.cgbod.test/user/contextmgmt')->getStatusCode());
        $tenant->update(['enabled_modules' => ['energyperformance']]);
        $this->get('http://tenant.alpha.cgbod.test/user/contextmgmt')->assertForbidden();
        $this->assertNotSame(403, $this->get('http://tenant.alpha.cgbod.test/user/energy-performance')->getStatusCode());

        // Menu masking follows the platform selection for the legacy company flags.
        $context = app(TenantContext::class);
        $tenant->update(['enabled_modules' => ['energyperformance']]);
        $context->activate($tenant->fresh());
        $masked = \App\Tenancy\TenantModules::mask((object) ['riskmanagement' => 1, 'auditmanagement' => 1, 'energyperformance' => 0, 'change_log' => 1]);
        $this->assertSame(1, $masked->energyperformance);
        $this->assertSame(0, $masked->change_log);
        $context->end();

        $admin = SuperAdmin::where('email', 'owner@example.test')->firstOrFail();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version' => $admin->security_version]);
        $this->get('http://devsaas.cgbod.test/settings/modules')->assertOk()->assertSee('Energy Performance')->assertSee('Change Log')->assertSee('Save Trial defaults');
    }
}
