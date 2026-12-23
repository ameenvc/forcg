<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditReadiness
{
    const STATUSES = [
        'pending' => 'Not assessed',
        'ready' => 'Ready',
        'partial' => 'Partially ready',
        'gap' => 'Gap',
        'na' => 'Not applicable',
    ];

    private const THEMES = [
        'context' => 'Scope, interested parties and applicable requirements',
        'leadership' => 'Policy, responsibilities and leadership involvement',
        'planning' => 'Risks, opportunities, objectives and plans',
        'support' => 'Competence, resources and controlled documentation',
        'operations' => 'Operational controls and implementation records',
        'evaluation' => 'Monitoring, internal audit and management review',
        'improvement' => 'Nonconformities, corrective actions and improvement',
    ];

    public function visibleAssessments()
    {
        $query = DB::table('audit_readiness_assessments');
        if (!auth('admin')->check()) {
            $query->where('owner_guard', 'web')->where('owner_id', auth('web')->id());
        }

        return $query;
    }

    public function checks($standards, StandardsRegister $register): array
    {
        $checks = [];
        foreach ($standards as $standard) {
            $framework = $register->framework($standard) ?? $register->catalog()[$standard->name] ?? null;
            $frameworkKey = $framework['name'] ?? $standard->name;
            $specific = $this->clauseChecks($frameworkKey, (int) $standard->id, $standard->name);
            $topics = $this->topicChecks($standard->code ?? $standard->name, (int) $standard->id, $standard->name);
            $checks = array_merge($checks, $specific, $topics);
            if ($specific) {
                continue;
            }
            $clauses = $framework['clauses'] ?? [];
            $coverage = $register->moduleCoverage($standard->code ?? null);
            foreach (self::THEMES as $theme => $label) {
                $checks[] = [
                    'standard_id' => (int) $standard->id,
                    'standard' => $standard->name,
                    'label' => $label,
                    'theme' => $theme,
                    'clause' => $clauses[$theme] ?? null,
                    'evidence_modules' => $coverage[$theme] ?? [],
                    'evidence_key' => ['context' => '4.1', 'planning' => '6.1'][$theme] ?? null,
                    'source' => ['evaluation' => 'audits', 'improvement' => 'findings'][$theme] ?? null,
                    'status' => 'pending',
                    'notes' => '',
                ];
            }
        }

        return $checks;
    }

    public function expandLegacyChecks(array $checks): array
    {
        foreach (collect($checks)->groupBy('standard_id') as $standardChecks) {
            $first = $standardChecks->first();
            if (!$standardChecks->firstWhere('detailed', true)) {
                $checks = array_merge($checks, $this->clauseChecks($first['standard'], $first['standard_id'], $first['standard']));
            }
            $existing = $standardChecks->pluck('topic_key')->filter()->all();
            foreach ($this->topicChecks($first['standard'], (int) $first['standard_id'], $first['standard']) as $topic) {
                if (!in_array($topic['topic_key'], $existing, true)) $checks[] = $topic;
            }
        }

        $entries = app(StandardsCatalogue::class)->entries();
        $register = app(StandardsRegister::class);
        foreach ($checks as &$check) {
            if (!empty($check['detailed']) || isset($check['evidence_modules'])) {
                continue;
            }
            $theme = $check['theme'] ?? array_search($check['label'], self::THEMES, true);
            $coverage = $register->moduleCoverage($entries[$check['standard']][1] ?? null);
            $check['evidence_modules'] = $coverage[$theme] ?? [];
            $check['evidence_key'] = ['context' => '4.1', 'planning' => '6.1'][$theme] ?? null;
            $check['source'] = $check['source'] ?? ['evaluation' => 'audits', 'improvement' => 'findings'][$theme] ?? null;
        }
        unset($check);

        return $checks;
    }

    private function topicChecks(string $code, int $id, string $name): array
    {
        $catalogue = app(StandardsCatalogue::class);
        $family = $catalogue->familyKey($code);
        $profiles = config('audit_readiness_topics') ?? require config_path('audit_readiness_topics.php');
        if (!isset($profiles[$family])) $family = $catalogue->familyKey($name);
        $additional = config('audit_readiness_additional_topics') ?? require config_path('audit_readiness_additional_topics.php');
        $prompts = array_merge($profiles[$family] ?? [], $additional[$family] ?? []);
        $checks = [];
        foreach ($prompts as $index => $label) {
            $checks[] = [
                'standard_id'=>$id, 'standard'=>$name, 'clause'=>null,
                'topic_key'=>$family.':'.$index, 'label'=>$label, 'theme'=>'operations',
                'detailed'=>true, 'source'=>null, 'status'=>'pending', 'notes'=>'',
            ];
        }

        return $checks;
    }

    private function clauseChecks(string $framework, int $id, string $name): array
    {
        $catalog = config('audit_readiness', []);
        if (!isset($catalog[$framework])) {
            return [];
        }
        $clauses = array_replace($catalog['common'], $catalog[$framework]);
        uksort($clauses, 'strnatcmp');
        $checks = [];
        foreach ($clauses as $clause => [$theme, $label]) {
            $checks[] = [
                'standard_id' => $id, 'standard' => $name, 'clause' => (string) $clause,
                'label' => $label, 'theme' => $theme, 'detailed' => true,
                'source' => $clauses[$clause][2] ?? null, 'status' => 'pending', 'notes' => '',
            ];
        }

        return $checks;
    }

    private const REGISTER_EVIDENCE = [
        '6.1' => ['riskmanagement', 'risks', 'action_status', ['Active Risk', 'Action under review', 'Awaiting Periodic Review'], 'active enterprise risks'],
        '6.2' => ['objectives', 'objectives', 'status', ['Approved', 'Achieved', 'Not Achieved'], 'approved or evaluated objectives'],
        '8.4' => ['vendormanagement', 'vendor', 'evaluated_at', null, 'vendors with a recorded evaluation'],
        '9.3' => ['managementreview', 'management_review_schedules', 'status', ['Completed'], 'completed management reviews'],
    ];

    public function sourceLinks($availableModules): array
    {
        $links = [];
        if ($availableModules->has('contextmanagement')) {
            $links['4.1'] = ['url' => route('user.context.index'), 'label' => 'Context Issues register'];
            $links['4.2'] = ['url' => url('/user/context/interestparty'), 'label' => 'Interested Parties register'];
        }
        foreach (self::REGISTER_EVIDENCE as $clause => [$module]) {
            if ($availableModules->has($module)) {
                $links[$clause] = ['url' => $availableModules[$module]['url'], 'label' => $availableModules[$module]['name']];
            }
        }

        return $links;
    }

    public function systemAssessments(array $checks, bool $canSeeEvidence, array $evidence, array $sourceLinks = []): array
    {
        $results = [];
        $auditIds = collect($evidence)->flatten(1)->pluck('id')->unique();
        $canSeeFindings = $canSeeEvidence && Schema::hasColumns('issues', ['auditid', 'category', 'status', 'processstage']);
        $findings = collect();
        if ($canSeeFindings && $auditIds->isNotEmpty()) {
            $query = DB::table('issues')->where('category', 'Internal Audit')->whereIn('auditid', $auditIds);
            if (Schema::hasColumn('issues', 'is_deleted')) {
                $query->where(function ($active) {
                    $active->whereNull('is_deleted')->orWhere('is_deleted', false);
                });
            }
            if (Schema::hasColumn('issues', 'deleted_at')) {
                $query->whereNull('deleted_at');
            }
            if (Schema::hasColumn('issues', 'audit_archived_at')) {
                $query->whereNull('audit_archived_at');
            }
            if (Schema::hasColumn('issues', 'is_archived')) {
                $query->where(function ($active) {
                    $active->whereNull('is_archived')->orWhere('is_archived', false);
                });
            }
            $findings = $query->get(['auditid', 'status', 'processstage'])->groupBy('auditid');
        }

        $registers = $this->registerEvidence($checks, $sourceLinks);
        foreach ($checks as $index => $check) {
            $clause = $check['clause'] ?? $check['evidence_key'] ?? null;
            if (isset($registers[$clause])) {
                $results[$index] = $registers[$clause];
                continue;
            }
            $source = $check['source'] ?? null;
            $audits = collect($evidence[$check['standard']] ?? []);
            if (!$source) {
                $status = $this->evidenceRating('pending', 'Review available records and add manual evidence as needed.');
            } elseif (!$canSeeEvidence || ($source === 'findings' && !$canSeeFindings)) {
                $status = $this->evidenceRating('unavailable', 'The source register or its records are unavailable.');
            } elseif ($audits->isEmpty()) {
                $status = $this->evidenceRating('gap', 'No matching audits found in the cgbod sample.');
            } elseif ($source === 'audits') {
                $completed = $audits->filter(function ($audit) {
                    return AuditPresentation::auditCompleted($audit);
                })->count();
                $status = $completed > 0
                    ? $this->evidenceRating('partial', $completed.' completed audit(s) found. Verify programme coverage and follow-up.')
                    : $this->evidenceRating('gap', 'Matching audits are scheduled or in progress. Completion evidence was not found.');
            } else {
                $linked = $findings->only($audits->pluck('id')->all())->flatten(1);
                $open = $linked->reject(function ($finding) {
                    return in_array(strtolower((string) $finding->status), ['closed', 'closed after due'], true)
                        || in_array(strtolower((string) $finding->processstage), ['closed', 'accomplished', 'closed after due'], true);
                })->count();
                $status = $open > 0
                    ? $this->evidenceRating('gap', $open.' linked finding(s) are open. Check which apply to this scope.')
                    : ($linked->isEmpty()
                        ? $this->evidenceRating('pending', 'No linked findings found. Check for other corrective action evidence.')
                        : $this->evidenceRating('partial', 'All linked findings are closed. Verify effectiveness evidence.'));
            }
            $results[$index] = $status;
        }

        return $results;
    }

    public function gapModules(array $checks): array
    {
        $recommendations = [
            'context' => ['contextmanagement', 'documentmanagement', 'compliance'],
            'leadership' => ['documentmanagement'],
            'planning' => ['riskmanagement', 'objectives'],
            'support' => ['documentmanagement'],
            'operations' => ['documentmanagement', 'compliance'],
            'evaluation' => ['auditmanagement', 'objectives'],
            'improvement' => ['correctiveaction'],
        ];
        $modules = [];
        foreach ($checks as $check) {
            if (!in_array($check['status'], ['gap', 'partial'], true)) {
                continue;
            }
            // Older assessments stored the theme label without its key.
            $theme = $check['theme'] ?? array_search($check['label'], self::THEMES, true);
            foreach ($recommendations[$theme] ?? [] as $key) {
                $modules[$key] = config('my_board.modules.'.$key.'.0');
            }
        }

        return array_filter($modules);
    }

    private function registerEvidence(array $checks, array $links): array
    {
        $clauses = array_unique(array_map(function ($check) {
            return $check['clause'] ?? $check['evidence_key'] ?? '';
        }, $checks));
        $statuses = [];
        if (in_array('4.1', $clauses, true)) {
            if (!isset($links['4.1']) || !Schema::hasColumns('context_issues', ['title'])) {
                $statuses['4.1'] = $this->evidenceRating('unavailable', 'Context Issues register evidence is unavailable.');
            } else {
                $count = DB::table('context_issues')->whereRaw("TRIM(title) <> ''")->count();
                $statuses['4.1'] = $count
                    ? $this->evidenceRating('partial', $count.' context issue(s) recorded. Verify coverage and review dates.')
                    : $this->evidenceRating('gap', 'No context issues recorded.');
            }
        }
        if (in_array('4.2', $clauses, true)) {
            if (!isset($links['4.2']) || !Schema::hasColumns('context_parties', ['Cid', 'intr_party'])
                || !Schema::hasColumns('context_partiesreqs', ['Cid', 'reqip'])) {
                $statuses['4.2'] = $this->evidenceRating('unavailable', 'Interested Parties register evidence is unavailable.');
            } else {
                $parties = DB::table('context_parties')->whereRaw("TRIM(context_parties.intr_party) <> ''");
                $total = $parties->count();
                $withRequirements = (clone $parties)->whereExists(function ($requirements) {
                    $requirements->selectRaw('1')->from('context_partiesreqs')
                        ->whereColumn('context_partiesreqs.Cid', 'context_parties.Cid')
                        ->whereRaw("TRIM(context_partiesreqs.reqip) <> ''");
                })->count();
                $rating = $withRequirements === 0 ? 'gap' : ($withRequirements === $total ? 'ready' : 'partial');
                $statuses['4.2'] = $this->evidenceRating($rating, $total
                    ? $withRequirements.' of '.$total.' registered parties have requirements recorded.'
                    : 'No interested parties recorded.');
            }
        }

        foreach (self::REGISTER_EVIDENCE as $clause => [$module, $table, $column, $values, $label]) {
            if (!in_array($clause, $clauses, true)) {
                continue;
            }
            if (!isset($links[$clause]) || !Schema::hasColumns($table, [$column])) {
                $statuses[$clause] = $this->evidenceRating('unavailable', 'The source register or its records are unavailable.');
                continue;
            }

            $query = DB::table($table);
            if (Schema::hasColumn($table, 'deleted_at')) {
                $query->whereNull('deleted_at');
            }
            if (Schema::hasColumn($table, 'is_deleted')) {
                $query->where('is_deleted', false);
            }
            if ($values === null) {
                $query->whereNotNull($column);
            } else {
                $query->whereIn($column, $values);
            }
            $count = $query->count();
            $statuses[$clause] = $count
                ? $this->evidenceRating('partial', $count.' '.$label.' found. Confirm coverage for this assessment.')
                : $this->evidenceRating('gap', 'No '.$label.' found.');
        }

        return $statuses;
    }

    private function evidenceRating(string $rating, string $reason): array
    {
        $labels = [
            'ready' => 'Evidence complete', 'partial' => 'Partial evidence', 'gap' => 'Evidence gap',
            'pending' => 'Manual review needed', 'unavailable' => 'Evidence unavailable',
        ];

        return ['rating' => $rating, 'label' => $labels[$rating], 'reason' => $reason];
    }

    public function recentAuditEvidence(array $standardNames): array
    {
        if (!Schema::hasColumns('audit', ['id', 'aud_id', 'scope', 'date', 'status'])) {
            return [];
        }

        $query = DB::table('audit')->select('id', 'aud_id', 'scope', 'date', 'status');
        if (Schema::hasColumn('audit', 'completed')) {
            $query->addSelect('completed');
        }
        if (Schema::hasColumn('audit', 'archived')) {
            $query->where(function ($active) {
                $active->whereNull('archived')->orWhere('archived', '!=', 'YES');
            });
        }

        $evidence = array_fill_keys($standardNames, []);
        foreach ($query->orderByDesc('id')->limit(500)->get() as $audit) {
            $scopes = array_map('trim', explode(',', (string) $audit->scope));
            foreach (array_intersect($standardNames, $scopes) as $name) {
                if (count($evidence[$name]) < 5) {
                    $evidence[$name][] = $audit;
                }
            }
        }

        return $evidence;
    }
}
