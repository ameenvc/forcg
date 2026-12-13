<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Tenancy\Hosting;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantReadiness;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReadinessProbeController extends Controller
{
    public function show(Request $request)
    {
        $key = (string) config('tenancy.readiness.key');
        $host = strtolower($request->getHost());
        $challenge = $request->header('X-CGBOD-Readiness-Challenge', '');
        $time = $request->header('X-CGBOD-Readiness-Time', '');
        $signature = $request->header('X-CGBOD-Readiness-Signature', '');
        if (strlen($key) < 32 || !preg_match('/^[a-f0-9]{64}$/D', $challenge) || !preg_match('/^[0-9]{10}$/D', $time)
            || abs(time() - (int) $time) > 60 || !hash_equals(TenantReadiness::requestSignature($host, $challenge, $time, $key), $signature)) {
            return response('', 404, ['Cache-Control' => 'no-store, private']);
        }
        $tenant = app(TenantContext::class)->tenant;
        abort_unless($tenant && Hosting::isLocal($tenant) && $tenant->status === 'active' && $tenant->provisioned_at, 404);
        $ready = false;
        try {
            DB::connection('tenant')->select('SELECT 1');
            $owners = [];
            foreach (['users', 'admins'] as $table) {
                // Only the users table carries an "approved" flag; the admins table has never had one.
                $columns = Schema::connection('tenant')->getColumnListing($table);
                $hasApproved = in_array('approved', $columns, true);
                $rows = DB::connection('tenant')->table($table)->where('email', $tenant->owner_email)
                    ->get($hasApproved ? ['password', 'approved', 'type'] : ['password', 'type']);
                if (count($rows) !== 1 || ($hasApproved && (int) $rows[0]->approved !== 1) || (int) $rows[0]->type !== 1 || !$rows[0]->password) {
                    throw new \RuntimeException('Owner is unavailable.');
                }
                $owners[] = $rows[0]->password;
            }
            $ready = hash_equals($owners[0], $owners[1]) && DB::connection('tenant')->table('companysize')->where('id', 1)->exists();
        } catch (\Throwable $e) {
            // Only a generic signed result leaves the node; no DB errors or credentials.
            $ready = false;
        }
        $payload = ['version' => 1, 'tenant' => (int) $tenant->id, 'host' => $host, 'node' => Hosting::nodeId($tenant),
            'challenge' => $challenge, 'time' => $time, 'status' => $ready ? 'ready' : 'unavailable'];
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
        return response($body, $ready ? 200 : 503, ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff', 'X-CGBOD-Readiness-Signature' => hash_hmac('sha256', $body, $key)]);
    }
}
