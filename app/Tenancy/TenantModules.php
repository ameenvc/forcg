<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenantModules
{
    public static function catalog()
    {
        return config('tenant_modules.catalog');
    }

    /** Catalog sorted A-Z by displayed label, for super-admin display only. Keys and saved order are unchanged. */
    public static function catalogAlphabetical()
    {
        $catalog = self::catalog();
        uasort($catalog, function ($a, $b) { return strnatcasecmp($a['label'], $b['label']); });
        return $catalog;
    }

    /** Inline CSS variables placing item $index (0-based) of $count so an A-Z list reads down each column with evenly filled columns, for 1-6 columns. */
    public static function columnPlacement($index, $count)
    {
        $style = [];
        for ($columns = 1; $columns <= 6; $columns++) {
            // Spread items evenly: the first columns take one extra item when the count does not divide evenly.
            $base = intdiv($count, $columns);
            $extra = $count % $columns;
            $column = 0;
            $start = 0;
            for ($c = 0; $c < $columns; $c++) {
                $length = $base + ($c < $extra ? 1 : 0);
                if ($index < $start + $length) { $column = $c; break; }
                $start += $length;
            }
            $style[] = '--sa-c' . $columns . ':' . ($column + 1);
            $style[] = '--sa-r' . $columns . ':' . ($index - $start + 1);
        }
        return implode(';', $style);
    }

    public static function keys()
    {
        return array_keys(self::catalog());
    }

    public static function normalize(array $keys)
    {
        foreach ($keys as $key) {
            if (!is_string($key) || !array_key_exists($key, self::catalog())) {
                throw ValidationException::withMessages(['modules' => 'Select only recognized CGBOD modules.']);
            }
        }
        $keys = array_values(array_unique($keys));
        foreach ($keys as $key) {
            foreach (self::catalog()[$key]['requires'] ?? [] as $parent) {
                if (!in_array($parent, $keys, true)) {
                    throw ValidationException::withMessages(['modules' => self::catalog()[$key]['label'] . ' requires ' . self::catalog()[$parent]['label'] . '.']);
                }
            }
        }
        return array_values(array_intersect(self::keys(), $keys));
    }

    public static function enabled(Tenant $tenant)
    {
        return $tenant->enabled_modules === null ? self::keys() : array_values(array_intersect(self::keys(), array_filter((array) $tenant->enabled_modules, 'is_string')));
    }

    public static function allows(Tenant $tenant, array $required)
    {
        foreach ($required as $key) { if (!is_string($key) || !in_array($key, self::keys(), true)) { return false; } }
        return !array_diff($required, self::enabled($tenant));
    }

    public static function currentEnabled($key)
    {
        if (!config('tenancy.enabled')) { return true; }
        $tenant = app(TenantContext::class)->tenant;
        return $tenant && self::allows($tenant, [$key]);
    }

    public static function defaults($plan)
    {
        $row = DB::connection(config('tenancy.central_connection'))->table('saas_plan_modules')->where('plan', $plan)->first();
        $keys = $row ? json_decode($row->modules, true) : config('tenant_modules.plan_defaults.' . $plan, ['*']);
        if (!is_array($keys)) { throw new \RuntimeException('Invalid plan module configuration.'); }
        return in_array('*', $keys, true) ? self::keys() : self::normalize($keys);
    }

    public static function selection(array $data, $plan)
    {
        if (!in_array($data['modules_mode'] ?? 'plan', ['plan', 'custom'], true) || (isset($data['modules']) && !is_array($data['modules']))) { throw ValidationException::withMessages(['modules' => 'Invalid module selection.']); }
        return ($data['modules_mode'] ?? 'plan') === 'plan' ? self::defaults($plan) : self::normalize($data['modules'] ?? []);
    }

    public static function mask($model)
    {
        $tenant = app(TenantContext::class)->tenant;
        if (!$tenant || $tenant->enabled_modules === null || !is_object($model)) { return $model; }
        $copy = clone $model;
        foreach (self::catalog() as $key => $module) {
            if ($module['legacy']) { $copy->{$module['legacy']} = self::allows($tenant, [$key]) ? 1 : 0; }
        }
        return $copy;
    }

    public static function commandModules($task)
    {
        return config('tenant_modules.tasks.' . $task, self::keys());
    }

    public static function forRoute($route, $request = null)
    {
        if (!$route) { return []; }
        $explicit = $route->getAction('tenant_modules');
        if (is_array($explicit)) { return self::normalize($explicit); }
        $action = $route->getActionName();
        $parts = explode('@', $action, 2);
        $class = strtolower(class_basename($parts[0]));
        $method = strtolower($parts[1] ?? '');
        $uri = strtolower($route->uri());
        if ($class === 'internalauditcontroller' && in_array($method, ['auditlog', 'logsearch'], true)) { return ['auditmanagement', 'auditschedulelogs']; }
        if ($class === 'admincontroller' && strpos($parts[0], '\\Saas\\') === false) {
            $mapped = config('tenant_modules.admin_methods.' . $method);
            if ($mapped !== null) { return $mapped; }
            if (in_array($method, config('tenant_modules.admin_core_methods'), true)) { return []; }
        }
        // Context registers share URLs; the "changes" kind belongs to the standalone Change Log.
        if ($class === 'contextcontroller' && in_array($method, ['record', 'export'], true) && $route->parameter('kind') === 'changes') { return ['change_log']; }
        $mapped = config('tenant_modules.controllers.' . $class);
        if ($mapped !== null) { return $mapped; }
        if ($class === 'usercontroller' && $method === 'scoring') { return ['esg_scoring']; }
        if ($class === 'tenantfilecontroller' && $request) {
            $uri = strtolower($request->path());
            $folder = explode('/', $uri)[1] ?? '';
            $files = [
                'auditchecklist' => ['auditmanagement'], 'images' => ['auditmanagement'],
                'modulereporttemplates' => ['auditmanagement'],
                'documentdraftgovernancehubcontent' => ['documentmanagement'],
                'documentgovernancehubcontent' => ['documentmanagement'], 'documentmodule' => ['documentmanagement'], 'documents' => ['documentmanagement'],
                'incidentfiles' => ['incidentreport'], 'occupationalhealth' => ['occhealth'],
                'calibration' => ['calibration'], 'complaint' => ['complaintmanagement'], 'compliance_files' => ['compliance'],
                'context_files' => ['contextmanagement'], 'customer_satisfaction' => ['customer_satisfaction'],
                'elearning' => ['elearning'], 'emergency' => ['emergencyresponse'], 'envinfo' => ['enviaspects'],
                // This legacy folder mixes attachments from four modules; require all until files have typed ownership.
                'issue_files' => ['correctiveaction', 'incidentreport', 'emergencyresponse', 'auditmanagement'],
                'issue_hse' => ['hse'], 'mitigation' => ['riskmanagement'], 'nearmiss' => ['nearmiss'],
                'objectives_files' => ['objectives'], 'ohsinfo' => ['ohsrisk'], 'opportunity' => ['opportunity'],
                'product_service' => ['correctiveaction'], 'riskinfo' => ['riskmanagement'], 'vendor' => ['vendormanagement'], 'waste' => ['wastemanagement'],
                'clientlogos' => [], 'profile' => [], 'chat_files' => [],
            ];
            return $files[$folder] ?? self::keys();
        }
        // Grouped routes also cover shared admin/approval helpers with generic method names.
        $patterns = [
            'complaintmanagement' => '#(?:^|/)(?:complaint|complaints)(?:/|$)|complaint#',
            'customer_satisfaction' => '#customer-satisfaction|customer_satisfaction#',
            'compliance' => '#compliance|regulatory|legal-document#',
            'documentmanagement' => '#document|doctype|docmaster|governancehub#',
            'esg_scoring' => '#(?:^|/)score(?:/|$)#',
            'riskmanagement' => '#(?:^|/)(?:risk|risks|riskinfo|mitigation)(?:/|$)|riskmanagement#',
            'ohsrisk' => '#ohsrisk|ohsinfo#',
            'enviaspects' => '#(?:^|/)(?:enviaspects|enviinfo)(?:/|$)|admin/(?:remove-env|edit-env|addcategory)#',
            'auditmanagement' => '#audit|actionsystem|checklist#',
            'correctiveaction' => '#corrective|detection-stage#',
            'objectives' => '#objective#', 'opportunity' => '#opportunit#',
            'managementreview' => '#managementreview|admin/management/#',
            'emergencyresponse' => '#emergency#', 'contextmanagement' => '#(?:^|/)context(?:/|$)|context_files#',
            'vendormanagement' => '#vendor#', 'incidentreport' => '#incident#',
            'hse' => '#(?:^|/)(?:hse|issue_hse)(?:/|$)#', 'hr' => '#(?:^|/)hr(?:/|$)|employee#',
            'maintainance' => '#maintainance|maintenance#', 'calibration' => '#calibration|caldetails|calinst#',
            'occhealth' => '#occupationhealth|occupationalhealth|admin/health/#',
            'wastemanagement' => '#waste#', 'nearmiss' => '#nearmiss#', 'elearning' => '#elearning|e-learning#',
            'energyperformance' => '#energy-performance|energy-access|(?:^|/)energy/readings#',
            'change_log' => '#change-log|changelog#',
        ];
        foreach ($patterns as $key => $pattern) { if (preg_match($pattern, $uri . ' ' . $method)) { return [$key]; } }
        if (strpos($parts[0], '\\Auth\\') !== false || $class === 'tenantpasswordcontroller') { return []; }
        if ($class === 'usercontroller') { return []; }
        if (in_array($class, ['profilecontroller', 'homecontroller', 'basecontroller', 'locationcontroller', 'divisioncontroller', 'countrycontroller', 'mfacontroller', 'tenantfilecontroller'], true)) { return []; }
        if ($action === 'Closure' || ($class === 'viewcontroller' && in_array($uri, ['user/register', 'dashboard', 'login'], true))) { return []; }
        // New/unmapped business actions do not bypass a restricted selection.
        return self::keys();
    }

    public static function forJob($class)
    {
        $mapped = config('tenant_modules.jobs.' . str_replace('\\', '_', $class));
        if (is_array($mapped)) { return self::normalize($mapped); }
        return in_array($class, config('tenant_modules.core_jobs'), true) ? [] : self::keys();
    }
}
