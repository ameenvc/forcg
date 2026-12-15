<?php

namespace Tests\Feature\Tenancy;

use App\SuperAdmin;
use App\Tenancy\PlatformMfa;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class MfaEnrollmentQrTest extends TestCase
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
            '2026_11_19_020000_create_saas_cloudflare_tables.php' => 'CreateSaasCloudflareTables',
            '2026_11_23_000000_add_platform_security.php' => 'AddPlatformSecurity',
        ] as $file => $class) { require_once database_path('migrations/central/' . $file); (new $class)->up(); }
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        foreach (array_keys($this->environment()) as $key) { unset($_ENV[$key], $_SERVER[$key]); }
    }

    private function admin($email = 'new.admin+qr@example.test')
    {
        $admin = new SuperAdmin(['name' => 'Platform', 'email' => $email, 'password' => Hash::make('platform-password-2026')]);
        $admin->forceFill(['platform_role' => 'owner'])->save();
        return $admin->fresh();
    }

    private function pendingSecret()
    {
        return Crypt::decryptString(session('saas.enrollment')['secret']);
    }

    private function svg($html)
    {
        if (!preg_match('#<div class="saas-mfa-qr">\s*(<svg\b.*?</svg>)#s', $html, $m)) { return null; }
        return trim($m[1]);
    }

    private function expectedUri($email, $secret)
    {
        return 'otpauth://totp/CGBOD:' . rawurlencode($email) . '?secret=' . $secret
            . '&issuer=CGBOD&algorithm=SHA1&digits=6&period=30';
    }

    public function test_provisioning_uri_matches_requested_format_and_verifier_settings()
    {
        $mfa = app(PlatformMfa::class);
        $secret = $mfa->newSecret();
        $this->assertSame($this->expectedUri('new.admin+qr@example.test', $secret),
            $mfa->provisioningUri('new.admin+qr@example.test', $secret));
        $totp = new Google2FA;
        $this->assertSame('sha1', strtolower($totp->getAlgorithm()));
        $this->assertSame(6, $totp->getOneTimePasswordLength());
        $this->assertSame(30, $totp->getKeyRegeneration());
    }

    public function test_enrollment_page_shows_qr_svg_and_keeps_manual_key()
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version' => $admin->security_version]);
        $response = $this->get($this->base . '/security/mfa')->assertOk()
            ->assertSee('Set up two-factor authentication')
            ->assertSee('scan this QR code')
            ->assertSee("Can't scan? Enter the key manually", false)
            ->assertSee('Setup key')
            ->assertSee('This setup expires after 10 minutes.');
        $html = $response->getContent();
        $svg = $this->svg($html);
        $this->assertNotNull($svg, 'enrollment page should contain an inline QR SVG');
        $this->assertStringContainsString('xmlns="http://www.w3.org/2000/svg"', $svg);
        $this->assertStringNotContainsString('<?xml', $svg);
        $this->assertStringContainsString('aria-label="QR code for authenticator setup"', $svg);
        $this->assertStringContainsString('<details class="saas-mfa-manual">', $html);
        $secret = $this->pendingSecret();
        $this->assertStringContainsString($secret, $html, 'manual setup key should still be shown');
        $this->assertStringNotContainsString($secret, $svg, 'SVG markup should not carry the secret as text');
        $this->assertGreaterThan(time() + 540, session('saas.enrollment')['until']);
        $this->assertLessThanOrEqual(time() + 600, session('saas.enrollment')['until']);
    }

    public function test_qr_encodes_the_otpauth_uri_for_the_pending_secret()
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version' => $admin->security_version]);
        $html = $this->get($this->base . '/security/mfa')->assertOk()->getContent();
        $secret = $this->pendingSecret();
        $expected = trim(app(PlatformMfa::class)->enrollmentQrSvg($admin->email, $secret));
        $this->assertSame($expected, $this->svg($html), 'QR on the page must encode this admin\'s pending secret');
        $other = app(PlatformMfa::class)->enrollmentQrSvg($admin->email, app(PlatformMfa::class)->newSecret());
        $this->assertNotSame($other, $this->svg($html), 'QR must differ for a different secret');
        // Reload keeps the same pending secret, so the same QR is shown.
        $again = $this->get($this->base . '/security/mfa')->assertOk()->getContent();
        $this->assertSame($secret, $this->pendingSecret());
        $this->assertSame($expected, $this->svg($again));
    }

    public function test_qr_decodes_to_the_otpauth_uri()
    {
        $zbar = trim((string) shell_exec('command -v zbarimg 2>/dev/null'));
        $rsvg = trim((string) shell_exec('command -v rsvg-convert 2>/dev/null'));
        if ($zbar === '' || $rsvg === '') { $this->markTestSkipped('zbarimg/rsvg-convert not installed'); }
        $admin = $this->admin();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version' => $admin->security_version]);
        $svg = $this->svg($this->get($this->base . '/security/mfa')->assertOk()->getContent());
        $secret = $this->pendingSecret();
        $dir = sys_get_temp_dir() . '/saas-qr-' . bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents($dir . '/qr.svg', $svg);
        exec(escapeshellarg($rsvg) . ' -w 440 ' . escapeshellarg($dir . '/qr.svg') . ' -o ' . escapeshellarg($dir . '/qr.png'), $o, $rc);
        $this->assertSame(0, $rc);
        exec(escapeshellarg($zbar) . ' -q --raw ' . escapeshellarg($dir . '/qr.png'), $decoded, $rc);
        @unlink($dir . '/qr.svg'); @unlink($dir . '/qr.png'); @rmdir($dir);
        $this->assertSame(0, $rc, 'zbarimg should decode the QR');
        $this->assertSame($this->expectedUri($admin->email, $secret), implode("\n", $decoded));
    }

    public function test_enrollment_page_makes_no_external_requests()
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version' => $admin->security_version]);
        $html = $this->get($this->base . '/security/mfa')->assertOk()->getContent();
        $this->assertNotNull($this->svg($html));
        preg_match_all('#\b(?:src|href|action|data|poster)\s*=\s*["\']([^"\']+)["\']#i', $html, $m);
        preg_match_all('#url\(\s*["\']?([^"\')]+)#i', $html, $u);
        $urls = array_merge($m[1], $u[1]);
        $this->assertNotEmpty($urls);
        foreach ($urls as $url) {
            if (preg_match('#^(?:https?:)?//#i', $url)) {
                $host = parse_url(strpos($url, '//') === 0 ? 'https:' . $url : $url, PHP_URL_HOST);
                $this->assertSame('devsaas.cgbod.test', $host, 'external reference: ' . $url);
            }
        }
        $this->assertDoesNotMatchRegularExpression('#chart\.googleapis|qrserver|quickchart|<script[^>]+src=["\'](?:https?:)?//(?!devsaas\.cgbod\.test)#i', $html);
        $this->assertDoesNotMatchRegularExpression('#<image\b#i', $this->svg($html));
    }

    public function test_no_qr_after_enrollment_is_confirmed()
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version' => $admin->security_version]);
        $this->get($this->base . '/security/mfa')->assertOk();
        $secret = $this->pendingSecret();
        $this->post($this->base . '/security/mfa', ['code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertRedirect($this->base . '/security/recovery-codes');
        $this->assertNotNull($admin->fresh()->mfa_confirmed_at);
        $html = $this->get($this->base . '/security/mfa')->assertOk()->assertSee('Verify your identity')->getContent();
        $this->assertNull($this->svg($html));
        $this->assertStringNotContainsString('Setup key', $html);
        $this->assertStringNotContainsString($secret, $html);
    }

    public function test_expired_setup_gets_a_new_secret_and_matching_qr()
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'superadmin')->withSession(['saas.auth_version' => $admin->security_version]);
        $this->get($this->base . '/security/mfa')->assertOk();
        $first = $this->pendingSecret();
        $pending = session('saas.enrollment');
        $pending['until'] = time() - 1;
        session(['saas.enrollment' => $pending]);
        $html = $this->get($this->base . '/security/mfa')->assertOk()->getContent();
        $second = $this->pendingSecret();
        $this->assertNotSame($first, $second);
        $this->assertSame(trim(app(PlatformMfa::class)->enrollmentQrSvg($admin->email, $second)), $this->svg($html));
    }
}
