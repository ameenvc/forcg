<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\PlatformMfa;
use App\Tenancy\StepUpReplay;
use App\Tenancy\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class StepUpReplayTest extends TestCase
{
    private $base = 'https://devsaas.cgbod.test';
    private $temporary;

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
        config(['tenancy.readiness.automatic' => false, 'tenancy.require_mfa' => true]);
        $this->temporary = sys_get_temp_dir() . '/cgbod-stepup-' . bin2hex(random_bytes(8));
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
        File::deleteDirectory($this->temporary);
        parent::tearDown();
        foreach (array_keys($this->environment()) as $key) { unset($_ENV[$key], $_SERVER[$key]); }
    }

    private function admin($role = 'owner', $email = 'owner@example.test')
    {
        $admin = new SuperAdmin(['name' => 'Platform', 'email' => $email, 'password' => Hash::make('platform-password-2026')]);
        $admin->forceFill(['platform_role' => $role])->save();
        return $admin->fresh();
    }

    /** Sign in with an MFA confirmation that is older than the step-up window. */
    private function stale(SuperAdmin $admin)
    {
        $secret = app(PlatformMfa::class)->newSecret();
        $admin->forceFill(['mfa_secret' => Crypt::encryptString($secret), 'mfa_confirmed_at' => now()])->save();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.mfa_id' => $admin->id, 'saas.mfa_version' => $admin->security_version,
            'saas.auth_version' => $admin->security_version, 'saas.mfa_at' => time() - 1801]);
        return $secret;
    }

    private function code($secret) { return (new Google2FA)->getCurrentOtp($secret); }

    /** Read the auto-submitting form from the continue page and post it the way the browser would. */
    private function resubmit($response)
    {
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<form id="saas-resume" method="post" action="([^"]+)"/', $html);
        preg_match('/<form id="saas-resume" method="post" action="([^"]+)"/', $html, $action);
        preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)"/', $html, $fields, PREG_SET_ORDER);
        $query = [];
        foreach ($fields as $field) { $query[] = html_entity_decode($field[1]) . '=' . rawurlencode(html_entity_decode($field[2])); }
        parse_str(implode('&', $query), $input);
        $this->assertArrayHasKey('_token', $input);
        $this->assertSame(csrf_token(), $input['_token']);
        return $this->post($this->base . html_entity_decode($action[1]), $input);
    }

    private function adminData()
    {
        return ['name' => 'Support', 'email' => 'support@example.test', 'role' => 'support',
            'password' => 'support-password-2026', 'password_confirmation' => 'support-password-2026'];
    }

    private function tenant($slug, $status)
    {
        $database = $this->temporary . '/' . $slug . '.sqlite';
        file_put_contents($database, 'tenant data for ' . $slug);
        return Tenant::create(['name' => ucfirst($slug), 'slug' => $slug, 'database_name' => $database, 'owner_email' => $slug . '@example.test',
            'plan' => 'starter', 'status' => $status, 'provisioned_at' => null]);
    }

    public function test_add_administrator_completes_after_one_mfa_confirmation()
    {
        $secret = $this->stale($this->admin());
        $this->post($this->base . '/administrators', $this->adminData())->assertRedirect($this->base . '/security/mfa');
        $this->assertSame(1, SuperAdmin::count());
        $this->get($this->base . '/security/mfa')->assertOk()->assertSee('Your action will then continue automatically');
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)])->assertRedirect($this->base . '/security/mfa/continue');
        $page = $this->get($this->base . '/security/mfa/continue');
        $page->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('action="/administrators"', false)
            ->assertSee('value="support@example.test"', false)->assertSee('value="support-password-2026"', false);
        $this->assertNull(session(StepUpReplay::KEY));
        $this->resubmit($page)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, SuperAdmin::where('email', 'support@example.test')->count());
        $this->assertSame('support', SuperAdmin::where('email', 'support@example.test')->value('platform_role'));
        $this->assertTrue(Hash::check('support-password-2026', SuperAdmin::where('email', 'support@example.test')->value('password')));
    }

    public function test_the_saved_action_can_be_used_only_once()
    {
        $secret = $this->stale($this->admin());
        $this->post($this->base . '/administrators', $this->adminData());
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $this->get($this->base . '/security/mfa/continue')->assertOk()->assertSee('saas-resume', false);
        $this->get($this->base . '/security/mfa/continue')->assertRedirect($this->base . '/tenants')->assertSessionMissing(StepUpReplay::KEY);
        $this->assertSame(1, SuperAdmin::count());
    }

    public function test_plain_verification_without_an_interrupted_action_still_returns_to_the_dashboard()
    {
        $secret = $this->stale($this->admin());
        $this->get($this->base . '/security/mfa');
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)])->assertRedirect($this->base . '/tenants');
        $this->get($this->base . '/security/mfa/continue')->assertRedirect($this->base . '/tenants');
    }

    public function test_a_wrong_code_keeps_the_action_and_the_right_code_still_completes_it()
    {
        $secret = $this->stale($this->admin());
        $this->post($this->base . '/administrators', $this->adminData());
        $this->post($this->base . '/security/mfa', ['code' => 'wrong'])->assertSessionHasErrors('code');
        $this->assertSame(0, SuperAdmin::where('email', 'support@example.test')->count());
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)])->assertRedirect($this->base . '/security/mfa/continue');
        $this->resubmit($this->get($this->base . '/security/mfa/continue'));
        $this->assertSame(1, SuperAdmin::where('email', 'support@example.test')->count());
    }

    public function test_the_replayed_form_is_still_checked_normally_and_cannot_be_posted_twice()
    {
        $secret = $this->stale($this->admin());
        $this->post($this->base . '/administrators', $this->adminData());
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $page = $this->get($this->base . '/security/mfa/continue');
        $this->resubmit($page);
        $this->resubmit($page)->assertSessionHasErrors('email');
        $this->assertSame(1, SuperAdmin::where('email', 'support@example.test')->count());
        $this->assertSame(2, SuperAdmin::count());
    }

    public function test_invalid_input_returns_to_the_form_with_errors_after_the_replay()
    {
        $secret = $this->stale($this->admin());
        $bad = ['name' => 'X', 'email' => 'not-an-email', 'role' => 'support', 'password' => 'short', 'password_confirmation' => 'short'];
        $this->from($this->base . '/administrators')->post($this->base . '/administrators', $bad);
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $this->resubmit($this->get($this->base . '/security/mfa/continue'))->assertSessionHasErrors('email');
        $this->assertSame(1, SuperAdmin::count());
    }

    public function test_cloudflare_settings_complete_after_one_mfa_confirmation()
    {
        $secret = $this->stale($this->admin());
        $data = ['zone_id' => str_repeat('a', 32), 'api_token' => str_repeat('T', 40), 'automatic' => '1',
            'targets' => ['local' => ['type' => 'A', 'content' => '203.0.113.10', 'proxied' => '1']]];
        $this->post($this->base . '/settings/cloudflare', $data)->assertRedirect($this->base . '/security/mfa');
        $this->assertSame(0, DB::connection('saas_central')->table('saas_cloudflare')->count());
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)])->assertRedirect($this->base . '/security/mfa/continue');
        $this->resubmit($this->get($this->base . '/security/mfa/continue'))->assertRedirect($this->base . '/settings/cloudflare')->assertSessionHasNoErrors();
        $this->assertSame(1, DB::connection('saas_central')->table('saas_cloudflare')->count());
        $this->assertSame(1, DB::connection('saas_central')->table('saas_security_events')->where('event', 'cloudflare_settings_changed')->count());
    }

    public function test_delete_tenant_keeps_the_typed_slug_and_completes_after_one_mfa_confirmation()
    {
        $secret = $this->stale($this->admin());
        $tenant = $this->tenant('tata', 'failed');
        $url = $this->base . '/tenants/' . $tenant->id;
        $this->delete($url, ['confirm_slug' => 'wrong-slug'])->assertRedirect($this->base . '/security/mfa');
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $page = $this->get($this->base . '/security/mfa/continue');
        $page->assertSee('name="_method" value="DELETE"', false)->assertSee('action="/tenants/' . $tenant->id . '"', false);
        $this->resubmit($page)->assertSessionHasErrors();
        $this->assertNotNull(Tenant::find($tenant->id));

    }

    public function test_delete_tenant_runs_once_through_the_replay()
    {
        $admin = $this->admin();
        $secret = $this->stale($admin);
        $tenant = $this->tenant('tata', 'failed');
        $url = $this->base . '/tenants/' . $tenant->id;
        $this->delete($url, ['confirm_slug' => 'tata'])->assertRedirect($this->base . '/security/mfa');
        $this->assertNotNull(Tenant::find($tenant->id));
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $this->resubmit($this->get($this->base . '/security/mfa/continue'))->assertRedirect($this->base . '/tenants');
        $this->assertNull(Tenant::find($tenant->id));
        $this->assertCount(1, glob($this->temporary . '/backups/*.gz'));
    }

    public function test_update_tenant_with_patch_completes_after_one_mfa_confirmation()
    {
        $secret = $this->stale($this->admin());
        $tenant = $this->tenant('waraq', 'active');
        $this->patch($this->base . '/tenants/' . $tenant->id, ['name' => 'Waraq Group', 'plan' => 'enterprise'])->assertRedirect($this->base . '/security/mfa');
        $this->assertSame('starter', $tenant->fresh()->plan);
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $page = $this->get($this->base . '/security/mfa/continue');
        $page->assertSee('name="_method" value="PATCH"', false);
        $this->resubmit($page)->assertSessionHasNoErrors();
        $this->assertSame('enterprise', $tenant->fresh()->plan);
        $this->assertSame('Waraq Group', $tenant->fresh()->name);
    }

    public function test_module_settings_and_tenant_operations_use_the_same_replay()
    {
        $secret = $this->stale($this->admin());
        $tenant = $this->tenant('waraq', 'active');
        $this->post($this->base . '/tenants/' . $tenant->id . '/operations', ['type' => 'check_readiness'])->assertRedirect($this->base . '/security/mfa');
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $this->get($this->base . '/security/mfa/continue')->assertOk()
            ->assertSee('action="/tenants/' . $tenant->id . '/operations"', false)->assertSee('value="check_readiness"', false);
    }

    public function test_nested_input_is_preserved_and_html_in_values_is_escaped()
    {
        $secret = $this->stale($this->admin());
        $data = ['zone_id' => str_repeat('b', 32), 'api_token' => str_repeat('T', 40),
            'targets' => ['local' => ['type' => 'A', 'content' => '203.0.113.10"><script>alert(1)<\/script>']]];
        $this->post($this->base . '/settings/cloudflare', $data);
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $page = $this->get($this->base . '/security/mfa/continue');
        $page->assertSee('name="targets[local][type]" value="A"', false)->assertDontSee('<script>alert(1)<\/script>', false);
    }

    public function test_requests_with_uploaded_files_are_not_saved_and_ask_to_submit_again()
    {
        $secret = $this->stale($this->admin());
        $this->post($this->base . '/administrators', $this->adminData() + ['avatar' => UploadedFile::fake()->create('a.png', 5)])
            ->assertRedirect($this->base . '/security/mfa');
        $this->assertNull(session(StepUpReplay::KEY));
        $this->get($this->base . '/security/mfa')->assertSee('submit this action again');
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)])->assertRedirect($this->base . '/tenants');
        $this->assertSame(1, SuperAdmin::count());
    }

    public function test_oversized_input_is_not_saved()
    {
        $this->stale($this->admin());
        $this->post($this->base . '/administrators', $this->adminData() + ['note' => str_repeat('x', 70000)])->assertRedirect($this->base . '/security/mfa');
        $this->assertNull(session(StepUpReplay::KEY));
    }

    public function test_a_second_interrupted_action_replaces_the_first()
    {
        $secret = $this->stale($this->admin());
        $this->post($this->base . '/administrators', $this->adminData());
        $other = ['name' => 'Other', 'email' => 'other@example.test', 'role' => 'support', 'password' => 'other-password-2026', 'password_confirmation' => 'other-password-2026'];
        $this->post($this->base . '/administrators', $other);
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $this->resubmit($this->get($this->base . '/security/mfa/continue'));
        $this->assertSame(0, SuperAdmin::where('email', 'support@example.test')->count());
        $this->assertSame(1, SuperAdmin::where('email', 'other@example.test')->count());
    }

    #[DataProvider('unsafeSavedActions')]
    public function test_tampered_or_unsafe_saved_actions_are_never_replayed($pending)
    {
        $admin = $this->admin();
        $this->stale($admin);
        $this->withSession(['saas.mfa_at' => time(), StepUpReplay::KEY => $pending($admin) ]);
        $this->get($this->base . '/security/mfa/continue')->assertRedirect($this->base . '/tenants');
        $this->assertSame(1, SuperAdmin::count());
    }

    public static function unsafeSavedActions()
    {
        $good = function ($admin) {
            return ['admin' => $admin->id, 'route' => 'saas.admins.store', 'parameters' => [], 'method' => 'POST', 'input' => ['email' => 'x@example.test'], 'until' => time() + 100];
        };
        return [
            'off-site address instead of a route' => [function ($a) use ($good) { return ['route' => 'https://evil.example/steal'] + $good($a); }],
            'protocol-relative address' => [function ($a) use ($good) { return ['route' => '//evil.example'] + $good($a); }],
            'unknown route' => [function ($a) use ($good) { return ['route' => 'saas.nope'] + $good($a); }],
            'route without step-up' => [function ($a) use ($good) { return ['route' => 'saas.logout'] + $good($a); }],
            'page that is only read' => [function ($a) use ($good) { return ['route' => 'saas.tenants.index'] + $good($a); }],
            'wrong method for the route' => [function ($a) use ($good) { return ['method' => 'DELETE'] + $good($a); }],
            'another administrator' => [function ($a) use ($good) { return ['admin' => $a->id + 99] + $good($a); }],
            'expired' => [function ($a) use ($good) { return ['until' => time() - 1] + $good($a); }],
            'garbage' => [function ($a) { return 'https://evil.example'; }],
        ];
    }

    public function test_a_saved_action_cannot_be_used_by_a_different_signed_in_administrator()
    {
        $first = $this->admin('owner', 'first@example.test');
        $secret = $this->stale($first);
        $this->post($this->base . '/administrators', $this->adminData());
        $pending = session(StepUpReplay::KEY);
        $this->assertNotNull($pending);
        $second = $this->admin('owner', 'second@example.test');
        $this->flushSession();
        $this->stale($second);
        $this->withSession(['saas.mfa_at' => time(), StepUpReplay::KEY => $pending]);
        $this->get($this->base . '/security/mfa/continue')->assertRedirect($this->base . '/tenants');
        $this->assertSame(2, SuperAdmin::count());
    }

    public function test_user_supplied_redirect_or_url_input_cannot_change_where_the_action_is_replayed()
    {
        $secret = $this->stale($this->admin());
        $this->post($this->base . '/administrators', $this->adminData() + ['_url' => 'https://evil.example/', 'redirect' => 'https://evil.example/', 'action' => 'https://evil.example/']);
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $page = $this->get($this->base . '/security/mfa/continue');
        $page->assertSee('<form id="saas-resume" method="post" action="/administrators">', false)->assertDontSee('name="_method"', false);
    }

    public function test_logout_discards_the_saved_action()
    {
        $this->stale($this->admin());
        $this->post($this->base . '/administrators', $this->adminData());
        $this->assertNotNull(session(StepUpReplay::KEY));
        $this->post($this->base . '/logout');
        $this->assertNull(session(StepUpReplay::KEY));
    }

    public function test_saved_input_is_never_written_to_the_security_log()
    {
        $secret = $this->stale($this->admin());
        $this->post($this->base . '/administrators', $this->adminData());
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $this->get($this->base . '/security/mfa/continue');
        $events = DB::connection('saas_central')->table('saas_security_events')->pluck('details')->implode(' ');
        $this->assertStringNotContainsString('support-password-2026', $events);
        $this->assertStringNotContainsString('support@example.test', $events);
        $this->assertSame(1, DB::connection('saas_central')->table('saas_security_events')->where('event', 'stepup_action_resumed')->count());
    }
}
