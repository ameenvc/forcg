<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

class StandardsCatalogue
{
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function entries(): array
    {
        $entries = config('standards_catalogue', []);
        foreach (config('standards_feeds', []) as $key => $source) {
            foreach ($this->snapshot($key)['entries'] ?? [] as $name => $entry) {
                foreach ($entries as $existingName => $existing) {
                    if (strcasecmp($existing[1], $entry[1]) === 0) {
                        unset($entries[$existingName]);
                    }
                }
                $entries[$name] = $entry;
            }
        }

        return $entries;
    }

    public function registerRows(\Illuminate\Support\Collection $standards, array $catalogue): \Illuminate\Support\Collection
    {
        $saved = $standards->groupBy(function ($standard) {
            return $this->familyKey(($standard->code ?? null) ?: $standard->name);
        });
        $rows = collect($catalogue)->groupBy(function ($entry) {
            return $this->familyKey($entry[1]);
        }, true)->map(function ($editions, $family) use ($saved) {
            $editions = $editions->sort(function ($left, $right) {
                return strnatcasecmp($right[2], $left[2]);
            });
            $entry = $editions->first();
            $name = $editions->keys()->first();
            $other = $saved->pull($family, collect())->sort(function ($left, $right) {
                return strnatcasecmp((string) ($right->edition ?? ''), (string) ($left->edition ?? ''));
            })->values();
            $current = $other->first(function ($standard) use ($name, $entry) {
                return strcasecmp($standard->name, $name) === 0;
            }) ?? $other->first(function ($standard) use ($entry) {
                return ($standard->edition ?? null) === $entry[2];
            });

            return [
                'entry' => $entry, 'name' => $name, 'saved' => $current,
                'older' => $current ? $other->where('id', '!=', $current->id) : $other,
            ];
        })->values();

        return $rows->concat($saved->map(function ($editions) {
            $ordered = $editions->sort(function ($left, $right) {
                return strnatcasecmp((string) ($right->edition ?? ''), (string) ($left->edition ?? ''));
            })->values();
            $current = $ordered->shift();

            return ['entry' => null, 'name' => $current->name, 'saved' => $current, 'older' => $ordered];
        }))->sortBy(function ($row) {
            if ($row['saved'] && !empty($row['saved']->applicable)) {
                return 0;
            }

            return $row['older']->contains(function ($standard) {
                return !empty($standard->applicable);
            }) ? 1 : 2;
        })->values();
    }

    public function familyKey(string $name): string
    {
        $key = strtoupper(trim($name));
        if (preg_match('/^ISO(?:\s*\/\s*IEC)?\s*(\d+(?:-\d+)*)(?![\d-])(?=\s|:|$)/', $key, $match)) {
            return 'ISO '.$match[1];
        }
        if (preg_match('/^FSC-STD-\d+(?:-\d+)+/', $key, $match)) {
            return $match[0];
        }
        if (preg_match('/^API\s*(?:SPEC(?:IFICATION)?\s*)?(Q[12])\b/', $key, $match)) {
            return 'API '.$match[1];
        }

        return preg_replace('/\s*:\s*\d{4}$/', '', $key);
    }

    public function sources(): array
    {
        $status = [];
        foreach (config('standards_feeds', []) as $key => $source) {
            $status[$source['label']] = [
                'configured' => !empty($source['url']),
                'refreshed_at' => $this->snapshot($key)['refreshed_at'] ?? null,
            ];
        }

        return $status;
    }

    public function refresh(string $key, array $source): int
    {
        $url = $source['url'];
        $parts = parse_url($url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            throw new RuntimeException('Invalid feed URL.');
        }

        $headers = ['Accept' => 'application/json'];
        if ($source['token']) {
            $headers['Authorization'] = 'Bearer '.$source['token'];
        }
        $response = $this->client->get($url, [
            'headers' => $headers, 'timeout' => 15, 'allow_redirects' => false,
            'stream' => true, 'http_errors' => false,
        ]);
        $body = $response->getBody();
        try {
            if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
                throw new RuntimeException('The publisher feed did not return a successful response.');
            }
            $json = \GuzzleHttp\Psr7\Utils::copyToString($body, 2000001);
        } finally {
            $body->close();
        }
        if (strlen($json) > 2000000) {
            throw new RuntimeException('Publisher feed exceeds the supported size.');
        }

        $payload = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        $data = Validator::make(is_array($payload) ? $payload : [], [
            'standards' => 'required|array|min:1|max:1000',
            'standards.*.publisher' => ['required', Rule::in($source['publishers'])],
            'standards.*.code' => ['required', 'string', 'max:100', 'distinct', 'regex:/^[A-Za-z0-9 .\/-]+$/'],
            'standards.*.edition' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9. -]+$/'],
            'standards.*.title' => 'required|string|max:255',
            'standards.*.status' => 'required|in:published',
            'standards.*.url' => 'required|url|max:1000',
        ])->validate();

        $entries = [];
        $codes = [];
        foreach ($data['standards'] as $row) {
            $parts = parse_url($row['url']);
            $host = strtolower($parts['host'] ?? '');
            $validDomain = collect($source['domains'])->contains(function ($domain) use ($host) {
                return $host === $domain || substr($host, -strlen('.'.$domain)) === '.'.$domain;
            });
            $code = strtoupper(trim($row['code']));
            $expectedPrefix = $row['publisher'] === 'FSC' ? 'FSC-' : $row['publisher'].' ';
            if (!$validDomain || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
                || strpos($code, $expectedPrefix) !== 0) {
                throw new RuntimeException('A standard has an invalid publisher reference.');
            }
            if (isset($codes[$code])) {
                throw new RuntimeException('The publisher feed contains more than one edition for a code.');
            }
            $codes[$code] = true;
            $edition = trim($row['edition']);
            $name = trim($row['code']).($row['publisher'] === 'FSC' ? ' ' : ':').$edition;
            $entries[$name] = [$row['publisher'], trim($row['code']), $edition, $row['title'], $row['url']];
        }

        $path = $this->path($key);
        File::ensureDirectoryExists(dirname($path));
        File::replace($path, json_encode(['refreshed_at' => now()->toIso8601String(), 'entries' => $entries], JSON_THROW_ON_ERROR));

        return count($entries);
    }

    private function snapshot(string $key): array
    {
        $path = $this->path($key);

        return File::exists($path) ? (json_decode(File::get($path), true) ?: []) : [];
    }

    private function path(string $key): string
    {
        return storage_path('app/standards-catalogue/'.$key.'.json');
    }
}
