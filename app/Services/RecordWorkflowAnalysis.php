<?php

namespace App\Services;

use App\Complaint;
use App\Corrective;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RecordWorkflowAnalysis
{
    public const REVIEW_STAGES = ['Entry Under Review', 'Actions Proposed- Review Awaiting'];
    public function show(Request $request, string $module)
    {
        $complaint = $module === 'complaint';
        $safety = in_array($module, ['hseobservation', 'nearmiss'], true) ? new SafetyOverview($module) : null;
        $flag = $safety ? ($safety->observation ? 'hse' : 'nearmiss') : ($complaint ? 'complaintmanagement' : 'correctiveaction');
        $model = DB::table('modenadisable')->first();
        $permissions = app(ModuleWorkflowAccess::class);
        $user = $request->user();
        abort_unless(($model->$flag ?? 0) == 1, 403);
        if ($safety) {
            abort_unless($permissions->permission($flag.'-analysis-page'), 403);
        } else {
            abort_unless($permissions->permission($complaint ? 'complaint-all-pages' : 'corrective-analysis-page')
                || ($complaint ? \App\Complaintreviewer::query() : \App\Issuereviewer::query())->where('email', $user->email)->exists(), 403);
        }
        $yearRule = $complaint ? [] : ['opened_year' => 'nullable|integer|between:1900,9998'];
        $filters = $request->validate($yearRule + [
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'department' => 'nullable|integer|min:1',
            'export' => $complaint ? 'nullable|in:pdf,excel' : 'nullable|in:pdf,excel,word',
            'charts' => 'nullable|array|max:9',
            'charts.*' => 'string|distinct|in:trend,closure,overdue,stage,department,severity,category,aging,median',
            'trend_view' => 'nullable|in:monthly,yearly',
            'department_view' => 'nullable|in:overdue,open',
            'review_question' => 'nullable|string|max:1000',
            'type_order' => ($complaint || $safety) ? 'nullable' : 'nullable|integer|min:1|exists:types,order',
        ]);
        $reporterPeriod = $module === 'nearmiss'
            ? ($request->validate(['reporter_period' => 'nullable|in:year,30,90,all'])['reporter_period'] ?? 'year')
            : null;
        $export = $filters['export'] ?? null;
        $selectedCharts = $filters['charts'] ?? [];
        $trendView = $filters['trend_view'] ?? null;
        $departmentView = $filters['department_view'] ?? 'overdue';
        $question = $request->isMethod('post') ? trim($filters['review_question'] ?? '') : null;
        unset($filters['export'], $filters['charts'], $filters['review_question'], $filters['trend_view'], $filters['department_view']);
        if ($complaint || $safety) unset($filters['type_order']);
        $filters = array_filter($filters);
        $openedYear = (int) ($filters['opened_year'] ?? 0);
        $department = $safety ? 'department' : ($complaint ? 'dept' : 'correction_department');
        $stage = $complaint ? 'status' : 'processstage';
        $due = $safety ? $safety->dueField : ($complaint ? 'tardate' : 'correction_target_date');
        $fields = ['id', 'status', 'created_at', $stage, $department, $due];
        if (!$complaint) {
            $fields = array_merge($fields, ['type', 'closed', 'issueid', 'title', 'postedby', 'responsibility']);
            $fields = array_merge($fields, !$safety ? ['category', 'correction_responsibility'] : (
                $safety->observation ? ['category', 'category_id', 'postdate', 'impl_status'] : ['area_id', 'area', 'impl_status', 'reviewauthority', 'closureauthority']
            ));
        }
        $departments = DB::table('departments')->orderBy('departmentname')->pluck('departmentname', 'id');
        $query = $safety ? $safety->query() : ($complaint ? Complaint::query() : Corrective::query());
        if (Schema::hasColumn($query->getModel()->getTable(), 'closure_evidence')) {
            $fields[] = 'closure_evidence';
        }
        $query->select(array_unique($fields));
        if (!$complaint && !$safety) {
            $query->with('cat:id,categoryname');
        }
        $scopeFilters = $complaint ? $filters : array_diff_key($filters, array_flip(['from', 'to']));
        if ($safety && !empty($scopeFilters['department'])) {
            $id = (int) $scopeFilters['department'];
            $query->whereIn($department, $safety->departmentValues($id, $departments[$id] ?? null));
        } else {
            $this->applyFilters($query, array_diff_key($scopeFilters, ['opened_year' => true]), $department);
        }
        $today = today('Asia/Riyadh')->toDateString();
        $periodTo = $filters['to'] ?? max($today, $filters['from'] ?? $today);
        $reportStart = Carbon::parse($periodTo);
        $periodFrom = $filters['from'] ?? ($complaint ? $reportStart->startOfMonth()->subMonths(11) : $reportStart->startOfYear())->toDateString();
        $reportEnd = Carbon::parse($periodTo);
        $yearly = !$complaint && ($trendView === 'yearly'
            || ($trendView === null && (int) abs(Carbon::parse($periodFrom)->startOfMonth()->diffInMonths($reportEnd->copy()->startOfMonth())) > 23));
        $yearlyTrend = [];
        $annualStart = $reportEnd->copy()->startOfYear()->subYears(4)->toDateString();
        $priorStart = $reportEnd->copy()->startOfYear()->subYear()->toDateString();
        $priorEnd = $reportEnd->copy()->subYearNoOverflow()->toDateString();
        $priorYtd = ['Opened' => 0, 'Closed' => 0];
        $aging = ['1–30 days' => 0, '31–60 days' => 0, '61–90 days' => 0, '91+ days' => 0];
        $todayDate = Carbon::parse($today);
        $closureWindowStart = $todayDate->copy()->subYearNoOverflow()->addDay()->toDateString();
        $closedLast12Months = 0;
        $backlogYears = [];
        $metrics = array_fill_keys(['Open', 'Overdue', 'Awaiting closure', 'Follow-up', 'Closed', 'Closed with evidence'], 0);
        $stages = $byDepartment = $intake = $awaitingByDepartment = $yearlyIntake = $monthlyClosure = $openByType = $totalByType = [];
        $typeLabels = $safety ? $safety->typeLabels() : (!$complaint ? DB::table('types')->pluck('name', 'order') : collect());
        $reviewStages = $safety ? SafetyOverview::REVIEW_STAGES : self::REVIEW_STAGES;
        $personal = array_fill_keys(array_merge(['total'], SafetyOverview::GROUPS), 0);
        if (!$complaint) {
            $metrics['Awaiting actions'] = 0;
            $metrics['In review'] = 0;
        }
        $attention = $openStages = [];
        $completedOnTime = $closedWithDates = $openWithoutTargetDate = 0;
        $closureDays = [];
        $closureEvidence = ['With evidence' => 0, 'Without evidence' => 0];
        $openTypeCounts = array_fill_keys($typeLabels->sortKeys()->all(), 0);
        $openTypeCounts['Unassessed'] = 0;
        $openCategoryCounts = $overdueCategoryCounts = $overdueTypeCounts = [];
        $query->chunkById(500, function ($records) use (&$metrics, &$stages, &$byDepartment, &$intake, &$closureEvidence, &$awaitingByDepartment, &$yearlyIntake, &$monthlyClosure, &$openByType, &$openTypeCounts, &$openCategoryCounts, &$overdueCategoryCounts, &$overdueTypeCounts, &$totalByType, &$attention, &$openStages, &$completedOnTime, &$closedWithDates, &$openWithoutTargetDate, &$closureDays, &$closedLast12Months, &$backlogYears, $typeLabels, $complaint, $departments, $stage, $department, $due, $today, $openedYear, $periodFrom, $periodTo, $annualStart, $priorStart, $priorEnd, &$yearlyTrend, &$priorYtd, &$aging, $todayDate, $closureWindowStart, $safety, $reviewStages, $user, &$personal) {
            foreach ($records as $record) {
                $closed = in_array(strtolower(trim((string) $record->status)), ['closed', 'closed after due'], true);
                $closedDate = $safety ? SafetyOverview::date($record->closed) : ($complaint ? null : $this->dateOnly($record->closed));
                $closedInPeriod = $closed && ($complaint || ($closedDate && $closedDate >= $periodFrom && $closedDate <= $periodTo));
                $createdAt = $this->dateOnly($record->getRawOriginal('created_at'));
                if (!$complaint && $createdAt) {
                    $backlogYears[(int) substr($createdAt, 0, 4)] = true;
                }
                $matchesOpenedYear = !$openedYear || (int) substr((string) $createdAt, 0, 4) === $openedYear;
                $created = $safety
                    ? (SafetyOverview::date($record->postdate) ?? $createdAt)
                    : $createdAt;
                if (!$complaint) {
                    foreach (['Opened' => $created, 'Closed' => $closed ? $closedDate : null] as $event => $date) {
                        if ($date && $date >= $annualStart && $date <= $periodTo) {
                            $year = substr($date, 0, 4);
                            $yearlyTrend[$year][$event] = ($yearlyTrend[$year][$event] ?? 0) + 1;
                            if ($date >= $priorStart && $date <= $priorEnd) {
                                $priorYtd[$event]++;
                            }
                        }
                    }
                }
                if ($created && ($complaint || ($created >= $periodFrom && $created <= $periodTo))) {
                    $month = substr($created, 0, 7);
                    if (preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/', $month)) {
                        $intake[$month] = ($intake[$month] ?? 0) + 1;
                        $year = substr($month, 0, 4);
                        $yearlyIntake[$year] = ($yearlyIntake[$year] ?? 0) + 1;
                    }
                }
                if (!$matchesOpenedYear && !$closed) {
                    continue;
                }
                if ($matchesOpenedYear && $closed && $closedDate && $closedDate >= $closureWindowStart && $closedDate <= $today) {
                    $closedLast12Months++;
                }
                $phase = $record->$stage ?: 'Unspecified';
                $departmentValue = trim((string) $record->$department);
                $name = $departments[$departmentValue] ?? ($safety && $departmentValue !== '' && !is_numeric($departmentValue)
                    ? $departmentValue : 'Unassigned or other');
                $stages[$phase] = ($stages[$phase] ?? 0) + 1;
                $byDepartment[$name] = $byDepartment[$name] ?? ['Open' => 0, 'Overdue' => 0, 'Closed' => 0];
                if (!$closed || $closedInPeriod) {
                    $metrics[$closed ? 'Closed' : 'Open']++;
                    $byDepartment[$name][$closed ? 'Closed' : 'Open']++;
                }
                if (!$complaint) {
                    $type = $typeLabels[$record->type] ?? 'Unassessed';
                    $group = $type.' · '.$name;
                    $totalByType[$group] = ($totalByType[$group] ?? 0) + 1;
                    if (!$closed) {
                        $openByType[$group] = ($openByType[$group] ?? 0) + 1;
                        $openTypeCounts[$type]++;
                        if ($safety) {
                            $category = $safety->categoryLabel($record);
                        } else {
                            $category = trim((string) ($record->cat->categoryname ?? ''));
                            $legacyCategory = is_numeric($record->category) ? '' : trim((string) $record->category);
                            $category = $category !== '' ? $category : ($legacyCategory !== '' ? $legacyCategory : 'Not recorded');
                        }
                        $openCategoryCounts[$category] = ($openCategoryCounts[$category] ?? 0) + 1;
                    }
                    if (!$closed && $phase === 'Awaiting actions') {
                        $metrics['Awaiting actions']++;
                        $awaitingByDepartment[$name] = ($awaitingByDepartment[$name] ?? 0) + 1;
                    }
                    if ($closedInPeriod) {
                        $month = substr($closedDate, 0, 7);
                        $monthlyClosure[$month] = ($monthlyClosure[$month] ?? 0) + 1;
                    }
                }
                if (!$safety && $phase === 'Actions Completed' && !$closed) $metrics['Awaiting closure']++;
                if ($phase === 'Need More Action' && !$closed) $metrics['Follow-up']++;
                if ($closedInPeriod) {
                    $hasEvidence = !empty($record->closure_evidence);
                    $closureEvidence[$hasEvidence ? 'With evidence' : 'Without evidence']++;
                    if ($hasEvidence) $metrics['Closed with evidence']++;
                }
                $deadline = $safety ? SafetyOverview::date($record->$due) : $this->dateOnly($record->$due);
                if ($complaint && !$deadline && $record->$due && substr((string) $record->$due, 0, 4) !== '0000') {
                    try {
                        $deadline = Carbon::parse($record->$due)->toDateString();
                    } catch (\InvalidArgumentException $exception) {
                        // Unparseable legacy dates do not count as overdue.
                    }
                }
                if (!$complaint && !$closed && !$deadline) {
                    $openWithoutTargetDate++;
                }
                if (!$closed && $deadline && $deadline < $today) {
                    $metrics['Overdue']++;
                    $byDepartment[$name]['Overdue']++;
                    if (!$complaint) {
                        $daysOverdue = (int) abs(Carbon::parse($deadline)->diffInDays($todayDate));
                        $bucket = $daysOverdue <= 30 ? '1–30 days' : ($daysOverdue <= 60 ? '31–60 days' : ($daysOverdue <= 90 ? '61–90 days' : '91+ days'));
                        $aging[$bucket]++;
                        $overdueTypeCounts[$type] = ($overdueTypeCounts[$type] ?? 0) + 1;
                        $overdueCategoryCounts[$category] = ($overdueCategoryCounts[$category] ?? 0) + 1;
                    }
                }
                if ($complaint) continue;

                if ($closed) {
                    if ($closedInPeriod && $created && $created <= $closedDate) {
                        $closureDays[] = (int) abs(Carbon::parse($created)->diffInDays(Carbon::parse($closedDate)));
                    }
                    if ($closedInPeriod && $deadline) {
                        $closedWithDates++;
                        if ($closedDate <= $deadline) $completedOnTime++;
                    }
                    continue;
                }

                $groups = $safety ? $safety->groups($record, $deadline, $today) : [];
                if ($safety) {
                    $stageLabel = $safety->stageLabel($record);
                    if (in_array('closure', $groups, true)) $metrics['Awaiting closure']++;
                    if ($record->responsibility === $user->email && in_array($phase, SafetyOverview::PERSONAL_STAGES, true)) {
                        $personal['total']++;
                        foreach ($groups as $group) $personal[$group]++;
                    }
                } else {
                    [$stageLabel] = \App\Helpers\CorrectiveStageLabel::badge($record->processstage, $record->status, null, $deadline);
                }
                $openStages[$stageLabel] = ($openStages[$stageLabel] ?? 0) + 1;
                if (in_array($phase, $reviewStages, true)) $metrics['In review']++;
                if ($deadline || in_array($phase, array_merge($reviewStages, ['Actions Completed', 'Need More Action']), true)
                    || in_array('closure', $groups, true)) {
                    $attention[] = ['record' => $record, 'deadline' => $deadline];
                    usort($attention, function ($left, $right) {
                        return strcmp($left['deadline'] ?? '9999-12-31', $right['deadline'] ?? '9999-12-31')
                            ?: $right['record']->id <=> $left['record']->id;
                    });
                    if (count($attention) > 6) array_pop($attention);
                }
            }
        });
        arsort($stages);
        ksort($byDepartment);

        ksort($intake);
        if ($complaint) $intake = array_slice($intake, -12, null, true);
        $openByDepartment = $overdueByDepartment = [];
        foreach ($byDepartment as $name => $counts) {
            if ($counts['Open']) $openByDepartment[$name] = $counts['Open'];
            if ($counts['Overdue']) $overdueByDepartment[$name] = $counts['Overdue'];
        }
        arsort($openByDepartment);
        arsort($overdueByDepartment);

        $extraCharts = $metricLinks = $exportTables = [];
        $exportScope = '';
        if (!$complaint) {
            ksort($yearlyIntake);
            ksort($monthlyClosure);
            arsort($awaitingByDepartment);
            arsort($openByType);
            arsort($totalByType);
            $extraCharts = [
                'awaiting-department' => ['Awaiting actions by department', $awaitingByDepartment],
                'open-type' => ['Open NCRs by type and department', $openByType],
                'total-type' => ['All NCRs by type and department', $totalByType],
                'yearly-intake' => ['Yearly intake', $yearlyIntake],
                'monthly-closure' => ['Monthly closures in period', $monthlyClosure],
            ];
            foreach (['Open' => 'open', 'Overdue' => 'overdue', 'In review' => 'in-review', 'Awaiting actions' => 'awaiting', 'Awaiting closure' => 'awaiting-closure', 'Closed' => 'closed'] as $label => $scope) {
                if ($scope === 'closed') continue;
                $metricLinks[$label] = $safety
                    ? route($module.'.index', array_intersect_key($scopeFilters, ['department' => true, 'opened_year' => true]) + ['overview_scope' => $scope])
                    : route('corrective.viewlist', $scopeFilters + ['analysis_scope' => $scope]);
            }
        } else {
            foreach (['Open' => 'open', 'Overdue' => 'overdue', 'Awaiting closure' => 'awaiting-closure'] as $label => $scope) {
                $metricLinks[$label] = route('user.compliancemgmt', $filters + ['analysis_scope' => $scope]);
            }
            ksort($yearlyIntake);
            $extraCharts = ['yearly-intake' => ['Yearly intake', $yearlyIntake]];
        }

        $medianClosureDays = collect($closureDays)->median();
        $closureSampleSize = count($closureDays);
        $overview = [];
        if (!$complaint) {
            arsort($openStages);
            arsort($openCategoryCounts);
            $monthly = $monthlyLabels = $annual = $annualLabels = [];
            $partialYear = !$reportEnd->isSameDay($reportEnd->copy()->endOfYear());
            for ($year = (int) substr($annualStart, 0, 4); $year <= $reportEnd->year; $year++) {
                $annual[$year] = ($yearlyTrend[$year] ?? []) + ['Opened' => 0, 'Closed' => 0];
                $annualLabels[$year] = (string) $year . ($year === $reportEnd->year && $partialYear ? ' YTD' : '');
            }
            if ($intake || $monthlyClosure) {
                $start = Carbon::parse($periodFrom)->startOfMonth();
                $end = $reportEnd->copy()->startOfMonth();
                for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addMonth()) {
                    $key = $cursor->format('Y-m');
                    $monthly[$key] = ['Opened' => 0, 'Closed' => 0];
                    $monthlyLabels[$key] = $cursor->format('M Y');
                }
                foreach (['Opened' => $intake, 'Closed' => $monthlyClosure] as $event => $counts) {
                    foreach ($counts as $month => $count) {
                        $monthly[$month][$event] = $count;
                    }
                }
            }
            $trends = [
                'monthly' => ['counts' => $monthly, 'labels' => $monthlyLabels, 'type' => 'line'],
                'yearly' => ['counts' => $annual, 'labels' => $annualLabels, 'type' => 'bar'],
            ];
            $overview = [
                'attention' => ($export || $question !== null) ? [] : $this->attentionRows($attention, $user, $today, $safety),
                'stages' => $openStages,
                'openTypeCounts' => $openTypeCounts,
                'openCategoryCounts' => $openCategoryCounts,
                'overdueTypeCounts' => $overdueTypeCounts,
                'overdueCategoryCounts' => $overdueCategoryCounts,
                'trends' => $trends,
                'trendView' => $yearly ? 'yearly' : 'monthly',
                'periods' => OverviewPeriods::labels(Carbon::parse($periodFrom), $reportEnd, $todayDate),
                'priorYtd' => $partialYear ? $priorYtd : null,
                'priorYtdEnd' => Carbon::parse($priorEnd)->format('d M Y'),
                'aging' => $aging,
                'openWithoutTargetDate' => $openWithoutTargetDate,
                'closedLast12Months' => $closedLast12Months,
                'backlogYears' => array_keys($backlogYears),
                'medianClosureDays' => $medianClosureDays,
                'closureSampleSize' => $closureSampleSize,
                'onTime' => $completedOnTime,
                'periodFrom' => $periodFrom,
                'periodTo' => $periodTo,
                'closedWithDates' => $closedWithDates,
            ];
        }
        $recordSingular = $safety ? $safety->record : 'NCR';
        $recordPlural = $safety ? $safety->records : 'NCRs';
        $categoryDimension = $safety ? $safety->category : 'category';
        $overviewName = $safety ? $safety->name.' Overview' : 'Corrective Overview';
        $exportSlug = $safety ? ($safety->observation ? 'hse-observation-overview' : 'near-miss-overview') : 'corrective-overview';
        $reportTitle = $safety ? $overviewName : ($complaint ? 'Customer complaint analysis' : 'NCR and corrective action analysis');
        $reportFilename = $safety ? $exportSlug.'.pdf' : ($complaint ? 'customer-complaint-analysis.pdf' : 'ncr-and-corrective-action-analysis.pdf');
        $exportTables = [
            ['Assessment totals', $metrics], ['Workflow stages', $stages],
            ['Monthly intake', $intake], ['Closure evidence', $closureEvidence],
            ['Open work by department', $openByDepartment], ['Overdue work by department', $overdueByDepartment],
        ];
        $exportTables = array_merge($exportTables, array_values($extraCharts));
        if (!$complaint) {
            $exportTables = array_merge([
                ['Current backlog totals', array_diff_key($metrics, array_flip(['Closed', 'Closed with evidence']))],
                ['Closed in reporting period', array_intersect_key($metrics, array_flip(['Closed', 'Closed with evidence']))],
                ['All-time workflow stages in scope', $stages],
                ['Monthly intake in period', $intake], ['Closure evidence in period', $closureEvidence],
                ['Current open work by department', $openByDepartment], ['Current overdue work by department', $overdueByDepartment],
            ], $extraCharts);
            $exportTables[] = ['Open NCRs by stage', $openStages];
            $exportTables[] = ['Overdue aging', $aging];
            $exportTables[] = ['Median days to close', $medianClosureDays === null
                ? ['Eligible closures' => 0]
                : ['Median calendar days' => $medianClosureDays, 'Eligible closures' => $closureSampleSize]];
            $exportTables[] = ['On-time closure', ['Closed by target date' => $completedOnTime, 'Closed with both dates recorded' => $closedWithDates]];
        }
        $exportScope = implode(' · ', [
            $complaint ? ($filters['from'] ?? 'All start dates') : 'Activity from '.$periodFrom,
            $complaint ? ($filters['to'] ?? 'All end dates') : 'through '.$periodTo,
            ...($complaint ? [] : [$openedYear ? 'Current backlog and rolling workload · Created in '.$openedYear : 'Current backlog · All creation years']),
            $departments[$filters['department'] ?? 0] ?? 'All departments',
            ...($complaint ? [] : [$typeLabels[$filters['type_order'] ?? 0] ?? 'All types']),
        ]);
        $topDepartments = collect($openByDepartment)->filter()->sortDesc()->take(5)->all();
        $trendCharts = [];
        foreach ($overview['trends'] ?? [] as $mode => $definition) {
            $trendCharts[$mode] = ['Opened vs. closed · '.ucfirst($mode), $mode === 'yearly' ? 'column' : 'line', [
                'Opened' => array_column($definition['counts'], 'Opened'),
                'Closed' => array_column($definition['counts'], 'Closed'),
            ], array_values($definition['labels'])];
        }
        $departmentCharts = [];
        foreach (['overdue' => $overdueByDepartment, 'open' => $openByDepartment] as $mode => $counts) {
            $departmentCharts[$mode] = [ucfirst($mode).' NCRs by department', 'bar',
                [ucfirst($mode) => array_values($counts)], array_keys($counts)];
        }
        $charts = $complaint ? [] : [
            'trend' => $trendCharts[$overview['trendView']],
            'median' => ['Median days to close · '.number_format($closureSampleSize).' eligible closures', 'bar',
                ['Calendar days' => $medianClosureDays === null ? [] : [$medianClosureDays]],
                $medianClosureDays === null ? [] : ['Median']],
            'aging' => ['Overdue aging', 'column', ['Overdue' => array_values($aging)], array_keys($aging)],
            'closure' => ['On-time closure', 'doughnut', ['Closures' => [$completedOnTime, $closedWithDates - $completedOnTime]], ['On time', 'After target date']],
            'overdue' => $departmentCharts[$departmentView],
            'stage' => ['Work by stage', 'doughnut', ['Open NCRs' => array_values($openStages)], array_keys($openStages)],
            'department' => ['Open NCRs by department', 'bar', ['Open' => array_values($topDepartments)], array_keys($topDepartments)],
            'severity' => ['Open NCRs by severity', 'bar', ['Open' => array_values($openTypeCounts), 'Overdue' => array_map(fn ($label) => $overdueTypeCounts[$label] ?? 0, array_keys($openTypeCounts))], array_keys($openTypeCounts)],
            'category' => ['Open NCRs by '.$categoryDimension, 'bar', ['Open' => array_values($openCategoryCounts), 'Overdue' => array_map(fn ($label) => $overdueCategoryCounts[$label] ?? 0, array_keys($openCategoryCounts))], array_keys($openCategoryCounts)],
        ];
        if ($safety) {
            foreach ($charts as &$definition) {
                $definition[0] = str_replace('NCRs', $recordPlural, $definition[0]);
            }
            unset($definition);
            foreach ($departmentCharts as &$definition) {
                $definition[0] = str_replace('NCRs', $recordPlural, $definition[0]);
            }
            unset($definition);
        }
        if (!$complaint && $question !== null) {
            return app(CorrectiveOverviewTools::class)->review($question, $metrics, $charts, $exportScope, $recordPlural, $overviewName);
        }
        if ($export === 'word') {
            return app(CorrectiveOverviewTools::class)->word(
                $reportTitle, $exportScope, $selectedCharts ? [] : $metrics,
                $selectedCharts ? array_intersect_key($charts, array_flip($selectedCharts)) : $charts, $exportSlug
            );
        }
        if ($export === 'excel') {
            $rows = [['Section', 'Label', 'Records']];
            foreach ($exportTables as [$title, $values]) {
                foreach ($values as $label => $count) $rows[] = [$title, $label, $count];
            }
            return app(\App\Http\Controllers\BrandedExportController::class)->downloadSpreadsheet($reportTitle, $rows, [], $exportScope, true);
        }
        if ($export === 'pdf') {
            $brand = app(ExportBranding::class)->resolve();
            $directory = storage_path('app/mpdf');
            \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
            $pdf = new \Mpdf\Mpdf(['format' => 'A4', 'tempDir' => $directory]);
            $pdf->SetTitle($reportTitle);
            $pdf->SetFooter('{PAGENO} of {nbpg}');
            $pdf->WriteHTML(view('user.corrective.analysis-export', compact('exportTables', 'exportScope', 'brand', 'reportTitle'))->render());

            return response($pdf->Output('', \Mpdf\Output\Destination::STRING_RETURN), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $reportFilename . '"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        if ($safety) {
            $overview['myWork'] = $personal;
        } elseif (!$complaint) {
            $user = $request->user();
            $reviewer = \App\Issuereviewer::where('email', $user->email)->exists();
            $overview['myWork'] = app(CorrectiveWorkQueue::class)->overviewCounts($user, $reviewer, $today, $openedYear);
        }

        $exceptions = app(OverviewExceptions::class);
        if ($module === 'corrective') {
            $overview['exceptions'] = $exceptions->corrective($query, $openedYear);
        } elseif ($module === 'hseobservation') {
            $overview['exceptions'] = $exceptions->hazards($query, $typeLabels, $openedYear, $today, $periodFrom, $periodTo);
        } elseif ($module === 'nearmiss') {
            $overview['exceptions'] = $exceptions->nearMiss($query, $openedYear, $today, $periodFrom, $periodTo, $reporterPeriod);
        }

        return view($safety ? 'user.'.$module.'.analysis' : 'user.record-workflow.analysis', compact(
            'module', 'complaint', 'model', 'filters', 'metrics', 'stages', 'departments', 'byDepartment',
            'intake', 'closureEvidence', 'openByDepartment', 'overdueByDepartment', 'extraCharts', 'metricLinks', 'exportTables', 'exportScope', 'typeLabels', 'overview', 'charts', 'trendCharts', 'departmentCharts', 'safety', 'recordSingular', 'recordPlural', 'categoryDimension', 'overviewName', 'exportSlug', 'reporterPeriod'
        ));
    }
    private function dateOnly($value): ?string
    {
        if ($value instanceof \DateTimeInterface) return $value->format('Y-m-d');
        $value = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}(?:$|[ T])/', $value)) return null;
        [$year, $month, $day] = array_map('intval', explode('-', substr($value, 0, 10)));

        return checkdate($month, $day, $year) ? substr($value, 0, 10) : null;
    }

    private function attentionRows(array $records, $user, string $today, ?SafetyOverview $safety): array
    {
        $owners = function ($record) {
            return array_values(array_filter(array_map('trim', explode(',', ($record->correction_responsibility ?: $record->responsibility) ?? ''))));
        };
        $emails = collect($records)->flatMap(function ($item) use ($owners) {
            return $owners($item['record']);
        })->unique()->all();
        $names = \App\User::withTrashed()->whereIn('email', $emails)->pluck('name', 'email');
        $reviewer = !$safety && \App\Issuereviewer::where('email', $user->email)->exists();
        $queue = app(CorrectiveWorkQueue::class);
        $safetyActions = $safety ? app(RegisterWorkflowActions::class) : null;

        return array_map(function ($item) use ($owners, $names, $queue, $user, $reviewer, $today, $safety, $safetyActions) {
            $record = $item['record'];
            $days = $item['deadline'] ? (int) Carbon::parse($today)->diffInDays(Carbon::parse($item['deadline']), false) : null;
            $step = $safetyActions
                ? ($safetyActions->safety($record, $safety->module)[0] ?? null)
                : $queue->nextStep($record, $user, $reviewer);
            $people = $names->only($owners($record))->filter()->implode(', ');
            if (!$safety && in_array($record->processstage, array_merge(self::REVIEW_STAGES, ['Actions Completed']), true)) $people = 'Issue reviewer';

            return [
                'reference' => $safety ? $record->register_reference : ($record->issueid ?: 'NCR #'.$record->id),
                'title' => $record->title ?: ($safety ? 'Untitled '.$safety->record : 'Untitled NCR'),
                'owner' => $people ?: 'Unassigned',
                'stage' => $safety ? [$safety->stageLabel($record), null] : \App\Helpers\CorrectiveStageLabel::badge($record->processstage, $record->status, null, $item['deadline']),
                'days' => $days,
                'deadline' => $item['deadline'],
                'deadlineLabel' => $item['deadline'] ? Carbon::parse($item['deadline'])->format('d M Y') : null,
                'url' => route($safety ? $safety->module.'.detail' : 'corrective.detail', $record->id),
                'step' => $step,
            ];
        }, $records);
    }

    public function applyFilters($query, array $filters, string $department): void
    {
        if (!empty($filters['from'])) $query->where('created_at', '>=', $filters['from']);
        if (!empty($filters['to'])) $query->where('created_at', '<', Carbon::parse($filters['to'])->addDay()->toDateString());
        if (!empty($filters['department'])) $query->where($department, $filters['department']);
        if (!empty($filters['type_order'])) $query->where('type', $filters['type_order']);
        if (!empty($filters['opened_year'])) $query->whereYear('created_at', $filters['opened_year']);
    }

}
