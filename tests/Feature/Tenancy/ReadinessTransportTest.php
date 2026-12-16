<?php

namespace Tests\Feature\Tenancy;

use App\Tenancy\ReadinessTransport;
use GuzzleHttp\Client;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ReadinessTransportTest extends TestCase
{
    private function transport(&$captured, $body = '{}')
    {
        return new class($captured, $body) extends ReadinessTransport {
            private $captured;
            private $body;
            public function __construct(&$captured, $body) { $this->captured =& $captured; $this->body = $body; }
            protected function client()
            {
                return new Client(['handler' => function ($request, $options) {
                    $this->captured = ['url' => (string) $request->getUri(), 'options' => $options];
                    $options['sink']->write($this->body); $options['sink']->rewind();
                    return Create::promiseFor(new Response(200, [], $options['sink']));
                }]);
            }
        };
    }

    #[DataProvider('publicAddresses')]
    public function test_transport_pins_address_and_keeps_tls_redirect_and_proxy_controls($address, $pin)
    {
        $captured = null; $transport = $this->transport($captured);
        $result = $transport->probe('tenant.example.com', $address, []);
        $this->assertSame('{}', $result['body']); $this->assertSame('https://tenant.example.com/_cgbod/ready', $captured['url']);
        $options = $captured['options'];
        $this->assertTrue($options['verify']); $this->assertFalse($options['allow_redirects']); $this->assertSame('', $options['proxy']);
        $this->assertSame(['tenant.example.com:443:' . $pin], $options['curl'][CURLOPT_RESOLVE]);
        $this->assertSame(CURLPROTO_HTTPS, $options['curl'][CURLOPT_PROTOCOLS]);
        $this->assertSame('', $options['curl'][CURLOPT_PROXY]); $this->assertTrue($options['curl'][CURLOPT_FRESH_CONNECT]);
    }

    public static function publicAddresses() { return [['8.8.8.8', '8.8.8.8'], ['2606:4700:4700::1111', '[2606:4700:4700::1111]']]; }

    public function test_private_address_is_rejected_before_client_creation()
    {
        $captured = null; $transport = $this->transport($captured);
        try { $transport->probe('tenant.example.com', '169.254.169.254', []); $this->fail('Private addresses must be refused.'); }
        catch (\RuntimeException $e) { $this->assertNull($captured); }
    }

    public function test_response_is_bounded_while_writing_not_only_after_download()
    {
        $captured = null; $transport = $this->transport($captured, str_repeat('x', 4097));
        $this->expectException(\RuntimeException::class);
        $transport->probe('tenant.example.com', '8.8.8.8', []);
    }
}
