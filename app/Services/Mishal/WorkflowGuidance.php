<?php

namespace App\Services\Mishal;

use App\Corrective;
use App\Opportunity;
use App\Risk;
use App\Helpers\CorrectiveStageLabel;
use App\Services\CorrectiveWorkQueue;
use App\Services\RequestPermissions;
use App\Services\RiskAnalysisService;
use App\Services\MyBoard\MyBoardService;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class WorkflowGuidance
{
    private const QUESTIONS = [
        'title' => 'What is a short title for the NCR?',
        'observation' => 'What happened? Include where it occurred and the evidence you observed.',
        'category' => 'Which NCR category applies?',
        'type' => 'Which NCR type applies?',
        'department' => 'Which department is responsible for the correction?',
        'correction_target_date' => 'What is the correction due date? Enter it as YYYY-MM-DD.',
        'responsibility' => 'What is the email address of the correction owner?',
    ];

    public function indexedCount(array $entry, string $metric, array $context): array
    {
        $name = $entry['label'];
        $link = [['label'=>'Open '.$name, 'url'=>$entry['url']]];
        $unknown = $this->reply('A verified '.$metric.' count is unavailable for '.$name.'. Open its register to check the records.')
            + ['help_links'=>$link];
        $kind = $entry['kind'];
        if (in_array($kind, ['master', 'hub'], true)) {
            if ($metric !== 'total' || !app(\App\Services\DocumentWorkspace::class)->canAccess(Auth::user())) {
                return $unknown;
            }
            try {
                $count = $kind === 'master'
                    ? app(\App\Services\DocumentMasterRegister::class)->query(array_intersect_key($entry, ['document_type_id'=>true]))->reorder()->count()
                    : \App\GovernanceHub::listed($entry['document_type_id'] ?? null)->count();
            } catch (\Illuminate\Database\QueryException $error) {
                return $unknown;
            }
            return $this->reply($name.' has '.number_format($count).' listed records.') + ['help_links'=>$link];
        }

        if ($kind === 'menu' || in_array($entry['module'], ['hr', 'occhealth'], true)) return $unknown;
        $module = collect($context['modules'])->firstWhere('key', $entry['module']);
        if (!$module || ($module['state'] ?? '') === 'unavailable') return $unknown;
        $organization = $context['scope'] === 'organization' && Auth::guard('admin')->check();
        $coverage = $module;
        if ($kind === 'feed') {
            $coverage = $organization
                ? collect($module['feeds'] ?? [])->firstWhere('key', $entry['feed'])
                : ($module['personal_feeds'][$entry['feed']] ?? null);
            if (!$coverage || ($organization && empty($coverage['connected']))) return $unknown;
        }
        $key = $metric === 'total' ? ($organization ? 'records' : 'open') : $metric;
        if (!isset($coverage['counts'][$key])
            || (in_array($metric, ['overdue', 'due_today'], true) && empty($coverage['deadline_available']))) {
            return $unknown;
        }
        $noun = $organization
            ? ['total'=>'records', 'open'=>'open records', 'overdue'=>'overdue records', 'due_today'=>'records due today'][$metric]
            : ['total'=>'open assignments', 'open'=>'open assignments', 'overdue'=>'overdue assignments', 'due_today'=>'assignments due today'][$metric];
        return $this->reply($name.' has '.number_format($coverage['counts'][$key]).' '.$noun
            .($organization ? ' in connected organization feeds.' : ' in your connected work feeds.')) + ['help_links'=>$link];
    }

    public function moduleOverview(string $key, array $context, array $link): ?array
    {
        $module = collect($context['modules'] ?? [])->firstWhere('key', $key);
        if (!$module) {
            return null;
        }
        $result = $this->reply('', [], []) + ['help_links' => [$link]];
        $name = $module['name'];
        if (in_array($key, ['hr', 'occhealth'], true)) {
            $result['answer'] = 'Open '.$name.' to view records available with your access.';
            return $result;
        }
        $counts = $module['counts'] ?? [];
        if (($module['state'] ?? 'unavailable') === 'unavailable' || !$counts) {
            $result['answer'] = 'A live summary is unavailable for '.$name.' in this scope. Open the module to view its register.';
            return $result;
        }

        $organization = $context['scope'] === 'organization';
        $result['answer'] = $name.' has '.number_format($counts['open']).' open '
            .($organization ? 'items in the connected organization feeds.' : 'assignments in your connected work feeds.');
        if (!empty($module['deadline_available'])) {
            $result['answer'] .= ' '.number_format($counts['overdue']).' overdue and '.number_format($counts['due_today']).' due today.';
        } else {
            $result['checks'][] = 'Deadline data is unavailable for this summary.';
        }
        if ($module['state'] === 'partial') {
            $result['checks'][] = 'Some feeds are unavailable. The counts cover connected feeds.';
        }
        if (!$organization) {
            $result['sources'] = array_slice(array_values(array_filter($context['sources'] ?? [], function ($source) use ($key) {
                return ($source['module_key'] ?? null) === $key && !empty($source['url']);
            })), 0, 5);
        }
        return $result;
    }

    public function vendorApprovalOverview(array $link): array
    {
        $admin = Auth::guard('admin')->check();
        $canReview = $admin || \Illuminate\Support\Facades\Gate::allows('review-vendor');
        $canApprove = $admin || \Illuminate\Support\Facades\Gate::allows('approve-vendor');
        if (!$canReview && !$canApprove) {
            return $this->reply('Vendor approvals are unavailable with your current access.');
        }

        try {
            $actor = app(\App\Services\VendorWorkflow::class)->actorReference();
            $count = app(\App\Services\VendorRegister::class)->approvalsQuery([], $canReview, $canApprove, $actor)->count();
            $answer = 'Your Vendor Approvals queue has '.number_format($count).' open items.';
        } catch (\Illuminate\Database\QueryException $error) {
            $answer = 'A live count is unavailable for Vendor Approvals. Open the queue to check the records.';
        }

        return $this->reply($answer, [], ['Approval deadlines are not tracked in this queue.'])
            + ['help_links' => [$link]];
    }

    private const DATE_LOOKUPS = [
        'opportunity' => ['opportunit(?:y|ies)', 'opportunity', 'id', 'dep_id', 'oppname', 'status',
            'tardate', 'createdat', 'opportunity.detail', 'Opportunities', 'opportunity-all-pages'],
        'auditmanagement' => ['audits?(?: schedules?)?', 'audit', 'id', 'aud_id', null, 'status',
            'enddate', 'date', 'audit.record', 'Audit schedules', null],
        'riskmanagement' => ['risks?(?: reviews?)?', 'risks', 'Rid', 'grp_id', 'riskname', 'action_status',
            'next_review_date', 'created_at', 'risk.detail', 'Risks', 'risk-all-pages'],
        'correctiveaction' => ['corrective actions?|ncrs?|nonconformit(?:y|ies)', 'corrective', 'id', 'issueid', 'title', 'processstage',
            'correction_target_date', 'created_at', 'corrective.detail', 'Corrective actions', 'corrective-all-pages'],
        'mitigations' => ['(?:risk )?mitigations?(?: actions?)?', 'mitigations', 'id', 'action_id', 'action_name', 'status',
            'due_date', 'created_at', 'mitigations.detail', 'Risk mitigations', 'risk-all-pages'],
        'audit_findings' => ['audit findings?', 'issues', 'id', 'issueid', 'title', 'processstage',
            'duedate', 'created_at', 'user.actionsystem.detailopen', 'Audit findings', null],
        'complaintmanagement' => ['(?:customer )?complaints?', 'complaint', 'id', 'trackno', 'title', 'status',
            'tardate', 'created_at', 'complaint.detail', 'Complaints', 'complaint-all-pages'],
        'calibration' => ['calibration|calibration instruments?', 'calibration_instruments', 'id', 'Instrument_no', 'Instrument_desc', 'Status',
            'Duedate', 'created_at', 'calibration.index', 'Calibration instruments', 'calibration-all-pages'],
    ];

    public static function moduleForLookup(string $module): string
    {
        return ['mitigations' => 'riskmanagement', 'audit_findings' => 'auditmanagement'][$module] ?? $module;
    }

    public static function dateCandidate(string $message): ?array
    {
        // Explicit tasks, guidance questions and narrower record types have their own handlers.
        $message = strtolower(trim(str_replace('_', ' ', $message)));
        if (preg_match('/^(?:(?:any|show(?: me)?|what are the)\s+)?(?:calibration(?: instruments?)?\s+dues?|due calibration(?:s| instruments?)?)[?!. ]*$/', $message)) {
            $message = 'calibration due soon';
        }
        if (preg_match('/^(?:please\s+)?(?:(?:can|could|would) you\s+)?(?:how|why|(?:help me )?(?:add|book|create|schedule|plan|assign|approve|close|complete|update|move|reschedule|cancel|delete|submit|log|raise|draft))\b/', $message)
            || preg_match('/\b(?:audit actions?|high[- ]rated|critical|closed|completed|rejected|accepted|not overdue)\b/', $message)) {
            return null;
        }
        $modules = array_keys(array_filter(self::DATE_LOOKUPS, function ($lookup) use ($message) {
            return preg_match('/\b(?:'.$lookup[0].')\b/', $message);
        }));
        foreach (['mitigations' => 'riskmanagement', 'audit_findings' => 'auditmanagement'] as $specific => $parent) {
            if (in_array($specific, $modules, true)) {
                $modules = array_values(array_diff($modules, [$parent]));
            }
        }
        if (count($modules) !== 1) {
            return null;
        }

        preg_match('/\b(today|yesterday|(?:this|next|last) (?:week|month|year)|overdue|past due|due soon|20[0-9]{2}|19[0-9]{2})\b/', $message, $date);
        $timeframe = $date[1] ?? null;
        if ($timeframe === null && $modules[0] === 'mitigations' && preg_match('/\b(?:due|pending)\b/', $message)) {
            $timeframe = preg_match('/\bdue\b/', $message) ? 'due_now' : 'all';
        }
        if ($timeframe === null && $modules[0] === 'complaintmanagement' && preg_match('/\bawaiting (?:a )?response\b/', $message)) {
            $timeframe = 'awaiting_response';
        }
        if ($timeframe === null) {
            return null;
        }
        $timeframe = $timeframe === 'past due' ? 'overdue' : str_replace(' ', '_', $timeframe);
        if (!preg_match('/^(?:today|yesterday|this_week|next_week|this_month|last_month|this_year|last_year|overdue|due_soon|due_now|all|awaiting_response|[0-9]{4})$/', $timeframe)) {
            return null;
        }
        $deadline = in_array($timeframe, ['overdue', 'due_soon', 'due_now', 'all', 'awaiting_response'], true) || (bool) preg_match('/\b(?:due|deadline|target date)\b/', $message);
        if ($modules[0] === 'riskmanagement' && preg_match('/\brisk reviews?\b/', $message)) {
            $deadline = true;
        }

        return ['module' => $modules[0], 'timeframe' => $timeframe, 'date_basis' => $deadline ? 'due' : 'record',
            'open_only' => $timeframe === 'overdue' || ($deadline && in_array($modules[0], ['opportunity', 'audit_findings', 'complaintmanagement', 'calibration', 'mitigations'], true)) || (bool) preg_match('/\b(?:open|pending|outstanding|active)\b/', $message)];
    }

    private static function dateBounds(string $timeframe, \Illuminate\Support\Carbon $today): array
    {
        switch ($timeframe) {
            case 'due_now': return ['1901-01-01', $today->copy()->addDay()->toDateString()];
            case 'due_soon': return [$today->toDateString(), $today->copy()->addDays(8)->toDateString()];
            case 'overdue': return ['1901-01-01', $today->toDateString()];
            case 'today': $start = $today->copy(); $unit = 'Day'; break;
            case 'yesterday': $start = $today->copy()->subDay(); $unit = 'Day'; break;
            case 'this_week': $start = $today->copy()->startOfWeek(1); $unit = 'Week'; break;
            case 'next_week': $start = $today->copy()->startOfWeek(1)->addWeek(); $unit = 'Week'; break;
            case 'this_month': $start = $today->copy()->startOfMonth(); $unit = 'Month'; break;
            case 'last_month': $start = $today->copy()->startOfMonth()->subMonth(); $unit = 'Month'; break;
            case 'this_year': $start = $today->copy()->startOfYear(); $unit = 'Year'; break;
            case 'last_year': $start = $today->copy()->startOfYear()->subYear(); $unit = 'Year'; break;
            default: $start = $today->copy()->setDate((int) $timeframe, 1, 1); $unit = 'Year';
        }

        return [$start->toDateString(), $start->{'add'.$unit}()->toDateString()];
    }

    public function dateLookup(array $intent, array $context, bool $paginate = false): array
    {
        $module = $intent['module'];
        abort_unless(isset(self::DATE_LOOKUPS[$module]), 404);
        abort_if($context['scope'] === 'organization' && !Auth::guard('admin')->check(), 403);
        [, $table, $id, $reference, $title, $status, $due, $recordDate, $route, $label, $gate] = self::DATE_LOOKUPS[$module];
        $admin = Auth::guard('admin')->check();
        $user = Auth::user();
        $organization = $admin && $context['scope'] === 'organization';
        $permissions = app(RequestPermissions::class);
        if (!in_array(self::moduleForLookup($module), array_column($context['modules'], 'key'), true) ||
            ($gate && !$admin && !$permissions->allows($user, $gate) && !$permissions->allows($user, 'enable-all'))) {
            return $this->reply($label.' are unavailable with your current access.');
        }
        if (!$organization && !$user instanceof User) {
            return $this->personalRequired();
        }

        $deadline = $intent['date_basis'] === 'due';
        $dateColumn = $deadline ? $due : $recordDate;
        if (!Schema::hasTable($table) || !Schema::hasColumns($table, array_filter([$id, $reference, $title, $status, $dateColumn]))) {
            return $this->reply('The requested dates are unavailable for '.$label.' in this workspace.');
        }
        $required = [
            'opportunity' => $organization ? [] : ['responsibility', 'opportunityapprover_id', 'closurereviewer_id'],
            'auditmanagement' => $organization ? [] : ['email', 'auditors'],
            'riskmanagement' => $organization ? [] : ['risk_owner', 'riskreviewer_id'],
            'correctiveaction' => $organization ? [] : ['team_lead_id', 'postedby', 'correction_responsibility', 'responsibility'],
            'mitigations' => ['owner', 'risk_id'],
            'audit_findings' => $organization ? ['category', 'status'] : ['category', 'status', 'responsibility'],
            'complaintmanagement' => $organization ? [] : ['team_lead_id', 'responsibility'],
            'calibration' => $organization ? [] : ['Holder'],
        ][$module];
        if ($intent['open_only'] && $module === 'opportunity') {
            $required[] = 'impact';
        }
        if ($intent['open_only'] && $module === 'correctiveaction') {
            $required[] = 'status';
        }
        if ($required && !Schema::hasColumns($table, $required)) {
            return $this->reply($label.' cannot be checked because required record fields are unavailable in this workspace.');
        }
        $dateExpression = $module === 'auditmanagement' && $deadline && Schema::hasColumn($table, 'date')
            ? "COALESCE(NULLIF(enddate, '0000-00-00'), date)" : $dateColumn;
        if ($module === 'opportunity' && !$deadline) {
            $parts = ["SUBSTR(createdat, 7, 4)", "'-'", "SUBSTR(createdat, 4, 2)", "'-'", "SUBSTR(createdat, 1, 2)"];
            $legacyDate = DB::connection()->getDriverName() === 'sqlite'
                ? implode(' || ', $parts) : 'CONCAT('.implode(', ', $parts).')';
            $dateExpression = "CASE WHEN createdat LIKE '__-__-____%' THEN ".$legacyDate
                ." WHEN createdat LIKE '____-__-__%' THEN SUBSTR(createdat, 1, 10) END";
        }
        $date = DB::raw($dateExpression);
        $ownerField = ['opportunity' => 'responsibility', 'auditmanagement' => 'auditors',
            'riskmanagement' => 'risk_owner', 'correctiveaction' => 'correction_responsibility',
            'mitigations' => 'owner', 'audit_findings' => 'responsibility',
            'complaintmanagement' => 'responsibility', 'calibration' => 'Holder'][$module];
        $ownerColumn = Schema::hasColumn($table, $ownerField) ? $ownerField : null;
        $query = $module === 'opportunity' ? Opportunity::query() : DB::table($table);
        if (Schema::hasColumn($table, 'deleted_at')) {
            $query->whereNull('deleted_at');
        }
        if ($module === 'auditmanagement' && Schema::hasColumn($table, 'archived')) {
            $query->where(fn ($rows) => $rows->whereNull('archived')->orWhere('archived', '<>', 'YES'));
        }
        if ($module === 'mitigations') {
            if (!Schema::hasTable('risks') || !Schema::hasColumns('risks', ['Rid', 'deleted_at', 'action_status'])) {
                return $this->reply('The mitigation records are unavailable in this workspace.');
            }
            $query = app(RiskAnalysisService::class)->pendingMitigationActions();
        }
        if ($module === 'audit_findings') {
            $query->where('category', 'Internal Audit');
            if (Schema::hasColumn($table, 'audit_archived_at')) {
                $query->whereNull('audit_archived_at');
            }
        }
        if (!$organization) {
            switch ($module) {
                case 'opportunity':
                    $query->assignedWork((string) $user->email, (int) $user->id);
                    break;
                case 'auditmanagement':
                    app(\App\Services\AuditAssignment::class)->scope($query);
                    break;
                case 'riskmanagement':
                    $query->where(function ($rows) use ($user) {
                        $rows->where('riskreviewer_id', $user->id);
                        $this->orAssignedEmail($rows, 'risk_owner', $user->email);
                    });
                    break;
                case 'mitigations':
                    $query->where('owner', $user->id);
                    break;
                case 'audit_findings':
                    $query->where('status', 'open')->where(function ($rows) use ($user) {
                        $rows->whereRaw('1 = 0');
                        $this->orAssignedEmail($rows, 'responsibility', $user->email);
                    });
                    break;
                case 'complaintmanagement':
                    $query->where(function ($rows) use ($user) {
                        $rows->where('team_lead_id', $user->id);
                        $this->orAssignedEmail($rows, 'responsibility', $user->email);
                    });
                    break;
                case 'calibration':
                    $name = strtolower(trim((string) $user->name));
                    $unique = $name !== '' && DB::table('users')->whereRaw('LOWER(TRIM(name)) = ?', [$name])->count() === 1;
                    $unique ? $query->whereRaw('LOWER(TRIM(Holder)) = ?', [$name]) : $query->whereRaw('1 = 0');
                    break;
                case 'correctiveaction':
                    $query->where(function ($rows) use ($user) {
                        $rows->where('team_lead_id', $user->id);
                        if ($user->employeeid !== null && $user->employeeid !== '') {
                            $rows->orWhere('postedby', $user->employeeid);
                        }
                        $this->orAssignedEmail($rows, 'correction_responsibility', $user->email);
                        $this->orAssignedEmail($rows, 'responsibility', $user->email);
                    });
                    break;
            }
        }
        if ($intent['open_only']) {
            switch ($module) {
                case 'opportunity': $query->openWork(); break;
                case 'auditmanagement':
                    $query->whereNotIn('status', ['Completed', 'Permanently closed', 'Cancelled', 'Archived']);
                    if (Schema::hasColumn($table, 'completed')) {
                        $query->where(fn ($rows) => $rows->whereNull('completed')->orWhereRaw("UPPER(completed) <> 'YES'"));
                    }
                    break;
                case 'riskmanagement':
                    $query->whereIn($status, ['Active Risk', 'Under review', 'Action under review', 'Completed', 'Awaiting Periodic Review']);
                    break;
                case 'audit_findings':
                    $query->where('status', 'open');
                    break;
                case 'complaintmanagement':
                    $query->whereNotIn('status', ['Closed', 'closed', 'Rejected']);
                    break;
                case 'calibration':
                    $query->whereNotIn('Status', ['Obsolete', 'Under Calibration', 'Not Calibrated', 'Retired', 'Disposed']);
                    break;
                case 'correctiveaction':
                    $query->where(fn ($rows) => $rows->whereIn('status', ['open', 'NULL'])->orWhereNull('status'));
                    break;
            }
        }

        $asOf = isset($intent['as_of'])
            ? \Illuminate\Support\Carbon::parse($intent['as_of'], config('app.timezone'))
            : today(config('app.timezone'));
        $window = $intent['timeframe'];
        if ($window === 'awaiting_response') {
            $query->whereIn('status', ['Approved', 'Under Review']);
        }
        if (!in_array($window, ['all', 'awaiting_response'], true)) {
            [$start, $end] = self::dateBounds($window, $asOf);
            if ($module === 'calibration' && $window === 'due_soon') {
                $end = $asOf->copy()->addDays(31)->toDateString();
            }
            $query->where($date, '>=', $start)->where($date, '<', $end);
        }
        $query->select(array_filter([$id, $reference, $title, $status, $ownerColumn]))
            ->selectRaw($dateExpression.' AS lookup_date')->orderBy($date)->orderByDesc($id);
        $results = $paginate ? $query->paginate(25)->appends(request()->except('page')) : null;
        $total = $results ? $results->total() : (clone $query)->count();
        $rows = $results ? $results->getCollection() : $query->limit(8)->get();
        $ownerNames = $module === 'mitigations' && $rows->isNotEmpty() && Schema::hasTable('users')
            ? DB::table('users')->whereIn('id', $rows->pluck('owner')->filter()->unique()->all())->pluck('name', 'id')
            : collect();
        $sources = $rows->map(function ($row) use ($id, $reference, $title, $status, $route, $label, $deadline, $ownerColumn, $module, $asOf, $ownerNames) {
            $date = substr((string) $row->lookup_date, 0, 10);
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) && $date >= '1901-01-01' ? $date : null;
            $source = $this->source($row->{$reference} ?: '#'.$row->{$id}, $title ? ($row->{$title} ?: $label) : 'Department audit',
                $label, (string) $row->{$status}, route($route, $module === 'calibration' ? [] : $row->{$id}, false));
            $owner = $module === 'mitigations' ? $ownerNames->get($row->owner)
                : ($ownerColumn ? trim((string) $row->{$ownerColumn}) : null);
            if ($owner) {
                $source['owner'] = $owner;
            }
            if ($deadline && $date && $date < $asOf->toDateString()) {
                $source['days_overdue'] = (int) abs(\Illuminate\Support\Carbon::parse($date, $asOf->timezone)->diffInDays($asOf));
            }
            return $deadline ? $source + ['due' => $date] : $source + ['date' => $date];
        })->all();

        $basis = $deadline ? ['opportunity' => 'target date', 'auditmanagement' => 'scheduled end date (start date when no end date is set)',
            'riskmanagement' => 'next review date', 'correctiveaction' => 'correction target date',
            'mitigations' => 'mitigation due date', 'audit_findings' => 'finding due date',
            'complaintmanagement' => 'complaint target date', 'calibration' => 'calibration due date'][$module]
            : ($module === 'auditmanagement' ? 'scheduled start date' : 'creation date');
        $period = $window === 'overdue' ? 'before '.$end
            : (isset($start) ? $start.' to '.\Illuminate\Support\Carbon::parse($end)->subDay()->toDateString() : null);
        $filter = $window === 'awaiting_response' ? ' awaiting response'
            : ($window === 'all' ? '' : ($window === 'due_now' ? ' due on or before '.$asOf->toDateString() : ' by '.$basis.' ('.$period.')'));
        $scope = $organization ? 'the organization register' : 'your records';
        $state = $module === 'mitigations' ? 'pending ' : ($intent['open_only'] ? 'open ' : '');
        $answer = $label.' — '.number_format($total).' '.$state
            .'matching '.($total === 1 ? 'record' : 'records').' in '.$scope.$filter.'.';
        if (!$paginate && $total > count($sources)) {
            $answer .= ' Showing the first eight by date.';
        }

        $result = $this->reply($answer, $sources);
        if ($paginate) {
            return $result + ['pagination' => $results];
        }
        if ($total) {
            $result['help_links'] = [[
                'label' => 'View all matching records',
                'url' => route('mishal.matches', $intent + [
                    'scope' => $context['scope'], 'as_of' => $asOf->toDateString(),
                ], false),
            ]];
        }
        return $result;
    }

    private function orAssignedEmail($query, string $column, ?string $email): void
    {
        if (!$email) {
            return;
        }
        $value = "LOWER(REPLACE(COALESCE(".$column.", ''), ' ', ''))";
        $list = DB::connection()->getDriverName() === 'sqlite' ? "(',' || ".$value." || ',')" : "CONCAT(',', ".$value.", ',')";
        $email = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], strtolower(trim($email)));
        $query->orWhereRaw($list." LIKE ? ESCAPE '!'", ['%,'.$email.',%']);
    }

    public static function opportunityStatus(string $message): ?string
    {
        if (!preg_match('/\bopportunit(?:y|ies)\b/i', $message)
            || preg_match('/^\s*(?:open|view|browse|go to)\s+(?:the\s+)?opportunit(?:y|ies)\s+(?:register|module|page)\b|^\s*(?:how\b.*\b(?:add|create|close|review|approve|update)\b|(?:add|create|close|approve|update)\b)/i', $message)) {
            return null;
        }
        foreach ([
            'due_today' => 'due today|today[’\x27]s due|due on today',
            'overdue' => 'overdue|past due',
            'due_soon' => 'due soon|upcoming|due within (?:7|seven) days',
            'open' => 'open|active|pending|outstanding',
        ] as $status => $pattern) {
            if (preg_match('/\b(?:'.$pattern.')\b/i', $message)) return $status;
        }

        return null;
    }

    public function answer(string $message, array $context, Request $request): ?array
    {
        $user = Auth::user();
        $modules = array_column($context['modules'], 'key');
        $hasNcr = in_array('correctiveaction', $modules, true);
        $personal = $context['scope'] === 'personal' && $user instanceof User;
        $text = str_replace('’', "'", $message);

        $opportunityStatus = self::opportunityStatus($text);
        if ($opportunityStatus !== null) {
            return $this->opportunities($user, $context, $modules, $opportunityStatus);
        }


        if (preg_match('/\b(?:pending|outstanding|open|unfinished|not (?:started|complete)|in progress)\b/i', $text)
            && preg_match('/\bmitigations?\b/i', $text)
            && !preg_match('/^\s*(?:how (?:to|do|can|should)|steps to)\b.*\b(?:create|add|close|complete|update|submit)\b/i', $text)) {
            return $this->pendingMitigations($user, $context, $modules);
        }
        if (preg_match('/\b(?:where|how)\b.*\bwaste\s+transfer\b/i', $text)) {
            return in_array('wastemanagement', $modules, true)
                ? $this->reply('Open the Waste register, find the waste item, and choose Transfer Request from its Actions menu.', [
                    $this->source('Waste register', 'Find the item to transfer', 'Waste management', 'Workflow', route('waste.register')),
                ])
                : $this->reply('Waste management is unavailable in your current workspace.');
        }
        if (preg_match('/\b(?:changed|updates?)\b.*\b(?:since yesterday|since (?:my |the )?last check[- ]?in|in the last 24 hours)\b/i', $text)) {
            return $personal ? $this->recent($user, $modules, $context, $text, $request) : $this->personalRequired();
        }
        if (preg_match('/\b(?:waiting on (?:someone|somebody|others?)|(?:my|i submitted).{0,35}(?:awaiting|pending|waiting for) (?:a )?(?:review|approval))\b/i', $text)) {
            if (!$personal) return $this->personalRequired();
            return $hasNcr ? $this->waiting($user) : $this->reply('The NCR register is unavailable. Submitted-work tracking currently covers NCRs.');
        }
        $linkFollowUp = preg_match('/^(?:please\s+)?(?:(?:send|share|give|show)(?:\s+me)?\s+)?(?:(?:its|the|their|record)\s+)?links?(?:\s+(?:please|pls))?[?!. ]*$/i', trim($text));
        $previousQuestion = collect($request->input('history', []))->last(function ($turn) {
            return ($turn['role'] ?? null) === 'user';
        });
        if ($this->asksForHighestRisks($text) || ($linkFollowUp && $this->asksForHighestRisks($previousQuestion['content'] ?? ''))) {
            if (!in_array('riskmanagement', $modules, true)) {
                return $this->reply('The Risk register is unavailable in your current workspace.');
            }
            $organization = $context['scope'] === 'organization' && Auth::guard('admin')->check();
            return $personal || $organization ? $this->highestRisks($user, $organization, (bool) $linkFollowUp) : $this->personalRequired();
        }

        $asksClosure = (bool) preg_match('/\b(?:closed|closure)\b/i', $text);
        if (preg_match('/\b(?:NCR|CA)\s*[-# ]\s*(\d{1,12})(?:\/\d{2,4})?\b/i', $text, $reference)
            && ($asksClosure || preg_match('/\b(?:why|status|open|pending|resolved|blocking|blocker|stuck)\b/i', $text)
                || trim($text, " ?!.\t\r\n") === $reference[0])) {
            if (!$personal) return $this->personalRequired();
            return $hasNcr ? $this->ncrStatus($user, $reference[0], $reference[1], $asksClosure)
                : $this->reply('The NCR register is unavailable in your current workspace.');
        }

        $start = preg_match('/^(?:please\s+)?(?:help me\s+)?(?:raise|create|draft|log|report|add)\s+(?:(?:an?|new)\s+)*(?:ncr|nonconformity|non-conformance)\b/i', $text);
        if (!$personal || !$hasNcr) {
            if ($start) return $personal ? $this->reply('The NCR register is unavailable in your current workspace.') : $this->personalRequired();
            return null;
        }

        return $this->draft($request, $user, $text, (bool) $start);
    }

    private function opportunities($user, array $context, array $modules, string $status): array
    {
        $admin = Auth::guard('admin')->check();
        $permissions = app(RequestPermissions::class);
        if (!in_array('opportunity', $modules, true)
            || (!$admin && !$permissions->allows($user, 'opportunity-all-pages') && !$permissions->allows($user, 'enable-all'))) {
            return $this->reply('The Opportunities register is unavailable with your current access.');
        }
        $organization = $admin && $context['scope'] === 'organization';
        if (!$organization && !$user instanceof User) {
            return $this->personalRequired();
        }
        if (!Schema::hasTable((new Opportunity)->getTable())) {
            return $this->reply('The Opportunities records are unavailable in this workspace.');
        }

        $today = today(config('app.timezone'));
        $query = Opportunity::workload($status, $today);
        if (!$organization) {
            $query->assignedWork((string) $user->email, (int) $user->id);
        }
        $total = (clone $query)->count();
        $sources = $query->orderByRaw('CASE WHEN tardate IS NULL THEN 1 ELSE 0 END')
            ->orderBy('tardate')->orderByDesc('id')->limit(8)
            ->get(['id', 'dep_id', 'oppname', 'status', 'tardate'])->map(function (Opportunity $record) {
                $source = $this->source($record->dep_id ?: '#'.$record->id, $record->oppname, 'Opportunities',
                    $record->status, route('opportunity.detail', $record->id, false));
                $due = substr((string) $record->tardate, 0, 10);
                $source['due'] = $due >= '1901-01-01' ? $due : null;
                return $source;
            })->all();
        $label = ['open' => 'open', 'due_today' => 'due today ('.$today->format('d M Y').')',
            'overdue' => 'overdue', 'due_soon' => 'due within seven days'][$status];
        $answer = ($organization ? 'The organization has ' : 'You have ').number_format($total)
            .' '.($total === 1 ? 'opportunity' : 'opportunities').' '.$label.'.';
        if ($total > count($sources)) $answer .= ' Showing the first eight by due date.';
        return $this->reply($answer, $sources) + ['help_links' => [[
            'label' => 'View matching opportunities',
            'url' => route($organization ? 'opportunity.oppindex' : 'opportunity.mywork', ['workload' => $status], false),
        ]]];
    }

    private function pendingMitigations($user, array $context, array $modules): array
    {
        $admin = Auth::guard('admin')->check();
        $permissions = app(RequestPermissions::class);
        if (!in_array('riskmanagement', $modules, true) || (!$admin
            && !$permissions->allows($user, 'risk-all-pages') && !$permissions->allows($user, 'enable-all'))) {
            return $this->reply('The Risk register is unavailable with your current access.');
        }
        $organization = $admin && $context['scope'] === 'organization';
        if (!$organization && !$user instanceof User) {
            return $this->personalRequired();
        }
        if (!Schema::hasTable('risks') || !Schema::hasTable('mitigations')) {
            return $this->reply('The mitigation records are unavailable in this workspace.');
        }

        $query = app(RiskAnalysisService::class)->pendingMitigationActions();
        if (!$organization) {
            $query->where('owner', $user->id);
        }
        $totals = (clone $query)->selectRaw('COUNT(*) AS actions, COUNT(DISTINCT risk_id) AS risks')->first();
        if (!(int) $totals->actions) {
            return $this->reply($organization ? 'No pending mitigation actions were found on open risks.' : 'You have no pending mitigation actions assigned to you on open risks.');
        }
        $items = $query->with('risk:Rid,riskname,grp_id')
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')->orderBy('due_date')->orderBy('id')->limit(8)->get();
        $sources = $items->map(function ($action) {
            $risk = $action->risk;
            return $this->source($action->action_id ?: 'Mitigation #'.$action->id,
                $action->action_name.' · '.($risk->riskname ?? 'Open risk'), 'Enterprise Risk',
                ($action->status === 'not_started' ? 'Not started' : 'In progress').($action->due_date ? ' · Due '.$action->due_date : ''),
                route('mitigations.detail', $action->id, false));
        })->all();
        $result = $this->reply(
            ($organization ? 'The organization has ' : 'You have ').$totals->actions.' pending mitigation action(s) across '.$totals->risks.' open risk(s). '
                .((int) $totals->actions > count($sources) ? 'Showing the first '.count($sources).' by due date.' : 'Open an action below for details.'),
            $sources
        );
        if ($organization) {
            $result['help_links'] = [['label' => 'View all pending mitigation actions', 'url' => route('mitigations.index', ['queue' => 'pending'], false)]];
        }

        return $result;
    }

    private function asksForHighestRisks(string $text): bool
    {
        return preg_match('/\b(?:most high|high(?:est)?(?:[ -](?:rated|ranked))?|top)\s+risks?\b/i', $text)
            && preg_match('/^\s*(?:please\s+)?(?:give|show|list|what|which|find|my|our|top|highest)\b/i', $text)
            && !preg_match('/\b(?:examples?|sample|hypothetical)\b/i', $text);
    }

    private function highestRisks($user, bool $organization, bool $linksRequested): array
    {
        $query = Risk::query()
            ->where('rank', 'High')
            ->whereIn('action_status', ['Active Risk', 'Under review', 'Action under review', 'Completed', 'Awaiting Periodic Review'])
            ->orderByRaw('CAST(riskscr AS DECIMAL(12, 2)) DESC')
            ->orderByDesc('Rid');
        $email = $organization ? '' : strtolower(trim((string) $user->email));
        $sources = [];
        foreach ($query->cursor() as $risk) {
            if (!$organization) {
                $owners = array_map('trim', explode(',', strtolower((string) $risk->risk_owner)));
                if ((string) $risk->riskreviewer_id !== (string) $user->id && ($email === '' || !in_array($email, $owners, true))) {
                    continue;
                }
            }
            $score = is_numeric($risk->riskscr) ? ' · Score '.$risk->riskscr : '';
            $sources[] = $this->source((string) $risk->grp_id, (string) $risk->riskname, 'Enterprise Risk',
                'High'.$score.' · '.$risk->action_status, route('risk.detail', $risk->Rid, false));
            if (count($sources) === 5) break;
        }

        $scope = $organization ? 'the organization register' : 'your assigned risks';
        if (!$sources) {
            return $this->reply('No current High-rated risks were found in '.$scope.'.');
        }

        $answer = $linksRequested
            ? 'Select a risk below to open its record.'
            : 'Here are the highest-scoring High-rated risks in '.$scope.'. Select a risk to open its record.';
        return $this->reply($answer, $sources);
    }

    private function personalRequired(): array
    {
        return $this->reply('This request uses personal records. Sign in with an employee account and select My assigned work.');
    }

    private function reply(string $answer, array $sources = [], array $checks = []): array
    {
        return ['mode' => 'guided', 'answer' => $answer, 'sources' => $sources, 'checks' => $checks];
    }

    private function source(string $reference, string $title, string $module, string $status, string $url): array
    {
        return compact('reference', 'title', 'module', 'status', 'url');
    }

    private function isReviewer(User $user): bool
    {
        return Schema::hasTable('issuereviewers') && DB::table('issuereviewers')->where('email', $user->email)->exists();
    }

    private function recordSource(Corrective $record): array
    {
        [$stage] = CorrectiveStageLabel::badge($record->processstage, $record->status, $record->closed, $record->correction_target_date);
        return $this->source((string) $record->issueid, (string) $record->title, 'NCR & corrective actions', $stage, route('corrective.detail', $record->id));
    }

    private function ncrStatus(User $user, string $reference, string $number, bool $asksClosure): array
    {
        $reviewer = $this->isReviewer($user);
        $references = [strtoupper($reference)];
        if (strpos($reference, '/') === false) {
            $references[] = 'NCR-'.$number;
            $references[] = 'NCR-'.str_pad($number, 6, '0', STR_PAD_LEFT);
            $references[] = 'CA-'.str_pad($number, 6, '0', STR_PAD_LEFT);
        }
        $query = Corrective::query()->where(function ($records) use ($references, $number, $reference) {
            $records->whereIn('issueid', $references);
            if (stripos($reference, 'NCR') === 0 && strpos($reference, '/') === false) $records->orWhere('id', $number);
        });
        if (Schema::hasColumn('corrective', 'deleted_at')) $query->whereNull('deleted_at');
        $queue = app(CorrectiveWorkQueue::class);
        $record = $query->get()->sortBy(function ($record) use ($references) {
            $rank = array_search(strtoupper((string) $record->issueid), $references, true);
            return $rank === false ? count($references) : $rank;
        })->first();
        $canView = $record && (
            ($user->employeeid && (string) $record->postedby === (string) $user->employeeid)
            || ($user->email && in_array($user->email, array_map('trim', explode(',', $record->responsibility.','.$record->correction_responsibility)), true))
            || $queue->nextStep($record, $user, $reviewer)
        );
        if (!$canView) return $this->reply('I couldn’t find a matching NCR in the records you submitted or are assigned to. Check the reference in the NCR register.');

        $source = $this->recordSource($record);
        $step = $queue->nextStep($record, $user, $reviewer);
        $waiting = [
            'Entry Under Review' => 'An issue reviewer needs to decide on the entry.',
            'Actions Proposed- Review Awaiting' => 'An issue reviewer needs to decide on the proposed action plan.',
            'Actions Completed' => 'Closure review is pending. The reviewer needs to verify implementation evidence and effectiveness.',
            'Correction Proposed- RC Awaiting' => 'The responsible person needs to record the root cause.',
            'RC Updated- Correction Awaiting' => 'The responsible person needs to record the correction.',
            'Awaiting actions' => 'The responsible person needs to propose actions.',
            'Action Reviewed, OK' => 'The approved action still needs implementation progress and evidence.',
            'Action Reviewed, Not OK' => 'The action owner needs to address the review feedback.',
            'Need More Action' => 'The action owner needs to complete the additional work requested.',
            'rejected' => 'The submitter needs to address the review feedback and resubmit.',
        ];
        $closed = in_array($source['status'], ['Closed', 'Closed after due date'], true);
        if ($closed) {
            $answer = ($asksClosure ? 'Yes. ' : '').$source['reference'].' is '.strtolower($source['status']).'.';
            return $this->reply($answer, [$source]);
        }
        $answer = ($asksClosure ? 'No. ' : '').$source['reference'].' is at '.$source['status'].'.';
        if (isset($waiting[$record->processstage])) $answer .= ' '.$waiting[$record->processstage];
        if ($step) {
            $answer .= ' Open '.$step['label'].' to continue.';
            return $this->reply($answer, [$this->source($source['reference'], $step['label'], $source['module'], $source['status'], $step['href']), $source]);
        }

        return $this->reply($answer, [$source]);
    }

    private function waiting(User $user): array
    {
        if (!$user->employeeid) return $this->reply('Your account has no employee ID for matching submitted NCRs.');
        $stages = ['Entry Under Review', 'Actions Proposed- Review Awaiting', 'Actions Completed'];
        $records = Corrective::query()->where('postedby', $user->employeeid)->whereIn('processstage', $stages)
            ->where(function ($query) { $query->whereIn('status', ['open', 'NULL'])->orWhereNull('status'); });
        if (Schema::hasColumn('corrective', 'deleted_at')) $records->whereNull('deleted_at');
        $sources = $records->latest('updated_at')->limit(9)->get()->map(function ($record) {
            return $this->recordSource($record);
        })->all();
        $checks = count($sources) > 8 ? ['Showing the eight most recently updated NCRs.'] : [];
        if ($sources && Schema::hasTable('issuereviewers')) {
            $reviewers = DB::table('issuereviewers')->distinct()->limit(2)->pluck('email');
            if ($reviewers->count() === 1) {
                $reviewerName = User::where('email', $reviewers->first())->value('name');
                if ($reviewerName) $checks[] = 'Configured issue reviewer: '.$reviewerName.'.';
            }
        }
        return $this->reply($sources
            ? 'These NCRs you submitted are waiting on an issue reviewer. Open a record for its review details.'
            : 'None of your submitted NCRs are waiting for an entry, action plan, or closure review.',
            array_slice($sources, 0, 8), $checks);
    }

    private function recent(User $user, array $modules, array $context, string $message, Request $request): array
    {
        $now = now();
        $since = stripos($message, '24 hours') !== false ? $now->copy()->subDay() : $now->copy()->subDay()->startOfDay();
        $label = stripos($message, '24 hours') !== false ? 'in the last 24 hours' : 'since yesterday';
        if (preg_match('/last check[- ]?in/i', $message) && $request->session()->has('michael.check_in.'.$user->getAuthIdentifier().'.previous')) {
            $since = \Illuminate\Support\Carbon::parse($request->session()->get('michael.check_in.'.$user->getAuthIdentifier().'.previous'));
            $label = 'since your previous check-in';
        }
        $board = app(MyBoardService::class)->snapshot($user, array_values(array_diff($modules, ['hr', 'occhealth'])));
        $sources = [];
        foreach ($board['updates'] as $update) {
            if ($update['at'] && \Illuminate\Support\Carbon::parse($update['at'])->gte($since)) {
                $sources[] = $this->source($update['reference'], $update['title'], $update['module_name'],
                    $update['status'].' · '.$update['time_label'], $update['url']);
            }
        }
        $checks = ['These are the latest recorded updates and current stages. The work feed may omit older changes and does not identify every individual workflow event.'];
        if ($context['gaps']) $checks[] = 'Some module feeds are incomplete or unavailable.';
        return $this->reply($sources ? 'Here are recent updates to records connected to your work '.$label.'.'
            : 'No recent updates appeared in your connected work feeds '.$label.'.', array_slice($sources, 0, 8), $checks);
    }

    private function draft(Request $request, User $user, string $message, bool $start): ?array
    {
        $key = 'michael.ncr_draft.'.$user->getAuthIdentifier();
        $draft = $request->session()->get($key);
        if ($start) {
            $request->session()->put($key, ['fields' => [], 'labels' => [], 'expires' => now()->addMinutes(30)->timestamp]);
            return $this->reply(self::QUESTIONS['title']);
        }
        if (!$draft || $draft['expires'] < now()->timestamp || !$request->input('history')) return null;
        if (app(ActionCatalog::class)->isCancellation($message)) {
            $request->session()->forget($key);
            return $this->reply('NCR draft cancelled.');
        }
        if (app(ActionCatalog::class)->isQuestion($message)) return null;

        $questions = self::QUESTIONS;
        if (!$this->isReviewer($user)) unset($questions['responsibility']);
        $field = array_key_first(array_diff_key($questions, $draft['fields']));
        if (!$field) return null;
        $lastTurn = collect($request->input('history'))->last();
        if (($lastTurn['role'] ?? null) !== 'assistant' || ($lastTurn['content'] ?? null) !== $questions[$field]) return null;
        $value = trim($message);
        $label = $value;
        $choices = [
            'category' => ['categories', 'categoryname', 'id'],
            'type' => ['types', 'name', 'order'],
            'department' => ['departments', 'departmentname', 'id'],
            'responsibility' => ['users', 'email', 'email'],
        ];
        if (isset($choices[$field])) {
            [$table, $column, $id] = $choices[$field];
            $query = DB::table($table);
            if ($field === 'category') $query->where($column, '!=', 'Internal Audit');
            if ($field === 'department') $query->where('is_active', true);
            if ($field === 'responsibility') $query->where('approved', true);
            $matches = (clone $query)->whereRaw('LOWER('.$column.') = ?', [mb_strtolower($value)])->limit(2)->get();
            if ($matches->count() !== 1) {
                return $this->reply($questions[$field], [], ['Enter one configured value. Available examples: '.$query->orderBy($column)->limit(8)->pluck($column)->implode(', ').'.']);
            }
            $label = $matches->first()->$column;
            $value = $matches->first()->$id;
            if ($field === 'responsibility') $value = [$value];
        } elseif (Validator::make(['value' => $value], ['value' => $field === 'correction_target_date' ? 'required|date_format:Y-m-d' : 'required|string|max:2000'])->fails()) {
            return $this->reply($questions[$field]);
        }

        $draft['fields'][$field] = $value;
        $draft['labels'][$field] = $label;
        $request->session()->put($key, $draft);
        $next = array_key_first(array_diff_key($questions, $draft['fields']));
        if ($next) return $this->reply($questions[$next]);
        return $this->reply('Your NCR draft is ready to review. Open the NCR form to review the prefilled fields and submit when ready.', [
            $this->source('NCR draft', 'Review in the NCR form', 'NCR & corrective actions', 'Draft', url('/user/corrective/addcorrective?michael_draft=1')),
        ]) + ['draft' => collect($draft['labels'])->map(function ($value, $name) {
            return ucfirst(str_replace('_', ' ', $name)).': '.$value;
        })->implode("\n")];
    }
}
