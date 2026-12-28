<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class TenantDeletionTest extends TestCase
{
    private $temporary;
    private $zone = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
    private $record = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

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
        config(['tenancy.readiness.automatic' => false, 'tenancy.require_mfa' => false]);
        $this->temporary = sys_get_temp_dir() . '/cgbod-delete-' . bin2hex(random_bytes(8));
        mkdir($this->temporary, 0750, true);
        config(['tenancy.storage_root' => $this->temporary . '/storage', 'tenancy.backup_path' => $this->temporary . '/backups']);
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
        ] as $file => $class) { require_once database_path('migrations/central/' . $file); (new $class)->up(); }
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

    private function tenant($slug, $status, $provisioned = false)
    {
        $database = $this->temporary . '/' . $slug . '.sqlite';
        file_put_contents($database, 'tenant data for ' . $slug);
        return Tenant::create(['name' => ucfirst($slug), 'slug' => $slug, 'database_name' => $database, 'owner_email' => $slug . '@example.test',
            'plan' => 'starter', 'status' => $status, 'provisioned_at' => $provisioned ? now() : null]);
    }

    private function url($tenant) { return 'http://devsaas.cgbod.test/tenants/' . $tenant->id; }

    private function backups()
    {
        return glob($this->temporary . '/backups/*.gz') ?: [];
    }

    public function test_failed_tenant_is_backed_up_deleted_and_the_slug_is_freed()
    {
        $admin = $this->admin();
        $tenant = $this->tenant('tata', 'failed');
        $other = $this->tenant('keep', 'active', true);
        $db = DB::connection('saas_central');
        foreach ([$tenant->id, $other->id] as $id) {
            $db->table('saas_operations')->insert(['tenant_id' => $id, 'hosting_node' => 'local', 'type' => 'provision', 'status' => 'failed', 'created_at' => now(), 'updated_at' => now()]);
            $db->table('saas_events')->insert(['tenant_id' => $id, 'event' => 'registered', 'created_at' => now()]);
        }
        $files = $this->temporary . '/storage/tata'; mkdir($files, 0750, true); file_put_contents($files . '/note.txt', 'upload');
        $this->delete($this->url($tenant), ['confirm_slug' => 'tata'])
            ->assertRedirect('http://devsaas.cgbod.test/tenants')->assertSessionHas('status');
        $this->assertNull(Tenant::where('slug', 'tata')->first());
        $this->assertFileDoesNotExist($this->temporary . '/tata.sqlite');
        $backups = $this->backups();
        $this->assertCount(1, $backups);
        $this->assertSame('tenant data for tata', gzdecode(file_get_contents($backups[0])));
        $this->assertSame(0, $db->table('saas_operations')->where('tenant_id', $tenant->id)->count());
        $this->assertSame(0, $db->table('saas_events')->where('tenant_id', $tenant->id)->count());
        $this->assertSame(1, $db->table('saas_operations')->where('tenant_id', $other->id)->count());
        $this->assertNotNull(Tenant::where('slug', 'keep')->first());
        $this->assertFileExists($this->temporary . '/keep.sqlite');
        $this->assertDirectoryDoesNotExist($files);
        $this->assertCount(1, glob($this->temporary . '/backups/tata-*-files/note.txt'));
        $audit = $db->table('saas_security_events')->where('event', 'tenant_deleted')->first();
        $this->assertSame($admin->id, (int) $audit->actor_id);
        $this->assertStringContainsString('"slug":"tata"', $audit->details);
        $this->assertStringContainsString('tata-', $audit->details);
        $again = app(\App\Tenancy\TenantManager::class)->register(['name' => 'Tata again', 'slug' => 'tata', 'owner_email' => 'tata@example.test', 'plan' => 'starter']);
        $this->assertSame('tata', $again->slug);
    }

    public function test_wrong_or_missing_slug_deletes_nothing()
    {
        $this->admin();
        $tenant = $this->tenant('tata', 'failed');
        $this->from($this->url($tenant))->delete($this->url($tenant), ['confirm_slug' => 'Tata'])->assertSessionHasErrors('confirm_slug');
        $this->from($this->url($tenant))->delete($this->url($tenant), [])->assertSessionHasErrors('confirm_slug');
        $this->assertNotNull(Tenant::find($tenant->id));
        $this->assertFileExists($this->temporary . '/tata.sqlite');
        $this->assertSame([], $this->backups());
    }

    public function test_provisioned_tenant_must_be_suspended_first()
    {
        $this->admin();
        $tenant = $this->tenant('waraq', 'active', true);
        $this->from($this->url($tenant))->delete($this->url($tenant), ['confirm_slug' => 'waraq'])->assertSessionHasErrors('delete');
        $this->assertStringContainsString('Suspend this tenant first', session('errors')->first('delete'));
        $this->assertNotNull(Tenant::find($tenant->id));
        $this->assertFileExists($this->temporary . '/waraq.sqlite');
        $tenant->update(['status' => 'suspended']);
        $this->delete($this->url($tenant), ['confirm_slug' => 'waraq'])->assertRedirect('http://devsaas.cgbod.test/tenants');
        $this->assertNull(Tenant::find($tenant->id));
        $this->assertCount(1, $this->backups());
    }

    public function test_platform_tenant_is_never_deletable()
    {
        $this->admin();
        $tenant = $this->tenant('admin', 'failed');
        $this->from($this->url($tenant))->delete($this->url($tenant), ['confirm_slug' => 'admin'])->assertSessionHasErrors('delete');
        $this->assertNotNull(Tenant::find($tenant->id));
        $this->assertFileExists($this->temporary . '/admin.sqlite');
        $this->assertSame([], $this->backups());
    }

    #[DataProvider('rolesWithoutDeletePermission')]
    public function test_only_the_owner_role_has_the_delete_permission($role)
    {
        $tenant = $this->tenant('tata', 'failed');
        $this->admin($role);
        $this->delete($this->url($tenant), ['confirm_slug' => 'tata'])->assertForbidden();
        $this->assertNotNull(Tenant::find($tenant->id));
        $this->assertFileExists($this->temporary . '/tata.sqlite');
        $this->assertSame([], $this->backups());
    }

    public static function rolesWithoutDeletePermission()
    {
        return [['operator'], ['support'], ['billing'], ['read_only']];
    }

    public function test_delete_action_is_offered_to_the_owner()
    {
        $tenant = $this->tenant('tata', 'failed');
        $this->admin('owner');
        $this->get('http://devsaas.cgbod.test/tenants')->assertOk()->assertSee('Delete tenant')->assertSee('data-delete-confirm="tata"', false);
        $this->get($this->url($tenant))->assertOk()->assertSee('Delete tenant');
    }

    public function test_delete_action_is_hidden_from_other_roles()
    {
        $tenant = $this->tenant('tata', 'failed');
        $this->admin('operator');
        $this->get('http://devsaas.cgbod.test/tenants')->assertOk()->assertDontSee('Delete tenant');
        $this->get($this->url($tenant))->assertOk()->assertDontSee('Delete tenant');
    }

    public function test_queued_actions_are_cancelled_and_stale_running_ones_do_not_block()
    {
        $this->admin();
        $tenant = $this->tenant('tata', 'failed');
        $db = DB::connection('saas_central');
        foreach (['queued', 'running'] as $status) {
            $db->table('saas_operations')->insert(['tenant_id' => $tenant->id, 'hosting_node' => 'local', 'type' => 'check_readiness', 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->delete($this->url($tenant), ['confirm_slug' => 'tata'])->assertRedirect('http://devsaas.cgbod.test/tenants');
        $this->assertNull(Tenant::find($tenant->id));
        $this->assertSame(0, $db->table('saas_operations')->where('tenant_id', $tenant->id)->count());
    }

    public function test_backup_failure_aborts_without_deleting_anything()
    {
        $this->admin();
        $tenant = $this->tenant('tata', 'failed');
        file_put_contents($this->temporary . '/not-a-folder', 'x');
        config(['tenancy.backup_path' => $this->temporary . '/not-a-folder/backups']);
        $this->from($this->url($tenant))->delete($this->url($tenant), ['confirm_slug' => 'tata'])->assertSessionHasErrors('delete');
        $this->assertNotNull(Tenant::find($tenant->id));
        $this->assertFileExists($this->temporary . '/tata.sqlite');
    }

    public function test_only_the_record_created_by_the_app_is_removed_from_cloudflare()
    {
        $this->admin();
        $tenant = $this->tenant('tata', 'failed');
        $hostname = parse_url($tenant->url(), PHP_URL_HOST);
        $db = DB::connection('saas_central');
        $db->table('saas_cloudflare')->insert(['id' => 1, 'zone_id' => $this->zone, 'encrypted_token' => Crypt::encryptString('test-only-token'),
            'automatic' => true, 'targets' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
        $db->table('saas_dns_records')->insert(['tenant_id' => $tenant->id, 'hostname' => $hostname, 'hosting_node' => 'local', 'status' => 'succeeded',
            'zone_id' => $this->zone, 'record_id' => $this->record, 'message' => '', 'created_at' => now(), 'updated_at' => now()]);
        $calls = [];
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(function ($request) use (&$calls, $hostname) {
            $calls[] = $request->method() . ' ' . $request->url();
            $body = $request->method() === 'GET' ? ['success' => true, 'result' => ['id' => $this->record, 'name' => $hostname, 'type' => 'A']] : ['success' => true, 'result' => ['id' => $this->record]];
            return new \GuzzleHttp\Promise\FulfilledPromise(new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode($body)));
        });
        $this->delete($this->url($tenant), ['confirm_slug' => 'tata'])->assertRedirect('http://devsaas.cgbod.test/tenants');
        $record = 'https://api.cloudflare.com/client/v4/zones/' . $this->zone . '/dns_records/' . $this->record;
        $this->assertSame(['GET ' . $record, 'DELETE ' . $record], $calls);
        $this->assertNull(Tenant::find($tenant->id));
        $this->assertSame(0, $db->table('saas_dns_records')->count());
    }

    public function test_dns_failure_still_deletes_and_warns()
    {
        $this->admin();
        $tenant = $this->tenant('tata', 'failed');
        $db = DB::connection('saas_central');
        $db->table('saas_cloudflare')->insert(['id' => 1, 'zone_id' => $this->zone, 'encrypted_token' => Crypt::encryptString('test-only-token'),
            'automatic' => true, 'targets' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
        $db->table('saas_dns_records')->insert(['tenant_id' => $tenant->id, 'hostname' => 'x', 'hosting_node' => 'local', 'status' => 'succeeded',
            'zone_id' => $this->zone, 'record_id' => $this->record, 'message' => '', 'created_at' => now(), 'updated_at' => now()]);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(function () {
            return new \GuzzleHttp\Promise\FulfilledPromise(new \GuzzleHttp\Psr7\Response(500, ['Content-Type' => 'application/json'], json_encode(['success' => false])));
        });
        $this->delete($this->url($tenant), ['confirm_slug' => 'tata'])->assertRedirect('http://devsaas.cgbod.test/tenants');
        $this->assertNull(Tenant::find($tenant->id));
        $this->assertStringContainsString('Warning', session('status'));
        $this->assertStringContainsString('DNS record was not removed', session('status'));
    }

    public function test_deletion_requires_platform_login()
    {
        $tenant = $this->tenant('tata', 'failed');
        $this->delete($this->url($tenant), ['confirm_slug' => 'tata'])->assertRedirect('http://devsaas.cgbod.test/login');
        $this->assertNotNull(Tenant::find($tenant->id));
    }
}
