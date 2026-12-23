<?php

namespace App\Providers;

use App\SuperAdmin;
use App\User;
use App\UserGate;
use App\Admin;
use App\ClientDetail;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(\App\Services\CalibrationDepartments::class);

        $this->app->singleton(\App\Services\PersonAvatar::class);
        $this->app->alias(\App\Services\PersonAvatar::class, 'person.avatar');
        $this->app->singleton(\App\Services\EmployeeAvatarBadges::class);
        $this->app->alias(\App\Services\EmployeeAvatarBadges::class, 'employee.avatar.badges');

    }

    public function getEnabled($key, $integerIDs, $userGates)
    {
        $enable_all_user_ids = $userGates->where('key', $key)->pluck('users_id')->toArray();
        $enable_all = array_intersect($enable_all_user_ids, $integerIDs) === $integerIDs ? 1 : 0;
        return $enable_all;
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Laravel 8+ defaults pagination links to Tailwind; keep the Bootstrap markup these views were built for.
        Paginator::useBootstrap();

        // Central SaaS pages and CLI setup must not query company module tables.
        if (config('tenancy.enabled') && !app(\App\Tenancy\TenantContext::class)->tenant) {
            return;
        }

        // if (app()->environment('remote')) {
        //     URL::forceScheme('https');
        // }
        if (Schema::hasTable('client_details')) {
            $client = ClientDetail::first();
            if ($client && $client->appname_to_display) {
                config(['app.name' => $client->appname_to_display]);
            }
        }
        DB::listen(function ($query) {
            // Refresh request-local authorization after privilege/account writes, including raw query-builder writes.
            if (preg_match('/^\s*(insert|update|delete|replace|truncate)\b/i', $query->sql)
                && preg_match('/\b(user_gates|users)\b/i', $query->sql)) {
                app(\App\Services\RequestPermissions::class)->forget();
            }
            $metrics = request()->attributes->get(\App\Http\Middleware\MeasureRequestPerformance::ATTRIBUTE);
            if ($metrics) {
                $metrics->queries++;
                $metrics->sql_ms += $query->time;
                $metrics->max_query_ms = max($metrics->max_query_ms, $query->time);
                if ($query->time >= (int) config('performance.slow_query_ms', 250)) {
                    $metrics->slow_queries[] = ['statement_hash' => hash('sha256', $query->sql), 'time_ms' => round($query->time, 2)];
                    usort($metrics->slow_queries, function ($a, $b) { return $b['time_ms'] <=> $a['time_ms']; });
                    $metrics->slow_queries = array_slice($metrics->slow_queries, 0, 5);
                }
            }
            if (preg_match('/^\s*(insert|update|delete|replace)\b/i', $query->sql, $operation)) {
                if (preg_match('/risk_ai_(profiles|knowledge_notes|runs|feedback)/i', $query->sql)) {
                    Log::info('Organization AI data write', ['operation' => strtolower($operation[1])]);
                } elseif (config('performance.sql_diagnostics', false)) {
                    // No SQL text, bindings, raw URLs or stack walks on the normal path.
                    try {
                        Log::channel(config('performance.log_channel', 'performance'))->debug('Database write diagnostic', [
                            'operation' => strtolower($operation[1]), 'time_ms' => round($query->time, 2),
                            'statement_hash' => hash('sha256', $query->sql),
                        ]);
                    } catch (\Throwable $error) {
                        // Optional diagnostics do not interrupt business writes.
                    }
                }
            }
        });
        $excludeView = [
            'user.enviaspects.edit-assessment-modal',
            'user.risks._risk_detail',
            'user.risks.mitigation._form',
            'user.risks.mitigation._status',
            'user.risks.mitigation._mitigation_detail',
            'user.risks.mitigation._mitigation_attachment',
            'user.risks._analysis_group_item',
            'user.risks.organization-ai-answer',
            'shared.theme.assets',
            'shared.typography.assets',
            'shared.forms.theme-control',
            'shared.forms.assets',
            'shared.forms.risk-assets',
            'shared.forms.risk-page-header',
            'exporting.forcorrective'
        ];

        if (env('FORCE_HTTPS', false)) { // Default value should be false for local server
            URL::forceScheme('https');
        }

        view()->composer('*', function ($view) use ($excludeView) {
            if (Auth::check() && !in_array($view->getName(), $excludeView) && request()->attributes->has('shared_navigation_data')) {
                $view->with(request()->attributes->get('shared_navigation_data'));
                return;
            }
            if (Auth::check() && !in_array($view->getName(), $excludeView)) {
                // Included icons and sections share the same request context; never repeat
                // the full navigation/privilege query set for each nested Blade view.

                $navigationData = [];

                $user_table_exists = app(\App\Services\RequestPermissions::class)->userFor(Auth::user());
                if($user_table_exists){
                    $auth_user = $user_table_exists;
                }else{
                    $super_admin_exists = SuperAdmin::where('email',Auth::user()->email)->first();
                    if($super_admin_exists){
                        $auth_user = $super_admin_exists;
                    }
                }

                $ids = request()->attributes->get('module_access_selected_ids', []);
                $integerIDs = $ids && count($ids) ? array_map('intval', $ids) : [];
                $userGate = app(\App\Services\RequestPermissions::class)->records($auth_user->id);
                $userGates = $integerIDs ? UserGate::whereIn('users_id', $integerIDs)->get() : collect();

                $enable_all = $this->getEnabled('enable-all', $integerIDs, $userGates);
                $enable_auth = $userGate->where('key', 'enable-all')->first();

                $complaint_all_pages = $this->getEnabled('complaint-all-pages', $integerIDs, $userGates);
                $complaint_auth = $userGate->where('key', 'complaint-all-pages')->first();

                $compliance_all_pages = $this->getEnabled('compliance-all-pages', $integerIDs, $userGates);
                $compliance_auth = $userGate->where('key', 'compliance-all-pages')->first();

                $compliance_analysis_page = $this->getEnabled('compliance-analysis-page', $integerIDs, $userGates);
                $compliance_analysis_auth = $userGate->where('key', 'compliance-analysis-page')->first();

                $risk_all_pages = $this->getEnabled('risk-all-pages', $integerIDs, $userGates);
                $risk_auth = $userGate->where('key', 'risk-all-pages')->first();

                $risk_analysis_page = $this->getEnabled('risk-analysis-page', $integerIDs, $userGates);
                $risk_analysis_auth = $userGate->where('key', 'risk-analysis-page')->first();

                $objective_all_pages = $this->getEnabled('objective-all-pages', $integerIDs, $userGates);
                $objective_auth = $userGate->where('key', 'objective-all-pages')->first();

                $envi_all_pages = $this->getEnabled('envi-all-pages', $integerIDs, $userGates);
                $envi_auth = $userGate->where('key', 'envi-all-pages')->first();

                $envi_analysis_page = $this->getEnabled('envi-analysis-page', $integerIDs, $userGates);
                $envi_analysis_auth = $userGate->where('key', 'envi-analysis-page')->first();

                $opportunity_all_pages = $this->getEnabled('opportunity-all-pages', $integerIDs, $userGates);
                $opportunity_auth = $userGate->where('key', 'opportunity-all-pages')->first();

                $opportunity_analysis_page = $this->getEnabled('opportunity-analysis-page', $integerIDs, $userGates);
                $opportunity_analysis_auth = $userGate->where('key', 'opportunity-analysis-page')->first();

                $hse_all_pages = $this->getEnabled('hse-all-pages', $integerIDs, $userGates);
                $hse_auth = $userGate->where('key', 'hse-all-pages')->first();

                $hse_analysis_page = $this->getEnabled('hse-analysis-page', $integerIDs, $userGates);
                $hse_analysis_auth = $userGate->where('key', 'hse-analysis-page')->first();

                $corrective_all_pages = $this->getEnabled('corrective-all-pages', $integerIDs, $userGates);
                $corrective_auth = $userGate->where('key', 'corrective-all-pages')->first();

                $corrective_analysis_page = $this->getEnabled('corrective-analysis-page', $integerIDs, $userGates);
                $corrective_analysis_auth = $userGate->where('key', 'corrective-analysis-page')->first();

                $hsr_all_pages = $this->getEnabled('hsr-all-pages', $integerIDs, $userGates);
                $hsr_auth = $userGate->where('key', 'hsr-all-pages')->first();

                $document_all_pages = $this->getEnabled('document-all-pages', $integerIDs, $userGates);
                $document_auth = $userGate->where('key', 'document-all-pages')->first();

                $document_analysis_page = $this->getEnabled('document-analysis-page', $integerIDs, $userGates);
                $document_analysis_auth = $userGate->where('key', 'document-analysis-page')->first();

                $audit_all_pages = $this->getEnabled('audit-all-pages', $integerIDs, $userGates);
                $audit_auth = $userGate->where('key', 'audit-all-pages')->first();

                $audit_analysis_page = $this->getEnabled('audit-analysis-page', $integerIDs, $userGates);
                $audit_analysis_auth = $userGate->where('key', 'audit-analysis-page')->first();

                $management_all_pages = $this->getEnabled('management-all-pages', $integerIDs, $userGates);
                $management_auth = $userGate->where('key', 'management-all-pages')->first();

                $management_analysis_page = $this->getEnabled('management-analysis-page', $integerIDs, $userGates);
                $management_analysis_auth = $userGate->where('key', 'management-analysis-page')->first();

                $incident_all_pages = $this->getEnabled('incident-all-pages', $integerIDs, $userGates);
                $incident_auth = $userGate->where('key', 'management-analysis-page')->first();

                $hr_all_pages = $this->getEnabled('hr-all-pages', $integerIDs, $userGates);
                $hr_auth = $userGate->where('key', 'hr-all-pages')->first();

                $vendor_all_pages = $this->getEnabled('vendor-all-pages', $integerIDs, $userGates);
                $vendor_auth = $userGate->where('key', 'vendor-all-pages')->first();

                $vendor_analysis_page =  $this->getEnabled('vendor-analysis-page', $integerIDs, $userGates);
                $vendor_analysis_auth = $userGate->where('key', 'vendor-analysis-page')->first();

                $waste_all_pages = $this->getEnabled('waste-all-pages', $integerIDs, $userGates);
                $waste_auth = $userGate->where('key', 'waste-all-pages')->first();

                $waste_analysis_page = $this->getEnabled('waste-analysis-page', $integerIDs, $userGates);
                $waste_analysis_auth = $userGate->where('key', 'waste-analysis-page')->first();

                $calibration_all_pages = $this->getEnabled('calibration-all-pages', $integerIDs, $userGates);
                $calibration_auth = $userGate->where('key', 'calibration-all-pages')->first();

                $calibration_analysis_page = $this->getEnabled('calibration-analysis-page', $integerIDs, $userGates);
                $calibration_analysis_auth = $userGate->where('key', 'calibration-analysis-page')->first();

                $nearmiss_all_pages = $this->getEnabled('nearmiss-all-pages', $integerIDs, $userGates);
                $nearmiss_auth = $userGate->where('key', 'nearmiss-all-pages')->first();

                $nearmiss_analysis_page = $this->getEnabled('nearmiss-analysis-page', $integerIDs, $userGates);
                $nearmiss_analysis_auth = $userGate->where('key', 'nearmiss-analysis-page')->first();

                $occhealth_all_pages = $this->getEnabled('occhealth-all-pages', $integerIDs, $userGates);
                $occhealth_auth = $userGate->where('key', 'occhealth-all-pages')->first();

                $occhealth_analysis_page = $this->getEnabled('occhealth-analysis-page', $integerIDs, $userGates);
                $occhealth_analysis_auth = $userGate->where('key', 'occhealth-analysis-page')->first();

                $maintenance_all_pages = $this->getEnabled('maintenance-all-pages', $integerIDs, $userGates);
                $maintenance_auth = $userGate->where('key', 'maintenance-all-pages')->first();

                $elearning_all_pages = $this->getEnabled('elearning-all-pages', $integerIDs, $userGates);
                $elearning_auth = $userGate->where('key', 'elearning-all-pages')->first();

                $context_all_pages = $this->getEnabled('context-all-pages', $integerIDs, $userGates);
                $change_log_all_pages = $this->getEnabled('change-log-all-pages', $integerIDs, $userGates);
                $context_auth = $userGate->where('key', 'context-all-pages')->first();

                $customer_all_pages = $this->getEnabled('customer-all-pages', $integerIDs, $userGates);
                $customer_auth = $userGate->where('key', 'customer-all-pages')->first();

                $customer_analysis_page = $this->getEnabled('customer-analysis-page', $integerIDs, $userGates);
                $customer_analysis_auth = $userGate->where('key', 'customer-analysis-page')->first();

                $emergency_all_pages = $this->getEnabled('emergency-all-pages', $integerIDs, $userGates);
                $emergency_auth = $userGate->where('key', 'emergency-all-pages')->first();

                $enable_dashboard = $this->getEnabled('enable-dashboard', $integerIDs, $userGates);
                $enable_dashboard_auth = $userGate->where('key', 'enable-dashboard')->first();

                $enable_all_condition = ($enable_dashboard && $complaint_all_pages && $compliance_all_pages && $compliance_analysis_page && $context_all_pages && $change_log_all_pages && $customer_all_pages && $customer_analysis_page && $emergency_all_pages && $risk_all_pages && $risk_analysis_page && $objective_all_pages && $envi_all_pages && $envi_analysis_page && $opportunity_all_pages && $opportunity_analysis_page && $hse_all_pages && $hse_analysis_page && $corrective_all_pages && $corrective_analysis_page && $hsr_all_pages && $document_all_pages && $document_analysis_page && $audit_all_pages && $audit_analysis_page && $management_all_pages && $management_analysis_page && $incident_all_pages && $hr_all_pages && $vendor_all_pages && $vendor_analysis_page && $waste_all_pages && $waste_analysis_page && $calibration_all_pages && $calibration_analysis_page && $nearmiss_all_pages && $nearmiss_analysis_page && $occhealth_all_pages && $occhealth_analysis_page && $maintenance_all_pages && $elearning_all_pages);

                $navigationData['complaint_all_pages'] = $complaint_all_pages;
                $navigationData['complaint_auth'] = $complaint_auth;
                $navigationData['compliance_all_pages'] = $compliance_all_pages;
                $navigationData['compliance_auth'] = $compliance_auth;
                $navigationData['compliance_analysis_page'] = $compliance_analysis_page;
                $navigationData['compliance_analysis_auth'] = $compliance_analysis_auth;
                $navigationData['risk_all_pages'] = $risk_all_pages;
                $navigationData['risk_auth'] = $risk_auth;
                $navigationData['risk_analysis_page'] = $risk_analysis_page;
                $navigationData['risk_analysis_auth'] = $risk_analysis_auth;
                $navigationData['objective_all_pages'] = $objective_all_pages;
                $navigationData['objective_auth'] = $objective_auth;
                $navigationData['envi_all_pages'] = $envi_all_pages;
                $navigationData['envi_auth'] = $envi_auth;
                $navigationData['envi_analysis_page'] = $envi_analysis_page;
                $navigationData['envi_analysis_auth'] = $envi_analysis_auth;
                $navigationData['opportunity_all_pages'] = $opportunity_all_pages;
                $navigationData['opportunity_auth'] = $opportunity_auth;
                $navigationData['opportunity_analysis_page'] = $opportunity_analysis_page;
                $navigationData['opportunity_analysis_auth'] = $opportunity_analysis_auth;
                $navigationData['hse_all_pages'] = $hse_all_pages;
                $navigationData['hse_auth'] = $hse_auth;
                $navigationData['hse_analysis_page'] = $hse_analysis_page;
                $navigationData['hse_analysis_auth'] = $hse_analysis_auth;
                $navigationData['corrective_all_pages'] = $corrective_all_pages;
                $navigationData['corrective_auth'] = $corrective_auth;
                $navigationData['corrective_analysis_page'] = $corrective_analysis_page;
                $navigationData['corrective_analysis_auth'] = $corrective_analysis_auth;
                $navigationData['hsr_all_pages'] = $hsr_all_pages;
                $navigationData['hsr_auth'] = $hsr_auth;
                $navigationData['document_all_pages'] = $document_all_pages;
                $navigationData['document_auth'] = $document_auth;
                $navigationData['document_analysis_page'] = $document_analysis_page;
                $navigationData['document_analysis_auth'] = $document_analysis_auth;
                $navigationData['audit_all_pages'] = $audit_all_pages;
                $navigationData['audit_auth'] = $audit_auth;
                $navigationData['audit_analysis_page'] = $audit_analysis_page;
                $navigationData['audit_analysis_auth'] = $audit_analysis_auth;
                $navigationData['management_all_pages'] = $management_all_pages;
                $navigationData['management_auth'] = $management_auth;
                $navigationData['management_analysis_page'] = $management_analysis_page;
                $navigationData['management_analysis_auth'] = $management_analysis_auth;
                $navigationData['incident_all_pages'] = $incident_all_pages;
                $navigationData['incident_auth'] = $incident_auth;
                $navigationData['hr_all_pages'] = $hr_all_pages;
                $navigationData['hr_auth'] = $hr_auth;
                $navigationData['vendor_all_pages'] = $vendor_all_pages;
                $navigationData['vendor_auth'] = $vendor_auth;
                $navigationData['vendor_analysis_page'] = $vendor_analysis_page;
                $navigationData['vendor_analysis_auth'] = $vendor_analysis_auth;
                $navigationData['waste_all_pages'] = $waste_all_pages;
                $navigationData['waste_auth'] = $waste_auth;
                $navigationData['waste_analysis_page'] = $waste_analysis_page;
                $navigationData['waste_analysis_auth'] = $waste_analysis_auth;
                $navigationData['calibration_all_pages'] = $calibration_all_pages;
                $navigationData['calibration_auth'] = $calibration_auth;
                $navigationData['calibration_analysis_page'] = $calibration_analysis_page;
                $navigationData['calibration_analysis_auth'] = $calibration_analysis_auth;
                $navigationData['nearmiss_all_pages'] = $nearmiss_all_pages;
                $navigationData['nearmiss_auth'] = $nearmiss_auth;
                $navigationData['nearmiss_analysis_page'] = $nearmiss_analysis_page;
                $navigationData['nearmiss_analysis_auth'] = $nearmiss_analysis_auth;
                $navigationData['occhealth_all_pages'] = $occhealth_all_pages;
                $navigationData['occhealth_auth'] = $occhealth_auth;
                $navigationData['occhealth_analysis_page'] = $occhealth_analysis_page;
                $navigationData['occhealth_analysis_auth'] = $occhealth_analysis_auth;
                $navigationData['maintenance_all_pages'] = $maintenance_all_pages;
                $navigationData['maintenance_auth'] = $maintenance_auth;
                $navigationData['elearning_all_pages'] = $elearning_all_pages;
                $navigationData['elearning_auth'] = $elearning_auth;
                $navigationData['context_all_pages'] = $context_all_pages;
                $navigationData['change_log_all_pages'] = $change_log_all_pages;
                $navigationData['context_auth'] = $context_auth;
                $navigationData['customer_all_pages'] = $customer_all_pages;
                $navigationData['customer_auth'] = $customer_auth;
                $navigationData['customer_analysis_page'] = $customer_analysis_page;
                $navigationData['customer_analysis_auth'] = $customer_analysis_auth;
                $navigationData['emergency_all_pages'] = $emergency_all_pages;
                $navigationData['emergency_auth'] = $emergency_auth;
                $navigationData['enable_all'] = $enable_all;
                $navigationData['enable_all_condition'] = $enable_all_condition;
                $navigationData['enable_auth'] = $enable_auth;
                $navigationData['enable_dashboard'] = $enable_dashboard;
                $navigationData['enable_dashboard_auth'] = $enable_dashboard_auth;


                request()->attributes->set('shared_navigation_data', $navigationData);
                $view->with($navigationData);
            }

        });

    }
}
