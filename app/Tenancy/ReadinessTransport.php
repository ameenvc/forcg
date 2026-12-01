<?php

namespace App\Tenancy;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use RuntimeException;

class ReadinessTransport
{
    protected function client() { return new Client(['handler' => new CurlHandler()]); }

    public function probe($host, $address, array $headers)
    {
        if (!extension_loaded('curl') || !ReadinessDns::publicAddress($address)
            || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || strpos($host, '.') === false) {
            throw new RuntimeException('Readiness transport configuration is invalid.');
        }
        $pin = strpos($address, ':') === false ? $address : '[' . $address . ']';
        $sink = Utils::streamFor(fopen('php://temp/maxmemory:4096', 'w+')); $size = 0;
        $bounded = FnStream::decorate($sink, ['write' => function ($bytes) use ($sink, &$size) {
            $size += strlen($bytes);
            if ($size > 4096) { throw new ReadinessResponseTooLarge('Readiness response is too large.'); }
            return $sink->write($bytes);
        }]);
        try {
            // Explicit cURL handler: a stream-wrapper fallback would ignore CURLOPT_RESOLVE.
            $response = $this->client()->request('GET', 'https://' . $host . '/_cgbod/ready', [
                'headers' => array_merge(['Accept' => 'application/json', 'User-Agent' => 'CGBOD-Readiness/1'], $headers),
                'verify' => true, 'proxy' => '', 'cookies' => false, 'http_errors' => false, 'sink' => $bounded,
                'allow_redirects' => false, 'timeout' => 10, 'connect_timeout' => 4, 'decode_content' => false,
                'curl' => [CURLOPT_RESOLVE => [$host . ':443:' . $pin], CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*',
                    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_FRESH_CONNECT => true, CURLOPT_FORBID_REUSE => true],
            ]);
            $body = $response->getBody();
            try {
                $bytes = $body->read(4097);
                if (strlen($bytes) > 4096) { throw new ReadinessResponseTooLarge('Readiness response is too large.'); }
                return ['status' => $response->getStatusCode(), 'body' => $bytes, 'signature' => $response->getHeaderLine('X-CGBOD-Readiness-Signature')];
            } finally { $body->close(); }
        } finally { $bounded->close(); }
    }
}
