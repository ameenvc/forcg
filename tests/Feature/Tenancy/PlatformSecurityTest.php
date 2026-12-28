<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\PlatformAccess;
use App\Tenancy\PlatformMfa;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class PlatformSecurityTest extends TestCase
{
    private $base = 'https://devsaas.cgbod.test';

    public function createApplication()
    {
        foreach ($this->environment() as $key => $value) { $_ENV[$key] = $_SERVER[$key] = $value; }
        return parent::createApplication();
    }

    private function environment()
    {
        return ['TENANCY_ENABLED' => 'true', 'TENANCY_SOURCE_CONNECTION' => 'sqlite',
            'TENANCY_BASE_DOMAIN' => 'cgbod.test', 'TENANCY_TENANT_BASE_DOMAIN' => 'cgbod.test',
            'TENANCY_ADMIN_DOMAIN' => 'devsaas.cgbod.test', 'TENANCY_HOST_PREFIX' => '',
            'TENANCY_NODE_ID' => 'local', 'APP_URL' => $this->base,
            'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA='];
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['tenancy.readiness.automatic' => false]);
        config(['tenancy.require_mfa' => true]);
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
        parent::tearDown();
        foreach (array_keys($this->environment()) as $key) { unset($_ENV[$key], $_SERVER[$key]); }
    }

    private function admin($role = 'owner', $email = 'owner@example.test')
    {
        $admin = new SuperAdmin(['name' => 'Platform', 'email' => $email, 'password' => Hash::make('platform-password-2026')]);
        $admin->forceFill(['platform_role' => $role])->save();
        return $admin->fresh();
    }

    private function verified(SuperAdmin $admin, $at = null)
    {
        $secret = app(PlatformMfa::class)->newSecret();
        $admin->forceFill(['mfa_secret' => Crypt::encryptString($secret), 'mfa_confirmed_at' => now()])->save();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.mfa_id' => $admin->id,
            'saas.mfa_version' => $admin->security_version, 'saas.auth_version' => $admin->security_version, 'saas.mfa_at' => $at ?? time()]);
        return $secret;
    }

    public function test_password_login_cannot_access_platform_or_mutate_before_mfa()
    {
        $this->admin();
        $this->post($this->base . '/login', ['email' => 'owner@example.test', 'password' => 'platform-password-2026'])->assertRedirect($this->base . '/security/mfa');
        $this->get($this->base . '/tenants')->assertRedirect($this->base . '/security/mfa');
        $this->post($this->base . '/settings/cloudflare', [])->assertRedirect($this->base . '/security/mfa');
        $this->get($this->base . '/security/mfa')->assertOk()->assertSee('Set up two-factor authentication')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_enrollment_encrypts_secret_recovery_codes_are_hashed_and_shown_once()
    {
        $admin = $this->admin(); $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version'=>$admin->security_version]);
        $this->get($this->base . '/security/mfa')->assertOk();
        $secret = Crypt::decryptString(session('saas.enrollment.secret'));
        $code = (new Google2FA)->getCurrentOtp($secret);
        $this->post($this->base . '/security/mfa', ['code' => $code])->assertRedirect($this->base . '/security/recovery-codes');
        $admin->refresh();
        $this->assertNotSame($secret, $admin->mfa_secret);
        $this->assertSame($secret, Crypt::decryptString($admin->mfa_secret));
        $codes = session('saas.recovery_codes');
        $this->assertCount(8, $codes);
        $this->assertStringNotContainsString($codes[0], $admin->mfa_recovery_hashes);
        $this->assertArrayNotHasKey('mfa_secret', $admin->toArray());
        $this->get($this->base . '/security/recovery-codes')->assertSee($codes[0]);
        $this->get($this->base . '/security/recovery-codes')->assertRedirect($this->base . '/tenants');
        $this->get($this->base . '/tenants')->assertOk();
        $this->assertFalse(app(PlatformMfa::class)->verify($admin, $code));
        $this->assertTrue(app(PlatformMfa::class)->verify($admin, $codes[0]));
        $this->assertFalse(app(PlatformMfa::class)->verify($admin, $codes[0]));
    }

    public function test_invalid_code_is_not_flashed_and_verification_is_rate_limited()
    {
        $admin = $this->admin(); $this->verified($admin);
        for ($i = 0; $i < 5; $i++) {
            $this->post($this->base . '/security/mfa', ['code' => 'invalid-code'])->assertSessionHasErrors('code');
        }
        $this->assertFalse(session()->hasOldInput('code'));
        $this->post($this->base . '/security/mfa', ['code' => 'invalid-code'])->assertStatus(429);
        $this->post($this->base . '/logout');
        $this->post($this->base . '/login', ['email' => $admin->email, 'password' => 'platform-password-2026'])->assertRedirect($this->base . '/security/mfa');
    }

    public function test_read_only_account_cannot_create_administrators_configure_dns_or_register_tenants()
    {
        $admin = $this->admin('read_only'); $this->verified($admin);
        $this->get($this->base . '/tenants')->assertOk();
        $this->get($this->base . '/administrators')->assertForbidden();
        $this->post($this->base . '/administrators', [])->assertForbidden();
        $this->post($this->base . '/settings/cloudflare', [])->assertForbidden();
        $this->post($this->base . '/tenants', [])->assertForbidden();
    }

    public function test_billing_cannot_change_tenant_name_or_status_and_support_cannot_apply_dns()
    {
        $tenant = app(\App\Tenancy\TenantManager::class)->register(['name'=>'Waraq','slug'=>'waraq','owner_email'=>'owner@example.test','plan'=>'starter']);
        $tenant->update(['status'=>'active','provisioned_at'=>now()]);
        $billing = $this->admin('billing'); $this->verified($billing);
        $this->patch($this->base . '/tenants/' . $tenant->id, ['name'=>'Waraq','plan'=>'enterprise'])->assertRedirect();
        $this->assertSame('enterprise', $tenant->fresh()->plan);
        $this->patch($this->base . '/tenants/' . $tenant->id, ['name'=>'Changed','plan'=>'enterprise'])->assertForbidden();
        $this->patch($this->base . '/tenants/' . $tenant->id, ['name'=>'Waraq','plan'=>'enterprise','status'=>'suspended'])->assertForbidden();
        $this->post($this->base . '/logout');
        $support = $this->admin('support','support@example.test'); $this->verified($support);
        $this->post($this->base . '/tenants/' . $tenant->id . '/operations', ['type'=>'sync_dns'])->assertForbidden();
        $this->assertSame(0, DB::connection('saas_central')->table('saas_operations')->count());
    }

    public function test_sensitive_action_requires_recent_mfa_and_new_accounts_default_to_read_only()
    {
        $admin = $this->admin(); $this->verified($admin, time() - 1801);
        $data = ['name'=>'Support','email'=>'support@example.test','role'=>'support','password'=>'support-password-2026','password_confirmation'=>'support-password-2026'];
        $this->post($this->base . '/administrators', $data)->assertRedirect($this->base . '/security/mfa');
        $this->assertSame(1, SuperAdmin::count());
        $this->withSession(['saas.mfa_at'=>time()]);
        $this->post($this->base . '/administrators', $data)->assertRedirect();
        $this->assertSame('support', SuperAdmin::where('email','support@example.test')->value('platform_role'));
        $plain = SuperAdmin::create(['name'=>'Default','email'=>'default@example.test','password'=>Hash::make('default-password')]);
        $this->assertSame('read_only', $plain->fresh()->platform_role);
    }

    public function test_owner_cannot_remove_own_access_and_changed_account_sessions_are_revoked()
    {
        $admin = $this->admin(); $this->verified($admin);
        $this->patch($this->base . '/administrators/' . $admin->id, ['role'=>'read_only','enabled'=>1])->assertSessionHasErrors('role');
        $this->assertSame('owner', $admin->fresh()->platform_role);
        $other = $this->admin('support','other@example.test');
        $this->patch($this->base . '/administrators/' . $other->id, ['role'=>'read_only','enabled'=>0])->assertRedirect();
        $this->assertFalse($other->fresh()->platform_enabled);
        $this->assertSame(2, $other->fresh()->security_version);
        $this->get($this->base . '/security/events')->assertOk()->assertSee('administrator changed');
        $admin->forceFill(['security_version'=>2])->save();
        $this->get($this->base . '/tenants')->assertRedirect($this->base . '/login');
    }

    public function test_disabled_account_cannot_log_in_and_unknown_roles_have_no_permissions()
    {
        $admin = $this->admin(); $admin->forceFill(['platform_enabled'=>false])->save();
        $this->post($this->base . '/login', ['email'=>$admin->email,'password'=>'platform-password-2026'])->assertSessionHasErrors('email');
        $admin->forceFill(['platform_role'=>'invalid','platform_enabled'=>true]);
        $this->assertFalse($admin->canPlatform('tenants.view'));
    }
    public function test_old_sessions_without_a_password_version_must_sign_in_again()
    {
        $this->actingAs($this->admin(), 'superadmin');
        $this->get($this->base . '/tenants')->assertRedirect($this->base . '/login');
    }

    public function test_provisioning_credentials_must_target_the_runtime_database_server()
    {
        config(['tenancy.tenant_connection'=>'runtime_fixture', 'tenancy.provisioning_connection'=>'provision_fixture',
            'database.connections.runtime_fixture'=>['driver'=>'mysql','host'=>'region-db','port'=>3306,'unix_socket'=>'','database'=>null,'username'=>'runtime','password'=>'runtime-test-only'],
            'database.connections.provision_fixture'=>['driver'=>'mysql','host'=>'region-db','port'=>3306,'unix_socket'=>'','database'=>null,'username'=>'provisioner','password'=>'provision-test-only']]);
        $this->assertSame('provisioner', \App\Tenancy\Hosting::provisioningConfig()['username']);
        $this->assertSame('runtime', \App\Tenancy\Hosting::databaseConfig()['username']);
        \Illuminate\Support\Facades\DB::purge('provision_fixture');
        config(['database.connections.provision_fixture.host'=>'wrong-region']);
        $this->expectException(\RuntimeException::class);
        \App\Tenancy\Hosting::provisioningConfig();
    }

    public function test_console_recovery_resets_mfa_and_password_without_changing_role()
    {
        $admin = $this->admin('operator'); $this->verified($admin);
        $this->artisan('saas:recover-admin', ['email'=>$admin->email])
            ->expectsConfirmation('Reset password and MFA, and revoke sessions for ' . $admin->email . '?', 'yes')
            ->expectsQuestion('New password (at least 12 characters)', 'recovered-password-2026')
            ->assertExitCode(0)->run();
        $admin->refresh();
        $this->assertSame('operator', $admin->platform_role);
        $this->assertTrue(Hash::check('recovered-password-2026', $admin->password));
        $this->assertNull($admin->mfa_secret);
        $this->assertNull($admin->mfa_confirmed_at);
        $this->assertSame(2, $admin->security_version);
        $this->get($this->base . '/tenants')->assertRedirect($this->base . '/login');
    }

    public function test_upgrade_preserves_legacy_owners_while_new_accounts_default_to_read_only()
    {
        $central = config('tenancy.central_connection');
        config(['tenancy.central_connection'=>'legacy_upgrade_fixture', 'database.connections.legacy_upgrade_fixture'=>config('database.connections.sqlite')]);
        try {
            (new \CreateSaasTenantsTable)->up();
            $legacy = SuperAdmin::create(['name'=>'Legacy Owner','email'=>'legacy@example.test','password'=>Hash::make('legacy-password')]);
            (new \AddPlatformSecurity)->up();
            $this->assertSame('owner', $legacy->fresh()->platform_role);
            $this->assertTrue($legacy->fresh()->platform_enabled);
            $new = SuperAdmin::create(['name'=>'New','email'=>'new@example.test','password'=>Hash::make('new-password')]);
            $this->assertSame('read_only', $new->fresh()->platform_role);
        } finally {
            config(['tenancy.central_connection'=>$central]);
            DB::purge('legacy_upgrade_fixture');
        }
    }

}
