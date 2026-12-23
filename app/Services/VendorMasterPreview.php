<?php

namespace App\Services;

use App\Vendor;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class VendorMasterPreview
{
    public function ready(): bool
    {
        return (bool) config('vendor_master.endpoint')
            && trim((string) config('vendor_master.legal_entity')) !== ''
            && Schema::hasColumns('vendor', ['vendor_account_number', 'vendor_legal_entity']);
    }

    public function preview(): array
    {
        $endpoint = config('vendor_master.endpoint');
        $url = parse_url($endpoint);
        if (!filter_var($endpoint, FILTER_VALIDATE_URL) || ($url['scheme'] ?? '') !== 'https'
            || isset($url['user']) || isset($url['pass']) || isset($url['fragment'])) {
            throw new RuntimeException('Invalid vendor master endpoint.');
        }

        $client = Http::acceptJson()->timeout(15)->withOptions(['allow_redirects' => false, 'stream' => true]);
        if ($token = config('vendor_master.token')) {
            $client = $client->withToken($token);
        }
        $response = $client->get($endpoint);
        $stream = $response->toPsrResponse()->getBody();
        try {
            if (!$response->successful()) {
                throw new RuntimeException('The source rejected the preview request.');
            }
            $body = \GuzzleHttp\Psr7\Utils::copyToString($stream, 2000001);
            if (strlen($body) > 2000000) {
                throw new RuntimeException('Vendor master response exceeds the preview limit.');
            }
        } finally {
            $stream->close();
        }

        $payload = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
        $records = $payload['records'] ?? null;
        if (!is_array($records) || array_values($records) !== $records || count($records) > 500) {
            throw new RuntimeException('Expected a records array with at most 500 rows.');
        }

        $entity = $this->key(config('vendor_master.legal_entity'));
        $vendors = Vendor::whereRaw('UPPER(TRIM(vendor_legal_entity)) = ?', [$entity])
            ->whereNotNull('vendor_account_number')
            ->get(['id', 'vendor_name', 'vendor_account_number', 'is_deleted'])
            ->groupBy(function (Vendor $vendor) {
                return $this->key($vendor->vendor_account_number);
            });
        $counts = [];
        $rows = [];
        foreach ($records as $record) {
            $record = is_array($record) ? $record : [];
            $number = $this->field($record['vendor_number'] ?? null, 80);
            $name = $this->field($record['name'] ?? null, 255);
            $rowEntity = $this->field($record['legal_entity'] ?? null, 80);
            $active = $record['active'] ?? null;
            $key = $this->key($number ?? '');
            $validIdentity = $number !== null && $rowEntity !== null && $this->key($rowEntity) === $entity;
            if ($validIdentity) {
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
            $rows[] = compact('number', 'name', 'rowEntity', 'active', 'key', 'validIdentity');
        }

        return array_map(function (array $row) use ($vendors, $counts) {
            $matches = $vendors->get($row['key'], collect());
            $vendor = $matches->count() === 1 && $row['validIdentity'] ? $matches->first() : null;
            if (!$row['validIdentity'] || $row['name'] === null || !is_bool($row['active'])) {
                $status = 'Invalid fields or outside configured legal entity';
            } elseif ($counts[$row['key']] > 1 || $matches->count() > 1) {
                $status = 'Duplicate account';
            } elseif ($vendor && $vendor->is_deleted) {
                $status = 'Archived in cgbod';
            } elseif (!$row['active']) {
                $status = 'Inactive in source';
            } elseif (!$vendor) {
                $status = 'New vendor';
            } else {
                $status = trim((string) $vendor->vendor_name) === $row['name'] ? 'Unchanged' : 'Name change';
            }

            return [
                'number' => $row['number'], 'name' => $row['name'], 'entity' => $row['rowEntity'],
                'vendor' => $vendor, 'status' => $status,
            ];
        }, $rows);
    }

    private function key(string $value): string
    {
        return strtoupper(trim($value));
    }

    private function field($value, int $limit): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);

        return $value !== '' && mb_strlen($value) <= $limit ? $value : null;
    }
}
