<?php

namespace Tests\Integration;

use App\Tenancy\ReadinessTransport;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Disposable isolated TLS fixture, never a customer/production endpoint. */
class ReadinessTlsTest extends TestCase
{
    #[DataProvider('hostnames')]
    public function test_real_transport_requires_certificate_trust_and_matching_hostname($host, $matches)
    {
        if (!getenv('READINESS_TLS_IP')) { $this->markTestSkipped('Start the isolated readiness TLS fixture.'); }
        $shouldPass = getenv('READINESS_TLS_TRUSTED') === 'true' && $matches;
        $response = null; $error = null;
        try { $response = (new ReadinessTransport)->probe($host, getenv('READINESS_TLS_IP'), []); }
        catch (\Throwable $e) { $error = $e; }
        if ($shouldPass) { $this->assertNull($error, $error ? $error->getMessage() : ''); $this->assertSame('{}', $response['body']); }
        else { $this->assertNotNull($error); $this->assertNull($response); }
    }

    public static function hostnames() { return [['tenant.example.test', true], ['wrong.example.test', false]]; }

    private function fixture($body, $status = '200 OK', $extra = '')
    {
        if (getenv('READINESS_TLS_TRUSTED') !== 'true' || !getenv('READINESS_TLS_FIXTURE_ROOT')) { $this->markTestSkipped('Requires isolated writable TLS fixture and test CA trust.'); }
        $file = getenv('READINESS_TLS_FIXTURE_ROOT') . '/_cgbod/ready';
        $old = file_get_contents($file);
        file_put_contents($file, "HTTP/1.0 " . $status . "\r\nContent-Length: " . strlen($body) . "\r\n" . $extra . "\r\n" . $body);
        return [$file, $old];
    }

    public function test_real_redirect_is_returned_without_following_its_private_target()
    {
        [$file, $old] = $this->fixture('redirect', '302 Found', "Location: http://169.254.169.254/\r\n");
        try {
            $response = (new ReadinessTransport)->probe('tenant.example.test', getenv('READINESS_TLS_IP'), []);
            $this->assertSame(302, $response['status']); $this->assertSame('redirect', $response['body']);
        } finally { file_put_contents($file, $old); }
    }

    public function test_real_oversized_response_is_rejected()
    {
        [$file, $old] = $this->fixture(str_repeat('x', 8192));
        try {
            $error = null;
            try { (new ReadinessTransport)->probe('tenant.example.test', getenv('READINESS_TLS_IP'), []); }
            catch (\Throwable $e) { $error = $e; }
            $this->assertNotNull($error);
        } finally { file_put_contents($file, $old); }
    }
}
