<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class TenantReadinessTest extends TestCase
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

    private function tenant() { return Tenant::first(); }

    private function network($mutate = null)
    {
        config(['tenancy.readiness.key' => str_repeat('r', 64)]);
        $this->app->instance(\App\Tenancy\ReadinessDns::class, \Mockery::mock(\App\Tenancy\ReadinessDns::class)->shouldReceive('resolve')->andReturn(['8.8.8.8'])->getMock());
        $transport = \Mockery::mock(\App\Tenancy\ReadinessTransport::class);
        $transport->shouldReceive('probe')->andReturnUsing(function ($host, $ip, $headers) use ($mutate) {
            $this->assertSame('8.8.8.8', $ip);
            $payload = ['version' => 1, 'tenant' => (int) $this->tenant()->id, 'host' => $host, 'node' => 'local',
                'challenge' => $headers['X-CGBOD-Readiness-Challenge'] ?? '', 'time' => $headers['X-CGBOD-Readiness-Time'] ?? '', 'status' => 'ready'];
            $response = ['status' => 200, 'payload' => $payload];
            if ($mutate) { $response = $mutate($response); }
            $body = $response['body'] ?? json_encode($response['payload'], JSON_UNESCAPED_SLASHES);
            return ['status' => $response['status'], 'body' => $body, 'signature' => $response['signature'] ?? hash_hmac('sha256', $body, config('tenancy.readiness.key'))];
        });
        $this->app->instance(\App\Tenancy\ReadinessTransport::class, $transport);
    }

    private function record()
    {
        return \Illuminate\Support\Facades\DB::connection('saas_central')->table('saas_readiness_checks')->where('tenant_id', $this->tenant()->id)->first();
    }

    public function test_only_fresh_complete_matching_results_are_ready()
    {
        $this->network(); $service = app(\App\Tenancy\TenantReadiness::class); $tenant = $this->tenant();
        $this->assertTrue($service->check($tenant, 1));
        $this->assertSame('ready', $service::summary($tenant, $this->record()));
        $this->assertSame('active', $tenant->fresh()->status);
        $this->assertStringNotContainsString(config('tenancy.readiness.key'), json_encode($this->record()));
        $old = $this->record(); $old->checked_at = now()->subMinutes(16)->toDateTimeString();
        $this->assertSame('stale', $service::summary($tenant, $old));
        $wrong = $this->record(); $wrong->hostname = 'other.cgbod.test';
        $this->assertSame('stale', $service::summary($tenant, $wrong));
        $tenant->status = 'suspended'; $this->assertSame('blocked', $service::summary($tenant, $this->record()));
        $tenant->status = 'active'; $tenant->hosting_node = 'europe';
        $this->assertSame('stale', $service::summary($tenant, $this->record()));
    }

    #[DataProvider('unsafeAddresses')]
    public function test_dns_cannot_probe_private_reserved_or_mixed_addresses($addresses)
    {
        $dns = \Mockery::mock(\App\Tenancy\ReadinessDns::class); $dns->shouldReceive('resolve')->once()->andReturn($addresses);
        $this->app->instance(\App\Tenancy\ReadinessDns::class, $dns);
        $transport = \Mockery::mock(\App\Tenancy\ReadinessTransport::class); $transport->shouldNotReceive('probe');
        $this->app->instance(\App\Tenancy\ReadinessTransport::class, $transport);
        $this->assertFalse(app(\App\Tenancy\TenantReadiness::class)->check($this->tenant(), 1));
        $this->assertSame('failed', $this->record()->dns_status);
        $this->assertSame('not_checked', $this->record()->https_status);
    }

    public static function unsafeAddresses()
    {
        return [[['127.0.0.1']], [['169.254.169.254']], [['10.0.0.1']], [['100.64.0.1']], [['192.0.2.1']], [['::1']], [['::ffff:127.0.0.1']], [['fc00::1']], [['fe80::1']], [['2001:db8::1']], [['8.8.8.8', '10.0.0.1']], [[]]];
    }

    #[DataProvider('invalidApplications')]
    public function test_https_success_does_not_hide_an_invalid_application_response($case)
    {
        $this->network(function ($response) use ($case) {
            if ($case === 'redirect') { $response['status'] = 302; }
            elseif ($case === 'wrong_tenant') { $response['payload']['tenant'] = 999; }
            elseif ($case === 'wrong_node') { $response['payload']['node'] = 'other'; }
            elseif ($case === 'old_challenge') { $response['payload']['challenge'] = str_repeat('0', 64); }
            elseif ($case === 'bad_signature') { $response['signature'] = 'invalid'; }
            elseif ($case === 'bad_json') { $response['body'] = '<html>another application</html>'; }
            elseif ($case === 'large') { $response['body'] = str_repeat('x', 4097); }
            elseif ($case === 'unavailable') { $response['status'] = 503; $response['payload']['status'] = 'unavailable'; }
            return $response;
        });
        $this->assertFalse(app(\App\Tenancy\TenantReadiness::class)->check($this->tenant(), 1));
        $this->assertSame('passed', $this->record()->https_status);
        $this->assertSame('failed', $this->record()->app_status);
    }

    public static function invalidApplications() { return array_map(function ($case) { return [$case]; }, ['redirect', 'wrong_tenant', 'wrong_node', 'old_challenge', 'bad_signature', 'bad_json', 'large', 'unavailable']); }

    public function test_https_failure_is_separate_and_does_not_disclose_transport_errors()
    {
        $this->network();
        $mock = \Mockery::mock(\App\Tenancy\ReadinessTransport::class); $mock->shouldReceive('probe')->once()->andThrow(new \RuntimeException('private certificate path secret material'));
        $this->app->instance(\App\Tenancy\ReadinessTransport::class, $mock);
        $this->assertFalse(app(\App\Tenancy\TenantReadiness::class)->check($this->tenant(), 1));
        $this->assertSame('passed', $this->record()->dns_status); $this->assertSame('failed', $this->record()->https_status);
        $this->assertStringNotContainsString('secret material', json_encode($this->record()));
    }

    public function test_oversized_application_response_does_not_misreport_tls_failure()
    {
        $this->network();
        $transport = \Mockery::mock(\App\Tenancy\ReadinessTransport::class);
        $transport->shouldReceive('probe')->once()->andThrow(new \App\Tenancy\ReadinessResponseTooLarge('too large'));
        $this->app->instance(\App\Tenancy\ReadinessTransport::class, $transport);
        $this->assertFalse(app(\App\Tenancy\TenantReadiness::class)->check($this->tenant(), 1));
        $this->assertSame('passed', $this->record()->https_status); $this->assertSame('failed', $this->record()->app_status);
    }

    public function test_missing_key_is_not_application_success_and_suspension_skips_network()
    {
        $this->network(); config(['tenancy.readiness.key' => '']);
        $this->assertFalse(app(\App\Tenancy\TenantReadiness::class)->check($this->tenant(), 1));
        $this->assertSame('not_configured', $this->record()->app_status);
        $tenant = $this->tenant(); $tenant->update(['status' => 'suspended']);
        $this->assertFalse(app(\App\Tenancy\TenantReadiness::class)->check($tenant, 2));
        $this->assertSame('blocked', $this->record()->status); $this->assertSame('not_checked', $this->record()->dns_status);
    }

    public function test_result_is_stale_if_configuration_changes_during_check()
    {
        $this->network(function ($response) { $this->tenant()->update(['status' => 'suspended']); return $response; });
        $this->assertFalse(app(\App\Tenancy\TenantReadiness::class)->check($this->tenant(), 1));
        $this->assertSame('stale', $this->record()->status);
    }

    public function test_result_is_stale_if_hostname_configuration_changes_during_check()
    {
        $this->network(function ($response) { config(['tenancy.base_domain' => 'changed.test']); return $response; });
        $this->assertFalse(app(\App\Tenancy\TenantReadiness::class)->check($this->tenant(), 1));
        $this->assertSame('stale', $this->record()->status);
    }

    #[DataProvider('checkRoles')]
    public function test_readiness_action_permissions_and_password_free_queue($role, $allowed)
    {
        $this->owner($role); $tenant = $this->tenant();
        $response = $this->post('http://devsaas.cgbod.test/tenants/' . $tenant->id . '/operations', ['type' => 'check_readiness']);
        if (!$allowed) { $response->assertForbidden(); return; }
        $response->assertSessionHasNoErrors();
        $this->assertSame('queued', $this->record()->status);
        $operation = \Illuminate\Support\Facades\DB::connection('saas_central')->table('saas_operations')->first();
        $this->assertNull($operation->password_hash);
        $this->network(); app(\App\Tenancy\TenantOperations::class)->process();
        $this->assertSame('passed', $this->record()->status);
        $this->get('http://devsaas.cgbod.test/tenants/' . $tenant->id)->assertOk()->assertSee('Workspace readiness')->assertSee('core database and owner-account checks passed.', false);
    }

    public static function checkRoles() { return [['owner', true], ['operator', true], ['support', true], ['billing', false], ['read_only', false]]; }

    public function test_cancelled_and_interrupted_checks_never_stay_ready()
    {
        $tenant = $this->tenant(); $service = app(\App\Tenancy\TenantOperations::class);
        $id = $service->enqueue($tenant, 'check_readiness'); $service->cancel($tenant, $id);
        $this->assertSame('cancelled', $this->record()->status);
        $id = $service->enqueue($tenant, 'check_readiness');
        \Illuminate\Support\Facades\DB::connection('saas_central')->table('saas_operations')->where('id', $id)->update(['status' => 'running']);
        $service->reconcile(); $this->assertSame('interrupted', $this->record()->status);
    }

    public function test_dns_automation_keeps_dns_success_separate_from_readiness_failure()
    {
        $this->network(function ($response) { $response['payload']['node'] = 'wrong-node'; return $response; });
        config(['tenancy.readiness.automatic' => true]);
        $dns = \Mockery::mock(\App\Tenancy\CloudflareDns::class); $dns->shouldReceive('markQueued')->once(); $dns->shouldReceive('sync')->once()->andReturn(true);
        $this->app->instance(\App\Tenancy\CloudflareDns::class, $dns);
        $service = app(\App\Tenancy\TenantOperations::class); $id = $service->enqueue($this->tenant(), 'sync_dns'); $service->process();
        $this->assertDatabaseHas('saas_operations', ['id' => $id, 'status' => 'succeeded'], 'saas_central');
        $this->assertSame('failed', $this->record()->status);
    }

    public function test_provisioning_success_does_not_claim_readiness_when_application_check_fails()
    {
        $tenant = $this->tenant(); $tenant->update(['status' => 'pending', 'provisioned_at' => null]);
        $this->network(function ($response) { $response['signature'] = 'invalid'; return $response; });
        config(['tenancy.readiness.automatic' => true]);
        $provisioner = \Mockery::mock(\App\Tenancy\TenantProvisioner::class);
        $provisioner->shouldReceive('provision')->once()->andReturnUsing(function ($customer) { $customer->update(['status' => 'active', 'provisioned_at' => now()]); });
        $this->app->instance(\App\Tenancy\TenantProvisioner::class, $provisioner);
        $dns = \Mockery::mock(\App\Tenancy\CloudflareDns::class); $dns->shouldReceive('automatic')->once()->andReturn(false);
        $this->app->instance(\App\Tenancy\CloudflareDns::class, $dns);
        $service = app(\App\Tenancy\TenantOperations::class); $id = $service->enqueue($tenant, 'provision', 'owner-password-2026'); $service->process();
        $this->assertDatabaseHas('saas_operations', ['id' => $id, 'status' => 'succeeded'], 'saas_central');
        $this->assertSame('failed', $this->record()->status);
        $this->assertSame('failed', \App\Tenancy\TenantReadiness::summary($tenant->fresh(), $this->record()));
    }

    public function test_batch_command_queues_only_local_eligible_work_and_does_not_probe_inline()
    {
        $transport = \Mockery::mock(\App\Tenancy\ReadinessTransport::class); $transport->shouldNotReceive('probe');
        $this->app->instance(\App\Tenancy\ReadinessTransport::class, $transport);
        $this->assertSame(1, \Illuminate\Support\Facades\Artisan::call('tenants:check-readiness'));
        $this->assertSame(0, \Illuminate\Support\Facades\Artisan::call('tenants:check-readiness', ['--all' => true]));
        $this->assertSame('queued', $this->record()->status);
        $this->assertSame(0, \Illuminate\Support\Facades\Artisan::call('tenants:check-readiness', ['--tenant' => 'alpha']));
        $this->assertSame(1, \Illuminate\Support\Facades\DB::connection('saas_central')->table('saas_operations')->count());
    }

    private function signedHeaders($host = 'tenant.alpha.cgbod.test', $time = null)
    {
        config(['tenancy.readiness.key' => str_repeat('r', 64)]);
        $time = $time ?? (string) time(); $challenge = str_repeat('a', 64);
        return ['X-CGBOD-Readiness-Challenge' => $challenge, 'X-CGBOD-Readiness-Time' => $time,
            'X-CGBOD-Readiness-Signature' => \App\Tenancy\TenantReadiness::requestSignature($host, $challenge, $time, config('tenancy.readiness.key'))];
    }

    private function healthyDatabase()
    {
        $context = app(TenantContext::class); $context->activate($this->tenant());
        foreach (['users', 'admins'] as $table) {
            \Illuminate\Support\Facades\Schema::create($table, function ($t) { $t->increments('id'); $t->string('email'); $t->string('password'); $t->integer('approved'); $t->integer('type'); });
            \Illuminate\Support\Facades\DB::table($table)->insert(['email' => 'alpha@example.test', 'password' => 'shared-owner-hash', 'approved' => 1, 'type' => 1]);
        }
        \Illuminate\Support\Facades\Schema::create('companysize', function ($t) { $t->integer('id'); });
        \Illuminate\Support\Facades\DB::table('companysize')->insert(['id' => 1]);
        $context->end();
    }

    public function test_signed_probe_is_stateless_module_independent_and_bound_to_tenant()
    {
        $this->healthyDatabase(); $tenant = $this->tenant(); $tenant->update(['enabled_modules' => []]);
        $headers = $this->signedHeaders();
        $response = $this->get('http://tenant.alpha.cgbod.test/_cgbod/ready', $headers)->assertOk()->assertJson(['status' => 'ready', 'tenant' => $tenant->id, 'node' => 'local']);
        $this->assertSame(hash_hmac('sha256', $response->getContent(), config('tenancy.readiness.key')), $response->headers->get('X-CGBOD-Readiness-Signature'));
        $response->assertHeader('Cache-Control', 'no-store, private')->assertDontSee('alpha@example.test')->assertDontSee('shared-owner-hash');
        $this->assertFalse($response->headers->has('Set-Cookie'));
        $this->assertNull(app(TenantContext::class)->tenant);
    }

    public function test_unauthenticated_expired_and_invalid_probes_disclose_nothing()
    {
        $this->get('http://tenant.alpha.cgbod.test/_cgbod/ready')->assertNotFound();
        $headers = $this->signedHeaders('tenant.alpha.cgbod.test', (string) (time() - 120));
        $this->get('http://tenant.alpha.cgbod.test/_cgbod/ready', $headers)->assertNotFound();
        $headers = $this->signedHeaders('different.cgbod.test');
        $this->get('http://tenant.alpha.cgbod.test/_cgbod/ready', $headers)->assertNotFound();
        $this->get('http://devsaas.cgbod.test/_cgbod/ready', $this->signedHeaders('devsaas.cgbod.test'))->assertNotFound();
    }

    public function test_signed_probe_returns_generic_unavailable_when_core_tables_fail()
    {
        $this->get('http://tenant.alpha.cgbod.test/_cgbod/ready', $this->signedHeaders())->assertStatus(503)->assertJson(['status' => 'unavailable'])->assertDontSee('SQLSTATE')->assertDontSee('password');
    }
    public function test_probe_rejects_inconsistent_owner_accounts()
    {
        $this->healthyDatabase(); $context = app(TenantContext::class); $context->activate($this->tenant());
        \Illuminate\Support\Facades\DB::table('admins')->update(['password' => 'different-owner-hash']); $context->end();
        $this->get('http://tenant.alpha.cgbod.test/_cgbod/ready', $this->signedHeaders())->assertStatus(503)->assertJson(['status' => 'unavailable'])->assertDontSee('different-owner-hash');
    }

    public function test_signed_probe_accepts_admins_table_without_approved_column()
    {
        $this->healthyDatabase(); $context = app(TenantContext::class); $context->activate($this->tenant());
        \Illuminate\Support\Facades\Schema::table('admins', function ($t) { $t->dropColumn('approved'); });
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('admins', 'approved')); $context->end();
        $this->get('http://tenant.alpha.cgbod.test/_cgbod/ready', $this->signedHeaders())->assertOk()->assertJson(['status' => 'ready']);
    }

    public function test_signed_probe_still_rejects_unapproved_owner_in_users()
    {
        $this->healthyDatabase(); $context = app(TenantContext::class); $context->activate($this->tenant());
        \Illuminate\Support\Facades\Schema::table('admins', function ($t) { $t->dropColumn('approved'); });
        \Illuminate\Support\Facades\DB::table('users')->update(['approved' => 0]); $context->end();
        $this->get('http://tenant.alpha.cgbod.test/_cgbod/ready', $this->signedHeaders())->assertStatus(503)->assertJson(['status' => 'unavailable']);
    }
}
