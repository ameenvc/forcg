<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\PlatformAccess;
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

class AdministratorDeletionTest extends TestCase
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
        $this->temporary = sys_get_temp_dir() . '/cgbod-admin-delete-' . bin2hex(random_bytes(8));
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

    private function fresh(SuperAdmin $admin, $at = null)
    {
        $secret = app(PlatformMfa::class)->newSecret();
        $admin->forceFill(['mfa_secret' => Crypt::encryptString($secret), 'mfa_confirmed_at' => now()])->save();
        // Switching the signed-in admin must drop the stored password hash, or AuthenticateSession logs the new admin out.
        $this->flushSession();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.mfa_id' => $admin->id, 'saas.mfa_version' => $admin->security_version,
            'saas.auth_version' => $admin->security_version, 'saas.mfa_at' => $at ?? time()]);
        return $secret;
    }

    /** Drop the cached guard user so the next request loads the signed-in admin from the session again. */
    private function forgetGuardUser()
    {
        $property = new \ReflectionProperty(\Illuminate\Auth\SessionGuard::class, 'user');
        $property->setAccessible(true);
        $property->setValue(auth('superadmin'), null);
    }

    private function events($name)
    {
        return DB::connection(config('tenancy.central_connection'))->table('saas_security_events')->where('event', $name)->get();
    }

    public function test_owner_deletes_another_administrator_after_typing_their_email()
    {
        $owner = $this->admin(); $this->fresh($owner);
        $target = $this->admin('support', 'support@example.test');
        $page = $this->get($this->base . '/administrators');
        $page->assertOk()->assertSee('data-bs-target="#deleteAdmin' . $target->id . '"', false)
            ->assertSee('action="' . route('saas.admins.destroy', $target->id) . '"', false)
            ->assertSee('name="confirm_email"', false)->assertSee('name="_method" value="DELETE"', false)
            ->assertDontSee('data-bs-target="#deleteAdmin' . $owner->id . '"', false);
        $this->delete($this->base . '/administrators/' . $target->id, ['confirm_email' => ' Support@Example.test '])
            ->assertRedirect($this->base . '/administrators')->assertSessionHas('status');
        $this->assertNull(SuperAdmin::find($target->id));
        $this->assertNotNull(SuperAdmin::find($owner->id));
        $this->get($this->base . '/administrators')->assertOk()->assertDontSee('data-bs-target="#deleteAdmin' . $target->id . '"', false);
    }

    public function test_wrong_or_missing_confirmation_email_is_rejected()
    {
        $owner = $this->admin(); $this->fresh($owner);
        $target = $this->admin('billing', 'billing@example.test');
        $url = $this->base . '/administrators/' . $target->id;
        $this->from($this->base . '/administrators')->delete($url, ['confirm_email' => 'wrong@example.test'])->assertSessionHasErrors('confirm_email');
        $this->from($this->base . '/administrators')->delete($url, ['confirm_email' => 'billing@example.test.x'])->assertSessionHasErrors('confirm_email');
        $this->from($this->base . '/administrators')->delete($url, [])->assertSessionHasErrors('confirm_email');
        $this->from($this->base . '/administrators')->delete($url, ['confirm_email' => $owner->email])->assertSessionHasErrors('confirm_email');
        $this->assertNotNull(SuperAdmin::find($target->id));
        $this->assertCount(0, $this->events('administrator_deleted'));
    }

    public function test_non_owners_cannot_delete_and_do_not_see_the_button()
    {
        $owner = $this->admin();
        $target = $this->admin('support', 'support@example.test');
        foreach (['operator', 'support', 'billing', 'read_only'] as $i => $role) {
            $other = $this->admin($role, 'staff-' . $role . '@example.test');
            $this->fresh($other);
            $this->delete($this->base . '/administrators/' . $target->id, ['confirm_email' => $target->email])->assertForbidden();
            $this->get($this->base . '/administrators')->assertForbidden();
        }
        $this->assertNotNull(SuperAdmin::find($target->id));
        $this->assertCount(0, $this->events('administrator_deleted'));
        $this->assertFalse(SuperAdmin::where('email', 'staff-operator@example.test')->first()->canPlatform('admins.manage'));
    }

    public function test_the_delete_button_is_hidden_for_a_non_owner_who_can_open_the_page()
    {
        $owner = $this->admin();
        $target = $this->admin('support', 'support@example.test');
        // Render the page as if a non-owner were allowed to see it.
        $operator = $this->admin('operator', 'operator@example.test');
        $this->actingAs($operator, 'superadmin');
        $admins = SuperAdmin::orderBy('id')->paginate(25);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $html = view('saas.administrators', ['admins' => $admins, 'roles' => array_keys(PlatformAccess::roles()),
            'counts' => ['total' => 0], 'canDeleteAdmins' => false, 'enabledOwners' => 1])->render();
        $this->assertStringNotContainsString('deleteAdmin', $html);
        $this->assertStringNotContainsString('<th>Delete</th>', $html);
        $this->actingAs($owner, 'superadmin');
        $html = view('saas.administrators', ['admins' => $admins, 'roles' => array_keys(PlatformAccess::roles()),
            'counts' => ['total' => 0], 'canDeleteAdmins' => true, 'enabledOwners' => 1])->render();
        $this->assertStringContainsString('data-bs-target="#deleteAdmin' . $target->id . '"', $html);
    }

    public function test_an_owner_cannot_delete_their_own_account()
    {
        $owner = $this->admin(); $this->fresh($owner);
        $this->admin('owner', 'second-owner@example.test');
        $this->from($this->base . '/administrators')->delete($this->base . '/administrators/' . $owner->id, ['confirm_email' => $owner->email])
            ->assertSessionHasErrors('confirm_email');
        $this->assertNotNull(SuperAdmin::find($owner->id));
    }

    public function test_the_last_enabled_owner_cannot_be_deleted()
    {
        $owner = $this->admin();
        $second = $this->admin('owner', 'second-owner@example.test');
        $this->fresh($second);
        // One of two enabled owners can be deleted.
        $this->delete($this->base . '/administrators/' . $owner->id, ['confirm_email' => $owner->email])->assertRedirect($this->base . '/administrators');
        $this->assertNull(SuperAdmin::find($owner->id));
        // $second is now the only enabled owner. It cannot delete itself, so the platform keeps an owner.
        $this->from($this->base . '/administrators')->delete($this->base . '/administrators/' . $second->id, ['confirm_email' => $second->email])
            ->assertSessionHasErrors('confirm_email');
        $this->assertNotNull(SuperAdmin::find($second->id));
        $this->assertSame(1, SuperAdmin::where('platform_enabled', true)->where('platform_role', 'owner')->count());
        $this->assertCount(1, $this->events('administrator_deleted'));
    }

    public function test_a_disabled_owner_can_be_deleted_while_one_enabled_owner_remains()
    {
        $owner = $this->admin(); $this->fresh($owner);
        $disabled = $this->admin('owner', 'disabled-owner@example.test');
        $disabled->forceFill(['platform_enabled' => false])->save();
        $this->delete($this->base . '/administrators/' . $disabled->id, ['confirm_email' => $disabled->email])->assertRedirect($this->base . '/administrators');
        $this->assertNull(SuperAdmin::find($disabled->id));
    }

    public function test_deletion_is_recorded_and_the_security_events_page_still_renders()
    {
        $owner = $this->admin(); $this->fresh($owner);
        $target = $this->admin('support', 'support@example.test');
        $target->forceFill(['name' => 'Former Support'])->save();
        PlatformAccess::audit('administrator_changed', $target->id, ['note' => 'older event']);
        DB::connection(config('tenancy.central_connection'))->table('saas_security_events')->insert(['actor_id' => $target->id,
            'subject_id' => $target->id, 'event' => 'mfa_verified', 'details' => '{}', 'created_at' => now()]);
        $this->delete($this->base . '/administrators/' . $target->id, ['confirm_email' => $target->email])->assertRedirect();
        $deleted = $this->events('administrator_deleted');
        $this->assertCount(1, $deleted);
        $this->assertSame($owner->id, (int) $deleted[0]->actor_id);
        $this->assertSame($target->id, (int) $deleted[0]->subject_id);
        $details = json_decode($deleted[0]->details, true);
        $this->assertSame('support@example.test', $details['email']);
        $this->assertSame('Former Support', $details['name']);
        $this->assertSame('support', $details['role']);
        $this->get($this->base . '/security/events')->assertOk()->assertSee('administrator deleted')
            ->assertSee('support@example.test')->assertSee('Former Support')->assertSee('mfa verified');
    }

    public function test_a_deleted_administrators_open_session_stops_working()
    {
        $owner = $this->admin();
        $target = $this->admin('support', 'support@example.test');
        $targetSecret = app(PlatformMfa::class)->newSecret();
        $target->forceFill(['mfa_secret' => Crypt::encryptString($targetSecret), 'mfa_confirmed_at' => now()])->save();
        $this->post($this->base . '/login', ['email' => $target->email, 'password' => 'platform-password-2026'])->assertRedirect($this->base . '/security/mfa');
        $this->post($this->base . '/security/mfa', ['code' => $this->code($targetSecret)])->assertRedirect();
        $this->get($this->base . '/tenants')->assertOk();
        $targetSession = session()->all();

        $this->flushSession();
        $this->forgetGuardUser();
        $ownerSecret = app(PlatformMfa::class)->newSecret();
        $owner->forceFill(['mfa_secret' => Crypt::encryptString($ownerSecret), 'mfa_confirmed_at' => now()])->save();
        $this->post($this->base . '/login', ['email' => $owner->email, 'password' => 'platform-password-2026']);
        $this->post($this->base . '/security/mfa', ['code' => $this->code($ownerSecret)]);
        $this->delete($this->base . '/administrators/' . $target->id, ['confirm_email' => $target->email])->assertRedirect($this->base . '/administrators');
        $this->assertNull(SuperAdmin::find($target->id));

        $this->flushSession();
        $this->forgetGuardUser();
        $this->withSession($targetSession);
        $this->get($this->base . '/tenants')->assertRedirect($this->base . '/login');
        $this->post($this->base . '/login', ['email' => $target->email, 'password' => 'platform-password-2026'])->assertSessionHasErrors('email');
    }

    public function test_delete_requires_a_recent_mfa_confirmation_and_completes_once_after_it()
    {
        $owner = $this->admin();
        $secret = $this->stale($owner);
        $target = $this->admin('billing', 'billing@example.test');
        $this->delete($this->base . '/administrators/' . $target->id, ['confirm_email' => $target->email, 'form_context' => 'delete-admin-' . $target->id])
            ->assertRedirect($this->base . '/security/mfa');
        $this->assertNotNull(SuperAdmin::find($target->id));
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)])->assertRedirect($this->base . '/security/mfa/continue');
        $page = $this->get($this->base . '/security/mfa/continue');
        $page->assertOk()->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('action="/administrators/' . $target->id . '"', false)->assertSee('value="billing@example.test"', false);
        $this->assertNull(session(StepUpReplay::KEY));
        $this->resubmit($page)->assertRedirect($this->base . '/administrators')->assertSessionHasNoErrors();
        $this->assertNull(SuperAdmin::find($target->id));
        $this->assertCount(1, $this->events('administrator_deleted'));
        $this->get($this->base . '/security/mfa/continue')->assertRedirect($this->base . '/tenants');
        $this->assertCount(1, $this->events('administrator_deleted'));
    }

    public function test_a_wrong_email_replayed_after_mfa_is_still_rejected()
    {
        $owner = $this->admin();
        $secret = $this->stale($owner);
        $target = $this->admin('billing', 'billing@example.test');
        $this->delete($this->base . '/administrators/' . $target->id, ['confirm_email' => 'nope@example.test'])->assertRedirect($this->base . '/security/mfa');
        $this->post($this->base . '/security/mfa', ['code' => $this->code($secret)]);
        $this->resubmit($this->get($this->base . '/security/mfa/continue'))->assertSessionHasErrors('confirm_email');
        $this->assertNotNull(SuperAdmin::find($target->id));
    }

    public function test_the_delete_route_is_named_step_up_protected_and_rate_limited()
    {
        $route = \Illuminate\Support\Facades\Route::getRoutes()->getByName('saas.admins.destroy');
        $this->assertNotNull($route);
        $middleware = $route->gatherMiddleware();
        $this->assertContains('saas.stepup', $middleware);
        $this->assertContains('saas.permission:admins.manage', $middleware);
        $this->assertContains('throttle:5,1,saas-platformadmincontroller-destroy', $middleware);
        $this->assertContains('DELETE', $route->methods());
    }

    public function test_deleting_an_unknown_administrator_returns_not_found()
    {
        $owner = $this->admin(); $this->fresh($owner);
        $this->delete($this->base . '/administrators/9999', ['confirm_email' => 'x@example.test'])->assertNotFound();
    }

    public function test_the_access_form_uses_enabled_and_disabled_radio_buttons()
    {
        $owner = $this->admin(); $this->fresh($owner);
        $off = $this->admin('support', 'support@example.test');
        $off->forceFill(['platform_enabled' => false])->save();
        $page = $this->get($this->base . '/administrators');
        $page->assertOk()->assertDontSee('id="admin-enabled-' . $owner->id . '" class="form-control', false)
            ->assertSee('type="radio" id="admin-enabled-' . $owner->id . '" name="enabled" value="1" checked', false)
            ->assertSee('type="radio" id="admin-disabled-' . $owner->id . '" name="enabled" value="0" >', false)
            ->assertSee('type="radio" id="admin-disabled-' . $off->id . '" name="enabled" value="0" checked', false)
            ->assertSee('for="admin-enabled-' . $off->id . '">Enabled</label>', false)
            ->assertSee('for="admin-disabled-' . $off->id . '">Disabled</label>', false)
            ->assertSee('saas-administrators-page', false);
        // The radios submit the same enabled values the update endpoint already validates.
        $this->patch($this->base . '/administrators/' . $off->id, ['role' => 'support', 'enabled' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue((bool) $off->fresh()->platform_enabled);
        $this->patch($this->base . '/administrators/' . $off->id, ['role' => 'support', 'enabled' => '0'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse((bool) $off->fresh()->platform_enabled);
    }
}
