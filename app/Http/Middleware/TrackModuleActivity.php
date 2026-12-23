<?php

namespace App\Http\Middleware;

use Closure;
use App\ModuleActivity;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use DB;
class TrackModuleActivity
{
    /** Controllers whose pages belong to a module, keyed by controller class basename. */
    const CONTROLLER_MODULES = [
        'RiskController' => 'riskmanagement',
        'RiskKriController' => 'riskmanagement',
        'RiskControlController' => 'riskmanagement',
        'RacmController' => 'riskmanagement',
        'MitigationController' => 'riskmanagement',
        'RiskCommentController' => 'riskmanagement',
        'CalibrationController' => 'calibration',
        'EnviaspectsController' => 'enviaspects',
        'EnergyController' => 'energyperformance',
        'ObjectivesController' => 'objectives',
        'OpportunityController' => 'opportunity',
        'CorrectiveController' => 'correctiveaction',
        'ComplianceController' => 'compliance',
        'OhsRiskController' => 'ohsrisk',
        'OhsRiskownerController' => 'ohsrisk',
        'DocumentController' => 'documentmanagement',
        'GovernanceHubCommentController' => 'documentmanagement',
        'GovernanceHubDraftCommentController' => 'documentmanagement',
        'AuditCatalogController' => 'auditmanagement',
        'AuditModuleController' => 'auditmanagement',
        'AuditWorkflowController' => 'auditmanagement',
        'InternalauditController' => 'auditmanagement',
        'ActionController' => 'auditmanagement',
        'ManagementReviewController' => 'managementreview',
        'EmergencyResponseController' => 'emergencyresponse',
        'IncidentReportController' => 'incidentreport',
        'ChangeLogController' => 'change_log',
        'ContextController' => 'contextmanagement',
        'WasteController' => 'wastemanagement',
        'VendorController' => 'vendormanagement',
        'HrController' => 'hr',
        'ComplaintController' => 'complaintmanagement',
        'MaintenanceController' => 'maintainance',
        'HseObservationController' => 'hse',
        'OccupationalHealth' => 'occhealth',
        'NearmissController' => 'nearmiss',
        'CustomerSatisfactionController' => 'customer_satisfaction',
        'ElearningController' => 'elearning',
        'CommentController' => 'elearning',
    ];

    /** Further page views of the same module by the same user within this window count as one visit. */
    const VISIT_WINDOW_MINUTES = 30;

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $user_id = null;
        $moduleName = null;
        if (Auth::check()) {
            $user_id = User::where('email',Auth::user()->email)->value('id');
            $controller = class_basename($request->route()->getController());
            $moduleName = ($controller === 'ContextController' && $request->route('kind') === 'changes') ? 'change_log' : (self::CONTROLLER_MODULES[$controller] ?? null);

            if($moduleName){
                ModuleActivity::updateOrCreate(
                    ['user_id' => $user_id, 'module_name' => $moduleName],
                    ['last_accessed_at' => now()]
                );
            }
        }
        $response = $next($request);
        if ($moduleName && $this->isPageView($request, $response)) {
            $this->recordVisit($moduleName, $user_id);
        }
        return $response;
    }

    public static function trackedModules()
    {
        return array_values(array_unique(self::CONTROLLER_MODULES));
    }

    /** Only full HTML page loads count; AJAX, JSON, downloads, redirects and prefetches do not. */
    private function isPageView($request, $response)
    {
        if (!$request->isMethod('GET') || $request->ajax() || $request->pjax() || $request->wantsJson()) { return false; }
        $purpose = strtolower((string) ($request->headers->get('Sec-Purpose') ?: $request->headers->get('Purpose')));
        if (strpos($purpose, 'prefetch') !== false) { return false; }
        if (!is_object($response) || !method_exists($response, 'getStatusCode') || $response->getStatusCode() !== 200) { return false; }
        $type = strtolower((string) $response->headers->get('Content-Type', 'text/html'));
        return strpos($type, 'text/html') !== false;
    }

    /** Usage tracking must never break the module page, including before the table exists. */
    private function recordVisit($moduleName, $user_id)
    {
        try {
            $db = (new ModuleActivity)->getConnection();
            $now = now();
            $recent = $db->table('module_visits')->where('module_name', $moduleName)
                ->where('user_id', $user_id)
                ->where('visited_at', '>=', $now->copy()->subMinutes(self::VISIT_WINDOW_MINUTES)->format('Y-m-d H:i:s'))
                ->exists();
            if (!$recent) {
                $db->table('module_visits')->insert([
                    'module_name' => $moduleName, 'user_id' => $user_id,
                    'visited_on' => $now->toDateString(), 'visited_at' => $now->format('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
            // Tracking is best effort: a missing table or a read-only database leaves the page unaffected.
        }
    }
}
