<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantModulesTest extends TestCase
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

    public function test_development_password_login_does_not_require_mfa()
    {
        $this->assertFalse(config('tenancy.require_mfa'));
        $this->owner();
        auth('superadmin')->logout();
        $this->post('http://devsaas.cgbod.test/login', ['email' => 'owner@example.test', 'password' => 'platform-password'])->assertRedirect('http://devsaas.cgbod.test/tenants');
        $this->get('http://devsaas.cgbod.test/tenants')->assertOk()->assertSee('Enable all')->assertSee('ESG Scoring');
    }

    public function test_plan_defaults_are_snapshots_and_empty_means_no_optional_modules()
    {
        $this->owner();
        $url = 'http://devsaas.cgbod.test/settings/modules';
        $this->get($url)->assertOk()->assertSee('Save Starter defaults');
        $this->post($url, ['plan' => 'starter', 'modules' => ['riskmanagement']])->assertSessionHasNoErrors();
        $manager = app(\App\Tenancy\TenantManager::class);
        $tenant = $manager->register(['name' => 'Beta', 'slug' => 'beta', 'owner_email' => 'beta@example.test', 'plan' => 'starter']);
        $this->assertSame(['riskmanagement'], $tenant->enabled_modules);
        $this->post($url, ['plan' => 'starter'])->assertSessionHasNoErrors();
        $this->assertSame([], \App\Tenancy\TenantModules::defaults('starter'));
        $this->assertSame(['riskmanagement'], $tenant->fresh()->enabled_modules);
        $this->patch('http://devsaas.cgbod.test/tenants/' . $tenant->id, ['name' => 'Beta', 'plan' => 'professional', 'modules_mode' => 'custom'])->assertSessionHasNoErrors();
        $this->assertSame([], $tenant->fresh()->enabled_modules);
        $this->assertDatabaseHas('saas_events', ['tenant_id' => $tenant->id, 'event' => 'updated'], 'saas_central');
    }

    public function test_module_permissions_and_invalid_selections_are_rejected()
    {
        $this->owner('billing');
        $tenant = Tenant::first();
        $url = 'http://devsaas.cgbod.test/tenants/' . $tenant->id;
        $data = ['name' => $tenant->name, 'plan' => $tenant->plan, 'modules_mode' => 'custom', 'modules' => ['riskmanagement']];
        $this->patch($url, $data)->assertForbidden();
        $this->get('http://devsaas.cgbod.test/settings/modules')->assertForbidden();
    }

    public function test_operator_can_update_modules_and_invalid_selections_are_rejected()
    {
        $this->owner('operator');
        $tenant = Tenant::first();
        $url = 'http://devsaas.cgbod.test/tenants/' . $tenant->id;
        $data = ['name' => $tenant->name, 'plan' => $tenant->plan, 'modules_mode' => 'custom', 'modules' => ['riskmanagement']];
        $this->patch($url, $data)->assertStatus(302)->assertSessionHas('status', 'Tenant updated.')->assertSessionHasNoErrors();
        $this->assertSame(['riskmanagement'], $tenant->fresh()->enabled_modules);
        $data['modules'] = ['made_up_module'];
        $this->patch($url, $data)->assertSessionHasErrors('modules.0');
        $data['modules'] = ['auditschedulelogs'];
        $this->patch($url, $data)->assertSessionHasErrors('modules');
        $this->assertSame(['riskmanagement'], $tenant->fresh()->enabled_modules);
    }

    public function test_disabled_modules_are_denied_on_direct_routes_and_menu_mask_preserves_data()
    {
        $tenant = Tenant::first();
        $tenant->update(['enabled_modules' => ['riskmanagement']]);
        $route = \Illuminate\Support\Facades\Route::get('/__module-probe', function () { return response()->json(['ok' => true]); })->middleware('tenant.application');
        $action = $route->getAction(); $action['tenant_modules'] = ['riskmanagement']; $route->setAction($action);
        $this->getJson('http://tenant.alpha.cgbod.test/__module-probe')->assertOk();
        $tenant->update(['enabled_modules' => []]);
        $this->getJson('http://tenant.alpha.cgbod.test/__module-probe')->assertForbidden();
        $tenant->update(['enabled_modules' => ['riskmanagement']]);
        $context = app(TenantContext::class); $context->activate($tenant->fresh());
        $original = (object) ['riskmanagement' => 0, 'auditmanagement' => 1];
        $masked = \App\Tenancy\TenantModules::mask($original);
        $this->assertSame(1, $masked->riskmanagement); $this->assertSame(0, $masked->auditmanagement);
        $this->assertSame(0, $original->riskmanagement); $this->assertSame(1, $original->auditmanagement);
        $context->end();
        $this->assertNull($context->tenant);
        $tenant->update(['enabled_modules' => null]);
        $this->assertCount(28, \App\Tenancy\TenantModules::enabled($tenant->fresh()));
    }

    public function test_route_policy_covers_shared_helpers_audit_addon_and_unknown_actions()
    {
        $cases = [
            ['AdminController@riskinfo', 'admin/info', ['riskmanagement']],
            ['AdminController@viewfreq', 'admin/frequency', ['calibration']],
            ['InternalauditController@auditlog', 'user/internalaudit/auditlog', ['auditmanagement', 'auditschedulelogs']],
            ['UserController@scoring', 'user/score', ['esg_scoring']],
            ['AdminController@viewPlants', 'admin/plants', ['complaintmanagement']],
            ['NewController@index', 'new-feature', \App\Tenancy\TenantModules::keys()],
        ];
        foreach ($cases as [$controller, $uri, $expected]) {
            $route = new \Illuminate\Routing\Route('GET', $uri, ['uses' => 'App\\Http\\Controllers\\' . $controller, 'controller' => 'App\\Http\\Controllers\\' . $controller]);
            $this->assertSame($expected, \App\Tenancy\TenantModules::forRoute($route));
        }
        $tenant = Tenant::first(); $tenant->enabled_modules = ['riskmanagement'];
        $this->assertFalse(\App\Tenancy\TenantModules::allows($tenant, [['riskmanagement']]));
        $this->assertFalse(\App\Tenancy\TenantModules::allows($tenant, ['unknown']));
    }

    public function test_module_defaults_matrix_submits_each_plan_separately_and_restores_old_input()
    {
        $this->owner();
        $url = 'http://devsaas.cgbod.test/settings/modules';
        $central = \Illuminate\Support\Facades\DB::connection('saas_central');
        foreach (['starter' => ['objectives', 'compliance'], 'professional' => ['riskmanagement'], 'enterprise' => ['objectives', 'compliance', 'riskmanagement']] as $plan => $modules) {
            $central->table('saas_plan_modules')->updateOrInsert(['plan' => $plan], ['modules' => json_encode($modules), 'created_at' => now(), 'updated_at' => now()]);
        }
        $html = $this->get($url)->assertOk()->getContent();
        $xpath = $this->xpathFor($html);
        foreach (['starter', 'professional', 'enterprise'] as $plan) {
            $this->assertSame(1, $xpath->query('//form[@id="plan-defaults-' . $plan . '"][@method="post"]//input[@name="plan"][@value="' . $plan . '"]')->length);
            $this->assertSame(1, $xpath->query('//form[@id="plan-defaults-' . $plan . '"]//input[@name="_token"]')->length);
            $this->assertSame(1, $xpath->query('//button[@type="submit"][@form="plan-defaults-' . $plan . '"]')->length);
            $boxes = $xpath->query('//input[@type="checkbox"][@name="modules[]"][@form="plan-defaults-' . $plan . '"]');
            $this->assertSame(count(\App\Tenancy\TenantModules::keys()), $boxes->length);
        }
        // The matrix lists modules A-Z by name, so checked boxes come back in display order.
        $this->assertSame(['compliance', 'objectives'], $this->checkedModules($xpath, 'starter'));
        $this->assertSame(['riskmanagement'], $this->checkedModules($xpath, 'professional'));
        $this->assertSame(['compliance', 'objectives', 'riskmanagement'], $this->checkedModules($xpath, 'enterprise'));

        // Saving one plan leaves the other plans' defaults unchanged.
        $this->post($url, ['plan' => 'professional', 'modules' => ['objectives', 'compliance']])->assertSessionHasNoErrors();
        $this->assertSame(['objectives', 'compliance'], \App\Tenancy\TenantModules::defaults('professional'));
        $this->assertSame(['objectives', 'compliance'], \App\Tenancy\TenantModules::defaults('starter'));

        // A rejected selection is shown again for the edited plan only.
        $this->from($url)->post($url, ['plan' => 'enterprise', 'modules' => ['auditschedulelogs', 'objectives']])
            ->assertRedirect($url)->assertSessionHasErrors('modules');
        $xpath = $this->xpathFor($this->get($url)->assertOk()->assertSee('Audit schedule logs requires Audit management.')->getContent());
        $this->assertSame(['auditschedulelogs', 'objectives'], $this->checkedModules($xpath, 'enterprise'));
        $this->assertSame(['compliance', 'objectives'], $this->checkedModules($xpath, 'starter'));
        $this->assertSame(['compliance', 'objectives'], $this->checkedModules($xpath, 'professional'));
    }

    private function xpathFor($html)
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_use_internal_errors($previous);
        return new \DOMXPath($document);
    }

    private function checkedModules(\DOMXPath $xpath, $plan)
    {
        $keys = [];
        foreach ($xpath->query('//input[@type="checkbox"][@form="plan-defaults-' . $plan . '"][@checked]') as $box) { $keys[] = $box->getAttribute('value'); }
        return $keys;
    }
}
