<?php

namespace App\Services;

use App\Environment;
use App\Http\Controllers\AssessmentPhotoController;
use App\Ohs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AssessmentPriorityAnalysis
{
    public static function creationDate(string $table): string
    {
        $column = $table.'.created_at';
        $date = "CASE
            WHEN {$column} REGEXP '^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}' THEN LEFT({$column}, 10)
            WHEN {$column} REGEXP '^[0-9]{2}-[0-9]{2}-[1-9][0-9]{3}' THEN CONCAT(SUBSTRING({$column}, 7, 4), '-', SUBSTRING({$column}, 4, 2), '-', LEFT({$column}, 2))
            ELSE NULL END";
        return $table === 'environment' ? "COALESCE(($date), LEFT(environment.date, 10))" : "($date)";
    }

    public function summary(Request $request, bool $environmental, ?array $workflow = null): array
    {
        $filters = $request->validate([
            'opened_year' => 'nullable|integer|between:1900,9998',
            'department' => 'nullable|integer|exists:departments,id',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
        ]);
        $table = $environmental ? 'environment' : 'ohs';
        $key = $environmental ? 'Eid' : 'id';
        $itemTable = $environmental ? 'enviaspects' : 'ohsrisk';
        $ownerKey = $environmental ? 'Eid' : 'ohs_id';
        $status = $environmental ? 'status' : 'risk_status';
        $rating = $environmental ? 'HS' : 'category';
        $bands = $environmental ? ['HS', 'MS', 'NS'] : ['High', 'Medium', 'Low'];
        $parents = $environmental
            ? Environment::query()->whereIn("{$table}.{$status}", ['Review Pending', 'Reviewed', 'Approved', 'Approved Aspect', 'Rejected'])
            : Ohs::query();
        $parents = $parents->toBase();
        $departments = DB::table('departments')->orderBy('departmentname')->pluck('departmentname', 'id');
        if (!empty($filters['department'])) {
            $parents->where("{$table}.department", $filters['department']);
        }
        $created = self::creationDate($table);
        $years = (clone $parents)->whereRaw("$created IS NOT NULL")
            ->selectRaw("DISTINCT LEFT($created, 4) AS creation_year")->pluck('creation_year')->all();
        $parents = $this->filterCreation($parents, $created, $filters);

        $yearlyReview = AssessmentReviewTrend::summary($parents, $environmental, $created);
        $backlog = AssessmentBacklog::summary($parents, $environmental, $workflow, $request->user()->id ?? null);
        $ownerKeyOnUser = $environmental ? 'email' : 'employeeid';
        $assessor = $environmental ? 'useremail' : 'postedby';
        $joined = (clone $parents)->leftJoin($itemTable, "{$itemTable}.{$ownerKey}", '=', "{$table}.{$key}");
        $priorityItems = $this->priorityItems($joined, $environmental, $bands);
        $decisionStages = $environmental ? ['Review Pending', 'Reviewed', 'Rejected'] : ['Review Pending', 'Rejected'];
        $queue = (clone $parents)->whereIn("{$table}.{$status}", $decisionStages)
            ->select("{$table}.{$key} as id", "{$table}.activity", "{$table}.department", "{$table}.{$status} as stage")
            ->selectSub(\App\User::whereColumn("users.$ownerKeyOnUser", "$table.$assessor")->orderBy('users.id')->select('users.name')->limit(1), 'responsible')
            ->selectRaw("$created as created")->addSelect("$table.reviewed_at as recorded_review");
        if (\Illuminate\Support\Facades\Schema::hasTable('assessment_workflow_events')) {
            $queue->selectSub(DB::table('assessment_workflow_events as events')
                ->whereColumn('events.assessment_id', "$table.$key")
                ->whereColumn('events.outcome', "$table.$status")
                ->where('events.module', $environmental ? 'aspects' : 'ohs')
                ->whereIn('events.stage', ['initial', 'approval', 'periodic', 'resubmit'])
                ->selectRaw('MAX(events.occurred_at)'), 'stage_entered_at');
        }
        $queue = $queue->orderByRaw("CASE WHEN $created IS NULL THEN 1 ELSE 0 END")
            ->orderBy('created')->orderBy("{$table}.{$key}")->limit(8)->get();

        $profile = $environmental ? $this->aspectProfile($joined) : $this->riskProfile($joined);
        $metrics = "COUNT(DISTINCT CASE WHEN {$table}.{$status} = ? THEN {$table}.{$key} END) AS pending,
            COUNT(DISTINCT {$table}.{$key}) AS assessments,
            COUNT({$itemTable}.{$ownerKey}) AS item_count,
            COUNT(DISTINCT CASE WHEN {$table}.{$status} = 'Reviewed' THEN {$table}.{$key} END) AS reviewed,
            COUNT(DISTINCT CASE WHEN {$table}.{$status} = 'Rejected' THEN {$table}.{$key} END) AS returned,
            SUM(CASE WHEN {$itemTable}.{$ownerKey} IS NOT NULL AND ({$itemTable}.{$rating} IS NULL OR {$itemTable}.{$rating} NOT IN (?, ?, ?)) THEN 1 ELSE 0 END) AS unrated,
            SUM(CASE WHEN {$itemTable}.{$rating} = ? THEN 1 ELSE 0 END) AS high_count,
            SUM(CASE WHEN {$itemTable}.{$rating} = ? THEN 1 ELSE 0 END) AS medium_count,
            SUM(CASE WHEN {$itemTable}.{$rating} = ? THEN 1 ELSE 0 END) AS low_count";
        $query = (clone $joined)
            ->selectRaw($metrics, array_merge(['Review Pending'], $bands, $bands));

        $totals = (clone $query)->first();
        $archivedTotals = null;
        if ($workflow['archive'] ?? false) {
            $archived = $environmental ? Environment::query()->where("{$table}.{$status}", 'Archived') : Ohs::onlyTrashed();
            $archived = $this->filterCreation($archived->toBase(), $created, $filters);
            if (!empty($filters['department'])) {
                $archived->where("{$table}.department", $filters['department']);
            }
            $archivedTotals = $archived->leftJoin($itemTable, "{$itemTable}.{$ownerKey}", '=', "{$table}.{$key}")
                ->selectRaw($metrics, array_merge(['Review Pending'], $bands, $bands))->first();
        }
        $ratingRows = [];
        foreach ([
            'item_count' => $environmental ? 'All aspects' : 'All risks',
            'high_count' => 'High',
            'medium_count' => 'Medium',
            'low_count' => $environmental ? 'No significance' : 'Low',
            'unrated' => 'Unrated',
        ] as $field => $label) {
            $active = (int) $totals->$field;
            $archived = (int) ($archivedTotals->$field ?? 0);
            $ratingRows[$field] = [$label, $active + $archived, $active, $archived];
        }
        $concentration = (clone $query)->groupBy("{$table}.department")
            ->selectRaw("{$table}.department AS department")
            ->orderByDesc('high_count')->orderByDesc('pending')->orderBy("{$table}.department")->get();
        $datedAssessments = (clone $parents)->whereRaw("$created IS NOT NULL")
            ->select("$table.$key", "$table.$status")
            ->selectRaw("LEFT($created, 7) AS analysis_period");
        $monthly = DB::query()->fromSub($datedAssessments, $table)
            ->leftJoin($itemTable, "$itemTable.$ownerKey", '=', "$table.$key")
            ->selectRaw($metrics, array_merge(['Review Pending'], $bands, $bands))
            ->addSelect("$table.analysis_period as period")
            ->groupBy("$table.analysis_period")
            ->orderByDesc('period')->limit(12)->get()->reverse()->values();

        $decisions = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('assessment_workflow_events')) {
            $events = DB::table('assessment_workflow_events as events')->join($table, "$table.$key", '=', 'events.assessment_id')
                ->where('events.module', $environmental ? 'aspects' : 'ohs')
                ->whereIn('events.stage', ['initial', 'periodic', 'approval', 'archive']);
            if (!empty($filters['department'])) {
                $events->where("$table.department", $filters['department']);
            }
            $decisions = DB::query()->fromSub($events->select('events.stage', 'events.outcome')
                ->selectRaw('LEFT(events.occurred_at, 7) as period'), 'decisions')
                ->select('period')->selectRaw(
                    "SUM(CASE WHEN outcome = 'Reviewed' THEN 1 ELSE 0 END) AS reviewed,
                     SUM(CASE WHEN outcome = 'Approved Aspect' THEN 1 ELSE 0 END) AS approved,
                     SUM(CASE WHEN outcome = 'Rejected' THEN 1 ELSE 0 END) AS returned,
                     SUM(CASE WHEN outcome = 'Archived' THEN 1 ELSE 0 END) AS archived"
                )->groupBy('period')->orderByDesc('period')->limit(12)->get()->reverse()->values();
        }

        return compact('filters', 'departments', 'concentration', 'monthly', 'totals', 'profile', 'queue', 'decisions', 'years', 'backlog', 'ratingRows', 'yearlyReview', 'priorityItems') + ['showArchivedRatings' => $archivedTotals !== null];
    }

    private function priorityItems($joined, bool $environmental, array $bands)
    {
        $parent = $environmental ? 'environment' : 'ohs';
        $item = $environmental ? 'enviaspects' : 'ohsrisk';
        $owner = $environmental ? 'Eid' : 'ohs_id';
        $id = $environmental ? 'slno' : 'id';
        $subject = $environmental ? 'enviaspects' : 'hazards';
        $rating = $environmental ? 'HS' : 'category';
        $score = $environmental ? 'total' : 'RR';
        $module = $environmental ? 'aspect' : 'risk';

        $query = (clone $joined)->whereIn("$item.$rating", $bands)
            ->select("$item.$id as item_id", "$item.$owner as assessment_id", "$item.$subject as subject",
                "$item.$rating as rating", "$parent.department", "$parent.activity")
            ->orderByRaw("CASE $item.$rating WHEN ? THEN 0 WHEN ? THEN 1 WHEN ? THEN 2 ELSE 3 END", $bands)
            ->orderByRaw("($item.$score + 0) DESC")
            ->orderBy("$item.$id")->limit(6);
        if (\Illuminate\Support\Facades\Schema::hasColumn($item, 'standard_visual')) {
            $query->addSelect("$item.standard_visual");
        }
        $items = $query->get();
        $illustrations = app(AssessmentIllustrations::class);
        $disk = Storage::disk('local');
        foreach ($items as $entry) {
            $ids = [$module, $entry->assessment_id, $entry->item_id];
            $entry->photo_url = $disk->exists(AssessmentPhotoController::path(...$ids))
                ? route('assessment.photo.show', $ids) : null;
            $entry->illustration = $entry->photo_url ? null
                : $illustrations->forGallery($module, $entry->standard_visual ?? null, $entry->subject);
        }

        return $items;
    }

    private function filterCreation($query, string $created, array $filters)
    {
        if (!empty($filters['opened_year'])) {
            $query->whereRaw("LEFT($created, 4) = ?", [$filters['opened_year']]);
        }
        foreach (['from' => '>=', 'to' => '<='] as $bound => $operator) {
            if (!empty($filters[$bound])) {
                $query->whereRaw("$created $operator ?", [$filters[$bound]]);
            }
        }

        return $query;
    }

    public function overviewReport(array $analysis, bool $environmental): array
    {
        $filters = $analysis['filters'];
        $totals = $analysis['totals'];
        $department = $analysis['departments'][$filters['department'] ?? 0] ?? 'All departments';
        $departmentName = function ($row) use ($analysis) {
            return $analysis['departments'][$row->department] ?? 'Unassigned';
        };

        $highLabel = $environmental ? 'High significance' : 'High residual risk';
        $profile = $analysis['profile'];
        $profileSections = [];
        if ($environmental) {
            $profileSections[] = [
                'title' => 'Significance by emergency classification',
                'headings' => ['Classification', 'High', 'Medium', 'No significance', 'Unrated'],
                'rows' => collect($profile['counts'])->map(function ($counts, $label) {
                    return [$label, $counts['HS'] ?? 0, $counts['MS'] ?? 0, $counts['NS'] ?? 0, $counts['unrated'] ?? 0];
                })->values()->all(),
            ];
        } else {
            $paired = $profile['paired'];
            $profileSections[] = [
                'title' => 'Original vs. residual risk',
                'headings' => ['Paired scores', 'Lower', 'Unchanged', 'Higher', 'Average original', 'Average residual'],
                'rows' => [[(int) $paired->pairs, (int) $paired->reduced, (int) $paired->unchanged, (int) $paired->increased,
                    $paired->pairs ? number_format($paired->original_mean, 1) : '—',
                    $paired->pairs ? number_format($paired->residual_mean, 1) : '—']],
            ];
            foreach ($profile['matrices'] as $kind => $cells) {
                $profileSections[] = [
                    'title' => ucfirst($kind).' risk matrix',
                    'headings' => ['Likelihood / Severity', 1, 2, 3, 4],
                    'rows' => array_map(function ($likelihood) use ($cells) {
                        return array_merge([$likelihood], array_map(function ($severity) use ($cells, $likelihood) {
                            return $cells[$likelihood][$severity] ?? 0;
                        }, range(1, 4)));
                    }, range(4, 1)),
                ];
            }
        }

        return [
            'title' => $environmental ? 'Environmental Aspects Overview' : 'Health & Safety Risk Overview',
            'subtitle' => $department,
            'landscape' => true,
            'facts' => array_merge([
                'Backlog creation year' => $filters['opened_year'] ?? 'All years',
                'Created from' => $filters['from'] ?? 'Any date',
                'Created through' => $filters['to'] ?? 'Any date',
                'Assessments' => (int) $totals->assessments,
                $highLabel => (int) $totals->high_count,
                'Pending review' => (int) $totals->pending,
                'Changes requested' => (int) $totals->returned,
            ], $environmental ? ['Awaiting approval' => (int) $totals->reviewed] : []),
            'sections' => [
                [
                    'title' => 'Assessments needing attention',
                    'headings' => ['Activity', 'Department', 'Created', 'Workflow stage'],
                    'rows' => $analysis['queue']->map(function ($entry) use ($departmentName, $environmental) {
                        return [$entry->activity, $departmentName($entry), $entry->created,
                            $environmental && $entry->stage === 'Reviewed' ? 'Awaiting approval' : $entry->stage];
                    })->all(),
                ],
                ...(!empty($analysis['ratingRows']) ? [[
                    'title' => $environmental ? 'Aspect totals by significance' : 'Risk totals by rating',
                    'headings' => array_slice([$environmental ? 'Significance' : 'Rating', 'Total', 'Active', 'Archived'], 0, $analysis['showArchivedRatings'] ? 4 : 2),
                    'rows' => array_values(array_map(fn ($row) => $analysis['showArchivedRatings'] ? $row : array_slice($row, 0, 2), $analysis['ratingRows'])),
                ]] : []),
                ...$profileSections,
                [
                    'title' => 'Priority by department',
                    'headings' => ['Department', $highLabel, 'Pending review', 'Changes requested'],
                    'rows' => $analysis['concentration']->map(function ($entry) use ($departmentName) {
                        return [$departmentName($entry), $entry->high_count, $entry->pending, $entry->returned];
                    })->all(),
                ],
                [
                    'title' => 'Decisions by month',
                    'text' => 'Grouped by decision date. The department filter applies to this section.',
                    'headings' => $environmental ? ['Month', 'Reviewed', 'Approved', 'Returned', 'Archived'] : ['Month', 'Reviewed', 'Returned', 'Archived'],
                    'rows' => $analysis['decisions']->map(function ($entry) use ($environmental) {
                        return $environmental
                            ? [$entry->period, $entry->reviewed, $entry->approved, $entry->returned, $entry->archived]
                            : [$entry->period, $entry->reviewed, $entry->returned, $entry->archived];
                    })->all(),
                ],
                [
                    'title' => 'Assessments by month created',
                    'headings' => ['Month', 'Assessments', $highLabel, 'Pending review'],
                    'rows' => $analysis['monthly']->map(function ($entry) {
                        return [$entry->period, $entry->assessments, $entry->high_count, $entry->pending];
                    })->all(),
                ],
            ],
        ];
    }

    private function riskProfile($joined): array
    {
        $items = (clone $joined)->whereNotNull('ohsrisk.id');
        $paired = (clone $items)->whereBetween('ohsrisk.OrR', [1, 16])->whereBetween('ohsrisk.RR', [1, 16])
            ->selectRaw('COUNT(*) AS pairs,
                SUM(CASE WHEN ohsrisk.RR < ohsrisk.OrR THEN 1 ELSE 0 END) AS reduced,
                SUM(CASE WHEN ohsrisk.RR = ohsrisk.OrR THEN 1 ELSE 0 END) AS unchanged,
                SUM(CASE WHEN ohsrisk.RR > ohsrisk.OrR THEN 1 ELSE 0 END) AS increased,
                AVG(ohsrisk.OrR) AS original_mean, AVG(ohsrisk.RR) AS residual_mean')->first();

        $matrices = [];
        foreach (['original' => ['OrS', 'OrL'], 'residual' => ['RS', 'RL']] as $kind => [$severity, $likelihood]) {
            $cells = (clone $items)->whereIn("ohsrisk.$severity", [1, 2, 3, 4])->whereIn("ohsrisk.$likelihood", [1, 2, 3, 4])
                ->groupBy("ohsrisk.$severity", "ohsrisk.$likelihood")
                ->selectRaw("ohsrisk.$severity AS severity, ohsrisk.$likelihood AS likelihood, COUNT(*) AS items")
                ->get();
            $matrices[$kind] = $cells->groupBy('likelihood')->map(function ($row) {
                return $row->pluck('items', 'severity')->all();
            })->all();
        }

        return compact('paired', 'matrices');
    }

    private function aspectProfile($joined): array
    {
        $items = (clone $joined)->whereNotNull('enviaspects.slno');
        $matrix = $items->groupBy('enviaspects.ER', 'enviaspects.HS')
            ->selectRaw('enviaspects.ER AS classification, enviaspects.HS AS significance, COUNT(*) AS items')->get();
        $counts = ['Emergency' => [], 'Non Emergency' => [], 'Unclassified' => []];
        foreach ($matrix as $cell) {
            $classification = in_array($cell->classification, ['Emergency', 'Non Emergency'], true) ? $cell->classification : 'Unclassified';
            $significance = in_array($cell->significance, ['HS', 'MS', 'NS'], true) ? $cell->significance : 'unrated';
            $counts[$classification][$significance] = ($counts[$classification][$significance] ?? 0) + (int) $cell->items;
        }
        $drivers = (clone $joined)->whereNotNull('enviaspects.slno')->selectRaw(
            "SUM(CASE WHEN enviaspects.C = 2 THEN 1 ELSE 0 END) AS regulatory_weight_two,
             SUM(CASE WHEN enviaspects.C = 2 AND enviaspects.HS = 'HS' THEN 1 ELSE 0 END) AS high_regulatory,
             SUM(CASE WHEN enviaspects.total IS NULL OR enviaspects.total <= 0 THEN 1 ELSE 0 END) AS missing_score"
        )->first();

        return compact('counts', 'drivers');
    }
}
