<?php

namespace Tests\Feature\Tenancy;

use App\Http\Middleware\TrackModuleActivity;
use App\SuperAdmin;
use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantUsage;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantUsageTest extends TestCase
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
        Carbon::setTestNow();
        app(TenantContext::class)->end();
        DB::purge('usage_fixture');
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

    private function tenantDatabase()
    {
        config(['database.connections.usage_fixture' => ['driver' => 'sqlite', 'database' => $this->temporary . '/alpha.sqlite', 'prefix' => '', 'foreign_key_constraints' => false]]);
        return DB::connection('usage_fixture');
    }

    private function createVisitsTable($schema)
    {
        $schema->create('module_visits', function (Blueprint $table) {
            $table->id(); $table->string('module_name', 64); $table->unsignedBigInteger('user_id')->nullable();
            $table->date('visited_on'); $table->dateTime('visited_at');
        });
    }

    public function test_missing_usage_table_shows_a_quiet_state_instead_of_an_error()
    {
        $this->owner(); $tenant = Tenant::first();
        $this->get('http://devsaas.cgbod.test/tenants/' . $tenant->id)->assertOk()
            ->assertSee('data-tenant-usage="not_started"', false)->assertSee('Usage tracking hasn’t started for this workspace.', false);
        $tenant->update(['status' => 'pending', 'provisioned_at' => null]);
        $this->get('http://devsaas.cgbod.test/tenants/' . $tenant->id)->assertOk()->assertSee('Usage appears after the workspace is set up.');
        $tenant->update(['status' => 'active', 'provisioned_at' => now(), 'database_name' => $this->temporary . '/missing.sqlite']);
        $this->get('http://devsaas.cgbod.test/tenants/' . $tenant->id)->assertOk()->assertSee('data-tenant-usage="unavailable"', false);
    }

    public function test_recorded_visits_appear_in_weekly_totals_without_names()
    {
        $this->owner(); $tenant = Tenant::first();
        $tenant->update(['enabled_modules' => ['objectives', 'riskmanagement', 'calibration', 'esg_scoring']]);
        $db = $this->tenantDatabase();
        $this->createVisitsTable($db->getSchemaBuilder());
        $visit = function ($module, $user, $daysAgo) use ($db) {
            $at = now()->subDays($daysAgo);
            $db->table('module_visits')->insert(['module_name' => $module, 'user_id' => $user, 'visited_on' => $at->toDateString(), 'visited_at' => $at->format('Y-m-d H:i:s')]);
        };
        $visit('riskmanagement', 1, 0); $visit('riskmanagement', 2, 0); $visit('riskmanagement', 1, 6);
        $visit('objectives', 3, 2); $visit('riskmanagement', 1, 9); $visit('unknown_module', 1, 0);
        $db->getSchemaBuilder()->create('viewlogs', function (Blueprint $table) {
            $table->id(); $table->string('name')->nullable(); $table->string('email')->nullable(); $table->string('last_login_date')->nullable(); $table->string('type')->nullable();
        });
        $db->table('viewlogs')->insert([
            ['name' => 'Hidden Person', 'email' => 'hidden.person@example.test', 'last_login_date' => now()->format('d-m-Y'), 'type' => 'web'],
            ['name' => 'Hidden Person', 'email' => 'hidden.person@example.test', 'last_login_date' => now()->subDays(1)->format('d-m-Y'), 'type' => 'web'],
            ['name' => 'Old Login', 'email' => 'old@example.test', 'last_login_date' => now()->subDays(8)->format('d-m-Y'), 'type' => 'web'],
        ]);
        DB::purge('usage_fixture');

        $usage = TenantUsage::summary($tenant->fresh());
        $this->assertSame('ok', $usage['state']);
        $this->assertSame(4, $usage['total']);
        $this->assertSame(['riskmanagement', 'objectives'], array_column($usage['modules'], 'key'));
        $this->assertSame(3, $usage['modules'][0]['total']);
        $this->assertSame(2, $usage['modules'][0]['days'][now()->toDateString()]);
        $this->assertSame(3, $usage['users']);
        $this->assertSame(['Calibration'], $usage['unused']);
        $this->assertSame(['ESG Scoring'], $usage['untracked']);
        $this->assertSame(2, $usage['signin_total']);

        $this->get('http://devsaas.cgbod.test/tenants/' . $tenant->id)->assertOk()
            ->assertSee('data-tenant-usage="ok"', false)->assertSee('<strong>4</strong> module visits', false)
            ->assertSee('Risk management')->assertSee('Enabled, no visits this week')
            ->assertDontSee('Hidden Person')->assertDontSee('hidden.person@example.test');
    }

    public function test_tracking_records_page_views_once_per_window_and_ignores_background_requests()
    {
        $db = DB::connection((new \App\ModuleActivity)->getConnectionName());
        $schema = $db->getSchemaBuilder();
        if (!$schema->hasTable('users')) { $schema->create('users', function (Blueprint $t) { $t->id(); $t->string('email'); $t->softDeletes(); }); }
        if (!$schema->hasTable('module_activity')) { $schema->create('module_activity', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->string('module_name'); $t->timestamp('last_accessed_at')->nullable(); $t->timestamps(); }); }
        $userId = $db->table('users')->insertGetId(['email' => 'member@example.test']);
        $user = new \App\User(); $user->forceFill(['id' => $userId, 'email' => 'member@example.test']);
        Auth::shouldUse('web'); Auth::guard('web')->setUser($user);

        $run = function ($ajax = false, $response = null) {
            $request = Request::create('http://tenant.alpha.cgbod.test/user/risks', 'GET');
            if ($ajax) { $request->headers->set('X-Requested-With', 'XMLHttpRequest'); }
            $route = (new Route('GET', 'user/risks', ['uses' => UsageFixtures\RiskController::class . '@index']))->setContainer(app());
            $route->bind($request);
            $request->setRouteResolver(function () use ($route) { return $route; });
            return (new TrackModuleActivity)->handle($request, function () use ($response) { return $response ?: response('<p>page</p>'); });
        };

        $this->assertSame(200, $run()->getStatusCode()); // no module_visits table yet: page still served
        $this->assertSame(1, $db->table('module_activity')->where('module_name', 'riskmanagement')->count());
        if (!$schema->hasTable('module_visits')) { $this->createVisitsTable($schema); }
        $run(); $run(); $run(true); $run(false, response()->json(['ok' => true]));
        $this->assertSame(1, $db->table('module_visits')->count());
        $this->assertSame(['riskmanagement', $userId], [$db->table('module_visits')->value('module_name'), (int) $db->table('module_visits')->value('user_id')]);
        Carbon::setTestNow(now()->addMinutes(31));
        $run();
        $this->assertSame(2, $db->table('module_visits')->count());
        $this->assertSame(1, $db->table('module_activity')->where('module_name', 'riskmanagement')->count());
    }
}

namespace Tests\Feature\Tenancy\UsageFixtures;

class RiskController
{
    public function index() { return '<p>page</p>'; }
}
