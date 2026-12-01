<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class TenantReadiness
{
    private function table() { return DB::connection(config('tenancy.central_connection'))->table('saas_readiness_checks'); }

    public static function hostname(Tenant $tenant)
    {
        $host = strtolower(config('tenancy.host_prefix') . $tenant->slug . '.' . config('tenancy.base_domain'));
        if (strlen($host) > 253 || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || Hostname::slug($host, config('tenancy.base_domain'), config('tenancy.host_prefix')) !== $tenant->slug) {
            throw new RuntimeException('Tenant hostname is invalid.');
        }
        return $host;
    }

    public static function fingerprint(Tenant $tenant)
    {
        return hash('sha256', json_encode([1, $tenant->id, self::hostname($tenant), Hosting::nodeId($tenant), $tenant->database_name, $tenant->owner_email, $tenant->status, (string) $tenant->provisioned_at]));
    }

    public static function summary(Tenant $tenant, $record)
    {
        if (!$tenant->provisioned_at || $tenant->status !== 'active') { return 'blocked'; }
        if (!$record) { return 'unverified'; }
        if ($record->hostname !== self::hostname($tenant) || $record->hosting_node !== Hosting::nodeId($tenant) || !hash_equals(self::fingerprint($tenant), $record->fingerprint)) { return 'stale'; }
        if (in_array($record->status, ['queued', 'running'], true)) { return 'checking'; }
        if (!$record->checked_at) { return $record->status; }
        $age = now()->timestamp - \Carbon\Carbon::parse($record->checked_at)->timestamp;
        $maxAge = max(60, min(86400, (int) config('tenancy.readiness.max_age', 900)));
        if ($age < 0 || $age > $maxAge) { return 'stale'; }
        return $record->status === 'passed' && $record->dns_status === 'passed' && $record->https_status === 'passed' && $record->app_status === 'passed' ? 'ready' : ($record->status === 'passed' ? 'failed' : $record->status);
    }

    public function queued(Tenant $tenant, $operationId)
    {
        $this->table()->updateOrInsert(['tenant_id' => $tenant->id], [
            'operation_id' => $operationId, 'hostname' => self::hostname($tenant), 'hosting_node' => Hosting::nodeId($tenant),
            'fingerprint' => self::fingerprint($tenant), 'status' => 'queued', 'dns_status' => 'not_checked', 'https_status' => 'not_checked', 'app_status' => 'not_checked',
            'dns_message' => null, 'https_message' => null, 'app_message' => null, 'checked_at' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function finishPending(Tenant $tenant, $operationId, $status)
    {
        $this->table()->where('tenant_id', $tenant->id)->where('operation_id', $operationId)->whereIn('status', ['queued', 'running'])
            ->update(['status' => $status, 'updated_at' => now()]);
    }

    public static function requestSignature($host, $challenge, $time, $key)
    {
        return hash_hmac('sha256', "cgbod-readiness-v1\n" . $host . "\n" . $challenge . "\n" . $time, $key);
    }

    public function check(Tenant $tenant, $operationId)
    {
        Hosting::assertLocal($tenant);
        $this->queued($tenant, $operationId);
        $this->table()->where('tenant_id', $tenant->id)->update(['status' => 'running']);
        $result = ['status' => 'failed', 'dns_status' => 'not_checked', 'https_status' => 'not_checked', 'app_status' => 'not_checked',
            'dns_message' => null, 'https_message' => null, 'app_message' => null];
        if (!$tenant->provisioned_at || $tenant->status !== 'active') {
            $result['status'] = 'blocked'; $result['app_message'] = 'Provision the workspace and enable access before checking readiness.';
            return $this->save($tenant, $operationId, $result);
        }
        $host = self::hostname($tenant);
        try {
            $addresses = app(ReadinessDns::class)->resolve($host);
            if (!$addresses || count($addresses) > 16) { throw new RuntimeException('Invalid DNS answers.'); }
            foreach ($addresses as $address) { if (!ReadinessDns::publicAddress($address)) { throw new RuntimeException('Non-public address.'); } }
            $result['dns_status'] = 'passed'; $result['dns_message'] = 'Hostname resolves to public addresses from the assigned node.';
        } catch (\Throwable $e) {
            $result['dns_status'] = 'failed'; $result['dns_message'] = 'DNS must resolve to public addresses. Check the record and propagation.';
            return $this->save($tenant, $operationId, $result);
        }
        $key = (string) config('tenancy.readiness.key'); $configured = strlen($key) >= 32;
        $challenge = bin2hex(random_bytes(32)); $time = (string) time();
        $headers = $configured ? ['X-CGBOD-Readiness-Challenge' => $challenge, 'X-CGBOD-Readiness-Time' => $time,
            'X-CGBOD-Readiness-Signature' => self::requestSignature($host, $challenge, $time, $key)] : [];
        try {
            $response = app(ReadinessTransport::class)->probe($host, $addresses[0], $headers);
            $result['https_status'] = 'passed'; $result['https_message'] = 'Public HTTPS connection and certificate verified.';
        } catch (\Throwable $e) {
            $result['https_status'] = 'failed'; $result['https_message'] = 'HTTPS connection or certificate could not be verified.';
            for ($cause = $e; $cause; $cause = $cause->getPrevious()) {
                if ($cause instanceof ReadinessResponseTooLarge) {
                    $result['https_status'] = 'passed'; $result['https_message'] = 'Public HTTPS connection and certificate verified.';
                    $result['app_status'] = 'failed'; $result['app_message'] = 'Application health response exceeded the allowed size.';
                    break;
                }
            }
            return $this->save($tenant, $operationId, $result);
        }
        $result['app_status'] = 'failed'; $result['app_message'] = 'The tenant application did not return a valid matching health response. Check its deployment and node configuration.';
        if (!$configured) {
            $result['app_status'] = 'not_configured'; $result['app_message'] = 'Configure the readiness signing key on this node and its application instances.';
        } else {
            $body = $response['body'] ?? ''; $signature = $response['signature'] ?? '';
            $payload = is_string($body) && strlen($body) <= 4096 ? json_decode($body, true) : null;
            $expected = ['version' => 1, 'tenant' => (int) $tenant->id, 'host' => $host, 'node' => Hosting::nodeId($tenant), 'challenge' => $challenge, 'time' => $time, 'status' => 'ready'];
            if (($response['status'] ?? null) === 200 && is_array($payload) && $payload === $expected && is_string($signature)
                && hash_equals(hash_hmac('sha256', $body, $key), $signature)) {
                $result['app_status'] = 'passed'; $result['app_message'] = 'Correct tenant and node confirmed; core database and owner-account checks passed.';
                $result['status'] = 'passed';
            }
        }
        return $this->save($tenant, $operationId, $result);
    }

    private function save(Tenant $tenant, $operationId, array $result)
    {
        return DB::connection(config('tenancy.central_connection'))->transaction(function () use ($tenant, $operationId, $result) {
            $current = Tenant::where('id', $tenant->id)->lockForUpdate()->firstOrFail();
            $record = $this->table()->where('tenant_id', $tenant->id)->where('operation_id', $operationId)->lockForUpdate()->first(['fingerprint']);
            if (!$record) { return false; }
            if (!hash_equals(self::fingerprint($current), $record->fingerprint)) { $result['status'] = 'stale'; }
            $this->table()->where('tenant_id', $tenant->id)->where('operation_id', $operationId)->update(array_merge($result, ['checked_at' => now(), 'updated_at' => now()]));
            app(TenantManager::class)->audit($current, 'readiness_' . $result['status']);
            return $result['status'] === 'passed';
        });
    }
}
