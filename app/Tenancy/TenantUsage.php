<?php

namespace App\Tenancy;

use App\Http\Middleware\TrackModuleActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Read-only weekly usage totals from a tenant database for the platform control center.
 * Only aggregate counts leave this class; no user names, emails or per-person activity.
 */
class TenantUsage
{
    const CONNECTION = 'saas_tenant_usage';

    /** The last 7 days including today, oldest first, in the application timezone. */
    public static function days(?Carbon $today = null)
    {
        $today = ($today ?: Carbon::now())->copy()->startOfDay();
        $days = [];
        for ($i = 6; $i >= 0; $i--) { $days[] = $today->copy()->subDays($i); }
        return $days;
    }

    public static function summary(Tenant $tenant)
    {
        $days = self::days();
        $result = [
            'state' => 'ok', 'days' => $days, 'modules' => [], 'max' => 0, 'total' => 0, 'users' => 0,
            'since' => null, 'signins' => null, 'signin_total' => 0, 'unused' => [], 'untracked' => [],
            'timezone' => config('app.timezone'),
        ];
        if (!$tenant->provisioned_at) { return ['state' => 'not_provisioned'] + $result; }
        try {
            if (!Hosting::isLocal($tenant)) { return ['state' => 'remote'] + $result; }
        } catch (\Throwable $e) {
            return ['state' => 'unavailable'] + $result;
        }
        try {
            $db = self::connect($tenant);
            $schema = $db->getSchemaBuilder();
            $first = $days[0]->toDateString();
            $last = end($days)->toDateString();
            if ($schema->hasTable('viewlogs')) {
                $result['signins'] = array_fill_keys(array_map(function ($d) { return $d->toDateString(); }, $days), 0);
                $labels = [];
                foreach ($days as $day) { $labels[$day->format('d-m-Y')] = $day->toDateString(); }
                $rows = $db->table('viewlogs')->whereIn('last_login_date', array_keys($labels))
                    ->select('last_login_date', DB::raw('count(*) as c'))->groupBy('last_login_date')->get();
                foreach ($rows as $row) { $result['signins'][$labels[$row->last_login_date]] = (int) $row->c; }
                $result['signin_total'] = array_sum($result['signins']);
            }
            if (!$schema->hasTable('module_visits')) { return ['state' => 'not_started'] + $result; }
            $since = $db->table('module_visits')->min('visited_at');
            $result['since'] = $since ? Carbon::parse($since) : null;
            if (!$since) { return ['state' => 'waiting'] + $result; }

            $catalog = TenantModules::catalog();
            $rows = $db->table('module_visits')->whereBetween('visited_on', [$first, $last])
                ->select('module_name', 'visited_on', DB::raw('count(*) as c'))->groupBy('module_name', 'visited_on')->get();
            $modules = [];
            foreach ($rows as $row) {
                if (!isset($catalog[$row->module_name])) { continue; }
                $key = $row->module_name;
                if (!isset($modules[$key])) {
                    $modules[$key] = ['key' => $key, 'label' => $catalog[$key]['label'], 'total' => 0,
                        'days' => array_fill_keys(array_map(function ($d) { return $d->toDateString(); }, $days), 0)];
                }
                $date = substr((string) $row->visited_on, 0, 10);
                if (array_key_exists($date, $modules[$key]['days'])) {
                    $modules[$key]['days'][$date] += (int) $row->c;
                    $modules[$key]['total'] += (int) $row->c;
                }
            }
            uasort($modules, function ($a, $b) { return [$b['total'], $a['label']] <=> [$a['total'], $b['label']]; });
            $result['modules'] = array_values($modules);
            $result['total'] = array_sum(array_column($result['modules'], 'total'));
            foreach ($result['modules'] as $module) { $result['max'] = max($result['max'], max($module['days'])); }
            $result['users'] = (int) $db->table('module_visits')->whereBetween('visited_on', [$first, $last])
                ->whereNotNull('user_id')->distinct()->count('user_id');

            $tracked = TrackModuleActivity::trackedModules();
            foreach (TenantModules::enabled($tenant) as $key) {
                if (!in_array($key, $tracked, true)) { $result['untracked'][] = $catalog[$key]['label']; }
                elseif (!isset($modules[$key])) { $result['unused'][] = $catalog[$key]['label']; }
            }
            return $result;
        } catch (\Throwable $e) {
            return ['state' => 'unavailable'] + $result;
        } finally {
            DB::purge(self::CONNECTION);
        }
    }

    /** Intensity step 0-4 for a day cell, relative to the busiest cell of the week. */
    public static function level($count, $max)
    {
        return $count <= 0 || $max <= 0 ? 0 : max(1, min(4, (int) ceil(4 * $count / $max)));
    }

    private static function connect(Tenant $tenant)
    {
        $config = Hosting::databaseConfig();
        if (!in_array($config['driver'] ?? null, ['mysql', 'sqlite'], true)) {
            throw new \RuntimeException('Unsupported tenant database driver.');
        }
        $central = DB::connection(config('tenancy.central_connection'));
        if (!$tenant->database_name || $tenant->database_name === $central->getDatabaseName()
            || ($config['driver'] === 'mysql' && !preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $tenant->database_name))) {
            throw new \RuntimeException('Tenant must use its own database.');
        }
        if ($config['driver'] === 'sqlite' && !is_file($tenant->database_name)) {
            throw new \RuntimeException('Tenant database file is missing.');
        }
        unset($config['name']);
        $config['url'] = null;
        $config['database'] = $tenant->database_name;
        config(['database.connections.' . self::CONNECTION => $config]);
        DB::purge(self::CONNECTION);
        $db = DB::connection(self::CONNECTION);
        if ($config['driver'] === 'mysql') { $db->statement('SET SESSION TRANSACTION READ ONLY'); }
        return $db;
    }
}
