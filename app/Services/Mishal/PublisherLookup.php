<?php

namespace App\Services\Mishal;

use App\Services\StandardsCatalogue;
use DOMDocument;
use DOMXPath;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Utils;

class PublisherLookup
{
    private $client;
    private $catalogue;

    public function __construct(Client $client, StandardsCatalogue $catalogue)
    {
        $this->client = $client;
        $this->catalogue = $catalogue;
    }

    public function lookup(string $question): array
    {
        if (!preg_match('/\b(latest|current|newest|published|edition|version|replaced|withdrawn|transition|effective|lookup)\b|look\s+up/i', $question)) {
            return ['sources' => [], 'notice' => null];
        }

        $entry = collect($this->catalogue->entries())->sortByDesc(function ($entry) {
            return strlen($entry[1]);
        })->first(function ($entry) use ($question) {
            $code = preg_quote($entry[1], '/');
            return preg_match('/(?<![A-Z0-9])'.$code.'(?![A-Z0-9-])/i', $question) === 1;
        });
        if (!$entry) {
            return ['sources' => [], 'notice' => null];
        }

        [$publisher, $code, , , $url] = $entry;
        try {
            if (!$this->allowed($url, $publisher)) {
                throw new \RuntimeException('Publisher URL not supported.');
            }
            // Only a server-owned catalogue URL is requested. No question, conversation,
            // organization records, cookies or AI provider credentials leave cgbod here.
            $response = $this->client->get($url, [
                'headers' => ['Accept' => 'text/html'],
                'allow_redirects' => false, 'stream' => true, 'timeout' => 8, 'connect_timeout' => 3,
            ]);
            $stream = $response->getBody();
            try {
                if ($response->getStatusCode() !== 200 || stripos($response->getHeaderLine('Content-Type'), 'text/html') !== 0) {
                    throw new \RuntimeException('Publisher HTML unavailable.');
                }
                $html = Utils::copyToString($stream, 750001);
            } finally {
                $stream->close();
            }
            if (strlen($html) > 750000) {
                throw new \RuntimeException('Publisher page exceeds the supported size.');
            }

            $excerpt = $this->excerpt($html, $code);
            if (!$excerpt) {
                throw new \RuntimeException('The publisher page did not identify the requested standard.');
            }

            return ['notice' => null, 'sources' => [[
                'id' => 'WEB1', 'publisher' => $publisher, 'reference' => $code, 'url' => $url,
                'excerpt' => $excerpt, 'checked_at' => now()->toIso8601String(),
            ]]];
        } catch (\Throwable $error) {
            return ['sources' => [], 'notice' => 'Michael could not verify '.$code.' with the publisher.'];
        }
    }

    private function allowed(string $url, string $publisher): bool
    {
        $domain = ['ISO' => 'iso.org', 'ISO/IEC' => 'iso.org', 'FSC' => 'fsc.org', 'API' => 'api.org'][$publisher] ?? null;
        $parts = parse_url($url);
        return $domain && ($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), [$domain, 'www.'.$domain, $publisher === 'FSC' ? 'connect.fsc.org' : $domain], true)
            && !isset($parts['user']) && !isset($parts['pass'])
            && (!isset($parts['port']) || $parts['port'] === 443);
    }

    private function excerpt(string $html, string $code): ?string
    {
        $document = new DOMDocument();
        if (!@$document->loadHTML($html, LIBXML_NONET)) {
            return null;
        }
        $xpath = new DOMXPath($document);
        foreach ($xpath->query('//script|//style|//nav|//footer|//noscript|//header') as $node) {
            $node->parentNode->removeChild($node);
        }
        $body = $xpath->query('//main')->item(0) ?: $xpath->query('//body')->item(0);
        if (!$body) {
            return null;
        }
        $text = preg_replace('/\s+/u', ' ', trim($body->textContent));
        if (!$text || !preg_match('/'.preg_quote($code, '/').'/iu', $text, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        return mb_strcut($text, max(0, $match[0][1] - 100), 1600, 'UTF-8');
    }
}
