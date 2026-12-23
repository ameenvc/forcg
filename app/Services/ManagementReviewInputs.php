<?php

namespace App\Services;

use App\Calibration_instrument;
use App\Complaint;
use App\Corrective;
use App\IncidentReport;
use App\Http\Controllers\AuditCatalogController;
use App\Risk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ManagementReviewInputs
{
    public const ESG_PILLARS = [
        'environmental' => 'Environmental',
        'social' => 'Social',
        'governance' => 'Governance',
    ];

    private const ESG_INPUTS = [
        'expired-licences' => 'environmental',
        'active-incident-investigations' => 'social',
        'high-risks' => 'governance',
        'overdue-audit' => 'governance',
        'overdue-corrective' => 'governance',
        'compliance-gaps' => 'governance',
        'overdue-vendor-evaluations' => 'governance',
        'overdue-customer-complaints' => 'governance',
        'esg-evidence-pending' => 'governance',
    ];

    public const AUTOMATIC_DECISIONS = [
        'expired-licences', 'expired-calibration', 'overdue-audit', 'overdue-corrective',
        'compliance-gaps', 'esg-evidence-pending', 'objective-targets', 'high-risks',
        'overdue-customer-complaints', 'overdue-vendor-evaluations', 'aged-hse-actions',
        'aged-near-miss-actions', 'aged-incident-investigations', 'overdue-high-opportunities',
        'aged-document-approvals', 'overdue-high-context-reviews', 'aged-maintenance', 'aged-energy-reviews',
    ];

    public static function agedSafetyActions($query, string $dateColumn, $today)
    {
        return self::agedDeadline($query->where('status', 'open'), $dateColumn, $today);
    }

    public static function agedDeadline($query, string $dateColumn, $today)
    {
        return $query->where($dateColumn, '>=', '1901-01-01')
            ->where($dateColumn, '<=', $today->copy()->subDays(30)->toDateString());
    }

    public function collect($modules, $actor, bool $includeCounts = true): array
    {
        $today = today('Asia/Riyadh');
        $permissions = app(RequestPermissions::class);
        $user = $permissions->userFor($actor);
        $grants = $user ? $permissions->records($user->id)->pluck('key')->all() : [];
        $all = Auth::guard('admin')->check() || in_array('enable-all', $grants, true);
        $allowed = function (string $module, string $grant) use ($modules, $all, $grants) {
            return (int) ($modules->$module ?? 0) === 1 && ($all || in_array($grant, $grants, true));
        };
        $inputs = [];

        if ($allowed('objectives', 'objective-all-pages')) {
            $snapshot = $includeCounts ? app(ObjectiveInsightsService::class)->snapshot([
                'period' => 'current', 'include_monthly_comparison' => true,
            ]) : [];
            $totals = $snapshot['totals'] ?? [];
            $inputs[] = [
                'source' => 'objective-targets',
                'totals' => $totals,
                'monthly_comparison' => $snapshot['monthly_comparison'] ?? [],
                'name' => 'Objectives',
                'ids' => isset($snapshot['rows']) ? $snapshot['rows']->where('outcome', 'below')->pluck('id') : [],
                'label' => 'Targets missed among current objectives',
                'prompt' => 'Agree recovery actions with the objective owners.',
                'url' => route('objectives.portfolio', ['period' => 'current', 'metric' => 'below']),
            ];
            $inputs[] = [
                'source' => 'objective-results',
                'name' => 'Objectives',
                'ids' => isset($snapshot['rows']) ? $snapshot['rows']->where('outcome', 'unreported')->pluck('id') : [],
                'label' => 'Current approved objectives without a numeric result',
                'prompt' => 'Confirm who will provide the missing results and when.',
                'url' => route('objectives.portfolio', ['period' => 'current', 'metric' => 'unreported']),
            ];
        }

        if ($allowed('riskmanagement', 'risk-analysis-page')) {
            $inputs[] = [
                'source' => 'high-risks',
                'name' => 'Risk',
                'ids' => $includeCounts ? Risk::where('rank', 'High')->whereIn('action_status', RiskAnalysisService::OPEN_STAGES)->pluck('Rid') : [],
                'label' => 'Open high-rated risks',
                'prompt' => 'Review mitigation progress and decisions on residual exposure.',
                'url' => route('risk.index', ['rank' => 'High', 'backlog' => 'open']),
            ];
        }

        if ($allowed('auditmanagement', 'audit-analysis-page')) {
            $records = collect();
            if ($includeCounts) {
                $audit = app(AuditCatalogController::class);
                [$findings] = $audit->findingBase(Request::create('/', 'GET'));
                $records = $audit->findingView($findings, 'overdue')->get(['id', 'department', 'duedate', 'processstage']);
            }
            $inputs[] = [
                'source' => 'overdue-audit',
                'department_counts' => $records->countBy('department'),
                'review_states' => $records->map(fn ($row) => [$row->id, $row->duedate, $row->processstage]),
                'name' => 'Audit',
                'ids' => $records->pluck('id'),
                'label' => 'Overdue audit findings',
                'prompt' => 'Confirm the owners and revised closure dates.',
                'url' => route('action.viewlist', ['view' => 'overdue']),
            ];
        }

        if ($allowed('correctiveaction', 'corrective-all-pages')) {
            $records = $includeCounts ? Corrective::whereRaw("LOWER(TRIM(COALESCE(status, ''))) NOT IN ('closed', 'closed after due')")
                ->where('correction_target_date', '>=', '1000-01-01')
                ->where('correction_target_date', '<', $today->toDateString())
                ->get(['id', 'correction_department', 'correction_target_date', 'status']) : collect();
            $inputs[] = [
                'source' => 'overdue-corrective',
                'name' => 'Corrective actions',
                'department_counts' => $records->countBy('correction_department'),
                'review_states' => $records->map(fn ($row) => [$row->id, $row->correction_target_date, $row->status]),
                'ids' => $records->pluck('id'),
                'label' => 'Overdue corrective actions',
                'prompt' => 'Identify delayed actions that need management support.',
                'url' => route('corrective.viewlist', ['analysis_scope' => 'overdue']),
            ];
        }

        if ($allowed('compliance', 'compliance-all-pages')) {
            $workspace = app(ComplianceWorkspace::class);
            $gaps = $includeCounts ? $workspace->legalRecords($actor)->whereIn('comp_status', ['Not Complied', 'Partially Complied'])->pluck('Cid') : [];
            $inputs[] = [
                'source' => 'compliance-gaps',
                'name' => 'Compliance',
                'ids' => $gaps,
                'scope_key' => (Auth::guard('admin')->check() ? 'admin:' : 'web:').$actor->getAuthIdentifier(),
                'label' => 'Requirements with partial or no compliance',
                'prompt' => 'Confirm the response and any resources or approvals needed.',
                'url' => route('compliance.register', ['type' => 'compliance-gaps']),
            ];
            $inputs[] = [
                'source' => 'expired-licences',
                'name' => 'Compliance',
                'ids' => $includeCounts ? $workspace->filterLicenceRenewals($workspace->licenses(), 'expired')->pluck('id') : [],
                'label' => 'Expired licences and permits',
                'prompt' => 'Confirm renewal responsibility and operational implications.',
                'url' => route('user.compliance.viewlicensepermit', ['renewal' => 'expired']),
            ];
        }

        if ($allowed('vendormanagement', 'vendor-all-pages')) {
            $inputs[] = [
                'source' => 'overdue-vendor-evaluations',
                'name' => 'Vendor management',
                'ids' => $includeCounts ? app(VendorRegister::class)->query(['evaluation' => 'overdue'])->pluck('id') : [],
                'label' => 'Overdue vendor evaluations',
                'prompt' => 'Check which suppliers need evaluation and agree on priorities and owners.',
                'url' => route('vendor.index', ['evaluation' => 'overdue']),
            ];
        }

        if ($allowed('complaintmanagement', 'complaint-all-pages')) {
            $inputs[] = [
                'source' => 'overdue-customer-complaints',
                'name' => 'Customer complaints',
                'ids' => $includeCounts ? Complaint::where('status', '!=', 'Closed')
                    ->where('tardate', '>=', '0001-01-01')->where('tardate', '<', $today->toDateString())->pluck('id') : [],
                'label' => 'Overdue customer complaints',
                'prompt' => 'Agree closure priorities and confirm what customers need to be told.',
                'url' => route('user.compliancemgmt', ['analysis_scope' => 'overdue']),
            ];
        }

        if ($allowed('incidentreport', 'incident-all-pages')) {
            $inputs[] = [
                'source' => 'active-incident-investigations',
                'name' => 'Incidents',
                'ids' => $includeCounts ? IncidentReport::investigationsInProgress()->pluck('id') : [],
                'label' => 'Incident investigations in progress',
                'prompt' => 'Review open investigations, interim controls and expected completion dates.',
                'url' => route('incidentregister', ['scope' => 'investigations-in-progress']),
            ];
        }

        if ($allowed('incidentreport', 'incident-all-pages')) {
            $records = $includeCounts ? IncidentReport::managementDecision()->get(['id', 'created_at', 'reviewed']) : collect();
            $inputs[] = [
                'source' => 'aged-incident-investigations',
                'name' => 'Incidents',
                'ids' => $records->pluck('id'),
                'review_states' => $records->map(fn ($row) => [$row->id, $row->created_at, $row->reviewed]),
                'label' => 'Open incident investigations on records at least 30 days old',
                'prompt' => 'Confirm interim controls, investigation capacity and a completion date.',
                'url' => route('incidentregister', ['scope' => 'management-decision']),
            ];
        }

        foreach ([
            ['hse', 'hse-all-pages', \App\HseIssue::class, 'duedate', 'aged-hse-actions', 'HSE observations', 'hseobservation.index'],
            ['nearmiss', 'nearmiss-all-pages', \App\Nearmiss::class, 'targetdate', 'aged-near-miss-actions', 'Near misses', 'nearmiss.index'],
        ] as [$module, $grant, $model, $dateColumn, $source, $name, $register]) {
            if (!$allowed($module, $grant)) {
                continue;
            }
            $records = collect();
            if ($includeCounts) {
                $query = self::agedSafetyActions($model::query(), $dateColumn, $today);
                if ($module === 'hse') {
                    $query->where('category', '<>', 'Near Miss');
                }
                $records = $query->get(['id', $dateColumn, 'processstage']);
            }
            $inputs[] = [
                'source' => $source,
                'name' => $name,
                'ids' => $records->pluck('id'),
                'review_states' => $records->map(fn ($row) => [$row->id, $row->{$dateColumn}, $row->processstage]),
                'label' => $name.' with actions overdue by 30 days or more',
                'prompt' => 'Decide whether interim controls, additional resources or an escalation are needed.',
                'url' => route($register, ['management_decision' => 1]),
            ];
        }

        if ($allowed('opportunity', 'opportunity-all-pages')) {
            $records = $includeCounts ? \App\Opportunity::workload('management_decision', today(config('app.timezone')))->get(['id', 'tardate', 'status']) : collect();
            $inputs[] = [
                'source' => 'overdue-high-opportunities',
                'name' => 'Opportunities',
                'ids' => $records->pluck('id'),
                'review_states' => $records->map(fn ($row) => [$row->id, $row->tardate, $row->status]),
                'label' => 'Overdue high-impact opportunities',
                'prompt' => 'Decide whether to prioritize, resource or defer these opportunities.',
                'url' => route('opportunity.oppindex', ['workload' => 'management_decision']),
            ];
        }

        if ($allowed('documentmanagement', 'document-all-pages')) {
            $records = $includeCounts ? \App\GovernanceHubDraft::managementDecision()
                ->join('doctypes', 'doctypes.id', '=', 'governance_hub_drafts.doctype_id')
                ->where(fn ($rows) => $rows->whereIn('procedure_type', ['new_request', 'change_request'])->orWhereNull('procedure_type'))
                ->get(['governance_hub_drafts.id', 'governance_hub_drafts.updated_at']) : collect();
            $inputs[] = [
                'source' => 'aged-document-approvals',
                'name' => 'Documents',
                'ids' => $records->pluck('id'),
                'review_states' => $records->map(fn ($row) => [$row->id, $row->updated_at]),
                'label' => 'Reviewed document drafts awaiting approval with no update for 30 days',
                'prompt' => 'Resolve the approval bottleneck and confirm publication priorities.',
                'url' => route('doc.document_draft', ['management_decision' => 1]),
            ];
        }

        if ($allowed('contextmanagement', 'context-all-pages')
            && \Illuminate\Support\Facades\Schema::hasColumns('context_issues', ['significance', 'next_review_on'])) {
            $filters = ['significance' => 'High', 'review' => 'overdue', 'management_decision' => 1];
            $records = $includeCounts ? app(ContextRegister::class)
                ->query('issues', Request::create('/', 'GET', $filters))->get() : collect();
            $inputs[] = [
                'source' => 'overdue-high-context-reviews',
                'name' => 'Enterprise Profile & Scope',
                'ids' => $records->pluck('id'),
                'review_states' => $records->map(fn ($row) => [$row->id, $row->next_review_on, $row->status]),
                'label' => 'High-significance context issues with overdue reviews',
                'prompt' => 'Confirm whether the issue changes priorities, resources or the management system scope.',
                'url' => route('user.context.overview', $filters),
            ];
        }

        if ($allowed('maintainance', 'maintenance-all-pages')) {
            $records = $includeCounts ? self::agedDeadline(DB::table('maintenance')->where('pmstatus', 'Time for PM'),
                'schedule', $today)->get(['id', 'schedule']) : collect();
            $inputs[] = [
                'source' => 'aged-maintenance',
                'name' => 'Maintenance',
                'ids' => $records->pluck('id'),
                'review_states' => $records->map(fn ($row) => [$row->id, $row->schedule]),
                'label' => 'Preventive maintenance overdue by 30 days or more',
                'prompt' => 'Decide whether equipment needs operating restrictions, downtime or additional maintenance capacity.',
                'url' => route('maintenance.total', ['management_decision' => 1]),
            ];
        }

        if ($allowed('energyperformance', 'energy-all-pages')
            && \Illuminate\Support\Facades\Schema::hasColumns('energy_enpis', ['next_review_date', 'status'])) {
            $energy = app(EnergyAccess::class);
            if ($energy->has('energy-all-pages')) {
                $records = $includeCounts ? self::agedDeadline($energy->scope(DB::table('energy_enpis'))->where('status', 'Active'),
                    'next_review_date', $today)->get(['id', 'next_review_date']) : collect();
                $inputs[] = [
                    'source' => 'aged-energy-reviews',
                    'name' => 'Energy Management',
                    'ids' => $records->pluck('id'),
                    'scope_key' => $energy->has('energy-organization') ? 'organization' : 'web:'.$energy->id(),
                    'review_states' => $records->map(fn ($row) => [$row->id, $row->next_review_date]),
                    'label' => 'Active energy indicator reviews overdue by 30 days or more',
                    'prompt' => 'Confirm resources and ownership for reviewing energy performance and measurement suitability.',
                    'url' => route('energy.index', ['management_decision' => 1]),
                ];
            }
        }

        if ($allowed('calibration', 'calibration-all-pages')) {
            $status = app(CalibrationStatus::class);
            $expired = [];
            $dueSoon = [];
            if ($includeCounts) {
                foreach (Calibration_instrument::select('id', 'Status', 'Duedate', 'dateofcal', 'Frequency')->cursor() as $instrument) {
                    $classification = $status->classification($instrument, $today);
                    if ($classification === Calibration_instrument::EXPIRED_STATUS) $expired[] = $instrument->id;
                    if ($classification === Calibration_instrument::NEAR_TO_EXPIRED_STATUS) $dueSoon[] = $instrument->id;
                }
            }
            $inputs[] = [
                'source' => 'expired-calibration',
                'name' => 'Calibration',
                'ids' => $expired,
                'label' => 'Instruments with expired calibration',
                'prompt' => 'Confirm whether expired instruments are out of service and assess affected measurements.',
                'url' => route('calibration.viewlist', ['status' => 'expired']),
            ];
            $inputs[] = [
                'source' => 'calibration-due-soon',
                'name' => 'Calibration',
                'ids' => $dueSoon,
                'label' => 'Instruments due for calibration within 30 days',
                'prompt' => 'Confirm bookings and arrange replacement instruments where needed.',
                'url' => route('calibration.viewlist', ['status' => 'neartoexpiry']),
            ];
        }

        $evidence = app(EsgEvidenceService::class);
        if ($evidence->canReview() && $evidence->ready()) {
            $emissionsCoverage = $includeCounts ? DB::table('esg_evidence')
                ->where('kind', 'emission')->where('status', 'accepted')
                ->where('period_end', '>=', $today->copy()->startOfYear()->toDateString())
                ->where('period_end', '<=', $today->toDateString())
                ->distinct()->get(['site', 'period_start', 'period_end']) : collect();
            $inputs[] = [
                'source' => 'esg-evidence-pending',
                'name' => 'ESG evidence',
                'ids' => $includeCounts ? DB::table('esg_evidence')->where('status', 'pending')->pluck('id') : [],
                'label' => 'ESG evidence awaiting review',
                'prompt' => 'Confirm who will review the submitted evidence and by when.',
                'url' => route('esg.evidence.index', ['status' => 'pending']).'#esg-evidence-register',
                'coverage_note' => $emissionsCoverage->isEmpty()
                    ? 'Emissions data unavailable for '.$today->year.' in the accepted evidence register.'
                    : 'Accepted emissions evidence for '.$today->year.' covers '.$emissionsCoverage->pluck('site')->unique()->count().' site(s) and '.$emissionsCoverage->count().' site-period combination(s).',
                'coverage_url' => route('esg.evidence.index', ['status' => 'accepted', 'kind' => 'emission']).'#esg-evidence-register',
            ];
        }

        foreach ($inputs as &$input) {
            $input['esg_pillar'] = self::ESG_INPUTS[$input['source']] ?? null;
            $ids = collect($input['ids'])->map(fn ($id) => (string) $id)->sort(SORT_STRING);
            $input['count'] = $ids->count();
            $state = isset($input['review_states'])
                ? $input['review_states']->map(fn ($row) => json_encode($row))->sort(SORT_STRING)->implode('|')
                : $ids->implode(',');
            $input['fingerprint'] = $includeCounts ? hash('sha256', $state) : null;
            unset($input['review_states']);
            $input['scope_key'] = $input['scope_key'] ?? 'organization';
            unset($input['ids']);
        }
        unset($input);

        return collect($inputs)->sortByDesc(function ($input) {
            return $input['count'] > 0;
        })->values()->all();
    }
}
