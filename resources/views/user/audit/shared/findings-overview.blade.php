@php
    $overview = $findingAnalysis['overview'];
    $counts = $findingAnalysis['counts'];
    $findingFilters = $findingAnalysis['filters'];
    $chartsById = collect($overview['charts'])->keyBy('id');
    $workload = $overview['closedLast12'] + $counts['open'];
    $closureShare = $workload ? 100 * $overview['closedLast12'] / $workload : null;
    $metrics = [
        'open' => ['label' => 'Open findings', 'icon' => 'folder-open', 'description' => 'Findings across all open workflow stages.'],
        'overdue' => ['label' => 'Overdue', 'icon' => 'clock', 'description' => 'Open findings with a past target date.'],
        'review' => ['label' => 'In review', 'icon' => 'search', 'description' => 'Findings awaiting action-plan review.'],
        'closure' => ['label' => 'Awaiting closure', 'icon' => 'check-circle', 'description' => 'Findings ready for closure review.'],
    ];
    $queues = [
        'overdue' => ['label' => 'Past the due date', 'description' => 'Prioritise overdue findings.'],
        'review' => ['label' => 'Awaiting review', 'description' => 'Review proposed actions.'],
        'closure' => ['label' => 'Ready for closure', 'description' => 'Verify completed actions and evidence.'],
        'open' => ['label' => 'Total in My work', 'description' => 'Each assigned finding counts once.'],
    ];
@endphp
<link rel="stylesheet" href="{{ versionedCache('css/corrective-analysis.css') }}">
<div class="record-workflow audit-findings-overview">
    <div class="corrective-analysis-overview">

        <div id="audit-insights-attention">
            @include('user.audit.shared.analysis-block-filters', ['analysisBlock' => 'attention'])
        </div>
        <div class="corrective-analysis-metrics">
            @foreach($metrics as $metric => $card)
                <a class="corrective-analysis-metric" data-audit-summary-metric="{{ $card['label'] }}" data-audit-summary-count="{{ $counts[$metric] }}"
                    href="{{ route('action.viewlist', array_merge($findingFilters, ['view' => $metric])) }}">
                    <span class="corrective-analysis-metric-label"><i class="fas fa-{{ $card['icon'] }}" aria-hidden="true"></i>{{ $card['label'] }}</span>
                    <strong @if($metric === 'overdue') class="corrective-analysis-overdue" @endif>{{ number_format($counts[$metric]) }}</strong>
                    <span class="corrective-analysis-metric-description">{{ $card['description'] }}</span>
                </a>
            @endforeach
        </div>

        <div class="corrective-analysis-grid corrective-attention-grid corrective-attention-with-performance">
            <section class="corrective-analysis-panel corrective-attention-panel" aria-labelledby="audit-findings-attention-title">
                <div class="corrective-attention-heading">
                    <div>
                        <h2 id="audit-findings-attention-title">
                            <span class="corrective-attention-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'clipboard'])</span>
                            Needs attention
                        </h2>
                        @if($overview['attention'])
                            <p class="corrective-attention-caption">{{ count($overview['attention']) }} shown · {{ number_format($counts['overdue']) }} overdue in backlog</p>
                        @endif
                    </div>
                    <a href="{{ route('action.viewlist', array_merge($findingFilters, ['view' => 'overdue'])) }}">View overdue queue <span aria-hidden="true">→</span></a>
                </div>
                @if($overview['attention'])
                    <table class="corrective-attention-table" aria-labelledby="audit-findings-attention-title">
                        <thead><tr><th scope="col">Finding</th><th scope="col">Responsible</th><th scope="col">Stage</th><th scope="col">Due</th></tr></thead>
                        <tbody>
                            @foreach($overview['attention'] as $item)
                                @php
                                    $finding = $item['record'];
                                    $detailUrl = route('user.actionsystem.detailopen', $finding->id);
                                    $available = $overview['actions']->menu($finding);
                                    $step = $available['closure'] ?? $available['review'] ?? $available['hod'] ?? $available['progress'] ?? $available['respond'] ?? null;
                                    $days = $item['days'];
                                    $owners = array_filter(array_map('trim', explode(',', (string) $finding->responsibility)));
                                @endphp
                                <tr @if($days !== null && $days <= 0) data-priority="{{ $days < 0 ? 'overdue' : 'today' }}" @endif>
                                    <th scope="row"><a href="{{ $detailUrl }}">{{ $finding->audit_reference }}</a><span class="corrective-attention-issue">{{ $finding->title ?: 'Untitled finding' }}</span>
                                        @if(!empty($step['url']) && $step['url'] !== $detailUrl)
                                            <a class="corrective-attention-next-step" href="{{ $step['url'] }}">{{ $step['label'] }} <span aria-hidden="true">→</span></a>
                                        @endif
                                    </th>
                                    <td><span class="corrective-attention-mobile-label" aria-hidden="true">Responsible</span>{{ collect($owners)->map(fn ($email) => $overview['people'][$email] ?? $email)->implode(', ') ?: 'Unassigned' }}</td>
                                    <td><span class="corrective-attention-mobile-label" aria-hidden="true">Stage</span>@include('user.audit.shared.finding-stage')</td>
                                    <td>
                                        <span class="corrective-attention-mobile-label" aria-hidden="true">Due</span>
                                        @if($days === null)
                                            <span class="corrective-attention-issue">No target date</span>
                                        @elseif($days < 0)
                                            <span class="corrective-attention-deadline" data-due-state="overdue">{{ number_format(abs($days)) }} {{ abs($days) === 1 ? 'day' : 'days' }} overdue</span>
                                        @elseif($days === 0)
                                            <span class="corrective-attention-deadline" data-due-state="today">Due today</span>
                                        @else
                                            Due in {{ number_format($days) }} {{ $days === 1 ? 'day' : 'days' }}
                                        @endif
                                        @if($item['due'])<time class="corrective-attention-target" datetime="{{ $item['due'] }}">{{ \Carbon\Carbon::parse($item['due'])->format('d M Y') }}</time>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="corrective-attention-empty">No findings need attention in this view.</p>
                @endif
            </section>

            <section class="corrective-analysis-panel corrective-my-work" aria-labelledby="audit-findings-my-work-title">
                <div class="corrective-attention-heading">
                    <h2 id="audit-findings-my-work-title"><span class="corrective-attention-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'users'])</span>My work</h2>
                    <a href="{{ url('user/actionsystem/openissue').'?'.http_build_query(array_merge($findingFilters, ['view'=>'open'])) }}">Open My work <span aria-hidden="true">→</span></a>
                </div>
                <ul class="corrective-follow-up">
                    @foreach($queues as $key => $queue)
                        <li><a href="{{ url('user/actionsystem/openissue').'?'.http_build_query(array_merge($findingFilters, ['view'=>$key])) }}">
                            <strong class="corrective-follow-up-count @if($key === 'overdue') corrective-analysis-overdue @endif">{{ number_format($overview['myWork'][$key]) }}</strong>
                            <span><strong>{{ $queue['label'] }}</strong><small>{{ $queue['description'] }}</small></span><span aria-hidden="true">→</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>
            @include('user.record-workflow.performance-summary', [
                'summaryId' => 'audit-findings-overview-title',
                'summaryRate' => $closureShare,
                'summaryPeriod' => $overview['periods']['rolling'],
                'summaryClosed' => $overview['closedLast12'],
                'summaryOpen' => $counts['open'],
                'summaryRecords' => 'findings',
                'summaryLinks' => ['audit-findings-trend' => 'Opened vs. closed', 'audit-findings-aging' => 'Overdue aging']
                    + ($canScheduleAnalysis ? ['audit-insights-schedules' => 'Audit programme'] : []),
            ])
        </div>

        <div class="corrective-analysis-section-heading"><h2>Performance</h2></div>
        <div class="corrective-analysis-grid corrective-performance-grid">
            <section class="corrective-analysis-panel" id="audit-findings-trend" aria-labelledby="audit-findings-trend-title" data-audit-finding-switch>
                <div class="corrective-trend-heading">
                    <h3 id="audit-findings-trend-title">Opened vs. closed</h3>
                    <div class="corrective-trend-switch corrective-pareto-switch d-print-none" role="group" aria-label="Finding trend view">
                        <button type="button" data-audit-finding-view="monthly" aria-pressed="true">Monthly</button>
                        <button type="button" data-audit-finding-view="yearly" aria-pressed="false">Yearly</button>
                    </div>
                </div>
                @foreach(['monthly','yearly'] as $trendMode)
                    @include('user.audit.shared.findings-overview-chart', ['chart'=>$chartsById['findings-overview-'.$trendMode], 'findingChartMode'=>$trendMode, 'findingChartInitiallyVisible'=>$trendMode === 'monthly', 'findingChartPeriod'=>$overview['periods'][$trendMode]])
                @endforeach
            </section>

            @include('user.audit.shared.findings-overview-chart', ['chart'=>$chartsById['findings-overview-closure'], 'closureGauge'=>true, 'findingChartPeriod'=>$overview['periods']['activity']])
        </div>

        <div class="corrective-analysis-section-heading"><h2>Current workload</h2></div>
        <div class="corrective-analysis-grid corrective-current-workload-grid">
            <section class="corrective-analysis-panel" aria-labelledby="audit-findings-department-title" data-audit-finding-switch>
                <div class="corrective-trend-heading">
                    <h3 id="audit-findings-department-title">Findings by department</h3>
                    <div class="corrective-trend-switch corrective-pareto-switch d-print-none" role="group" aria-label="Department workload view">
                        <button type="button" data-audit-finding-view="overdue" aria-pressed="true">Overdue</button>
                        <button type="button" data-audit-finding-view="open" aria-pressed="false">Open</button>
                    </div>
                </div>
                @foreach(['overdue','open'] as $departmentMode)
                    @include('user.audit.shared.findings-overview-chart', ['chart'=>$chartsById['findings-overview-department-'.$departmentMode], 'findingChartMode'=>$departmentMode, 'findingChartInitiallyVisible'=>$departmentMode === 'overdue'])
                @endforeach
                <details class="corrective-trend-counts">
                    <summary>View all department counts</summary>
                    @include('user.audit.shared.finding-departments', $findingAnalysis)
                </details>
            </section>
            @include('user.audit.shared.findings-overview-chart', ['chart'=>$chartsById['findings-overview-workflow']])
        </div>

        <div class="corrective-analysis-grid corrective-workload-grid">
            @include('user.audit.shared.findings-overview-chart', ['chart'=>$chartsById['findings-overview-aging'], 'chartAnchor'=>'audit-findings-aging', 'findingChartPeriod'=>$overview['periods']['backlog'].' · '.(!empty($findingFilters['opened_year']) ? 'Created in '.$findingFilters['opened_year'] : 'All years')])
            <section class="corrective-analysis-panel corrective-median-panel" aria-labelledby="audit-findings-median-title">
                <h3 id="audit-findings-median-title">Median days to close</h3>
                <p class="corrective-period-label">{{ $overview['periods']['activity'] }}</p>
                <p class="corrective-workload-caption">Typical time from opening a finding to closing it.</p>
                @if($overview['medianDays'] !== null)
                    <p class="corrective-median-value"><strong data-audit-summary-metric="Median days to close" data-audit-summary-count="{{ $overview['medianDays'] }}">{{ $overview['medianDays'] }}</strong><span>{{ $overview['medianDays'] == 1 ? 'day' : 'days' }}</span></p>
                    <p class="corrective-workload-caption">Based on {{ number_format($overview['durationCount']) }} {{ $overview['durationCount'] === 1 ? 'finding' : 'findings' }} closed in the reporting period with valid opening and closure dates.</p>
                @else
                    <p class="corrective-workload-caption">No closures with valid opening and closure dates in this period.</p>
                @endif
            </section>
        </div>

        <div class="corrective-analysis-grid corrective-workload-grid">
            <section class="corrective-analysis-panel" aria-labelledby="audit-findings-follow-up-title">
                <p class="corrective-analysis-eyebrow">Follow-up</p>
                <h2 id="audit-findings-follow-up-title">Where attention is needed</h2>
                <ul class="corrective-follow-up">
                    @foreach(['overdue', 'review', 'closure'] as $queueKey)
                        <li>
                            <a href="{{ route('action.viewlist', array_merge($findingFilters, ['view' => $queueKey])) }}">
                                <strong class="corrective-follow-up-count @if($queueKey === 'overdue') corrective-analysis-overdue @endif">{{ number_format($counts[$queueKey]) }}</strong>
                                <span><strong>{{ $queues[$queueKey]['label'] }}</strong><small>{{ $queues[$queueKey]['description'] }}</small></span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
            @php
                $departmentChart = $chartsById['findings-overview-top-departments'];
                $departmentCounts = $departmentChart['series'][0]['data'];
                $largestDepartmentCount = max($departmentCounts ?: [1]);
            @endphp
            <section class="corrective-analysis-panel" aria-labelledby="audit-findings-top-departments-title" data-audit-chart-panel="{{ $departmentChart['id'] }}">
                <p class="corrective-analysis-eyebrow">Department workload</p>
                <h2 id="audit-findings-top-departments-title">{{ $departmentChart['title'] }}</h2>
                <label class="corrective-graph-select d-print-none">
                    <input type="checkbox" data-audit-chart-select="{{ $departmentChart['id'] }}" aria-label="Include open findings by department in export"> Include in export
                </label>
                @if($departmentCounts)
                    <p class="corrective-workload-caption">{{ $departmentChart['note'] }}</p>
                    <ul class="corrective-department-bars">
                        @foreach($departmentChart['labels'] as $departmentIndex => $departmentName)
                            <li>
                                <div><span>{{ $departmentName }}</span><strong>{{ number_format($departmentCounts[$departmentIndex]) }}</strong></div>
                                <div class="corrective-department-track" aria-hidden="true">
                                    <span style="--bar-width: {{ 100 * $departmentCounts[$departmentIndex] / $largestDepartmentCount }}%"></span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-muted mb-0">No open findings match these filters.</p>
                @endif
            </section>
        </div>

        <div class="corrective-analysis-grid corrective-workload-grid">
            @php
                $ratingChart = $chartsById['findings-overview-rating'];
                $openByRating = $ratingChart['series'][0]['data'];
                $overdueByRating = $ratingChart['series'][1]['data'];
                $ratedTotal = array_sum($openByRating);
            @endphp
            <section class="corrective-analysis-panel" aria-labelledby="audit-findings-rating-title" data-audit-chart-panel="{{ $ratingChart['id'] }}">
                <h3 id="audit-findings-rating-title">{{ $ratingChart['title'] }}</h3>
                <label class="corrective-graph-select d-print-none">
                    <input type="checkbox" data-audit-chart-select="{{ $ratingChart['id'] }}" aria-label="Include open findings by rating in export"> Include in export
                </label>
                <p class="corrective-workload-caption">Number of open findings at each rating level.</p>
                @if($ratedTotal)
                    <ul class="corrective-category-bars corrective-category-with-overdue">
                        @foreach($ratingChart['labels'] as $ratingIndex => $rating)
                            <li data-severity="{{ strtolower($rating) }}">
                                <span>{{ $rating }}</span>
                                <div class="corrective-department-track" aria-hidden="true">
                                    <span style="--bar-width: {{ 100 * $openByRating[$ratingIndex] / $ratedTotal }}%"></span>
                                </div>
                                <strong>{{ number_format($openByRating[$ratingIndex]) }} open · <span class="corrective-analysis-overdue">{{ number_format($overdueByRating[$ratingIndex]) }} overdue</span></strong>
                            </li>
                        @endforeach
                    </ul>
                    <p class="corrective-workload-caption">{{ number_format($ratedTotal) }} open {{ $ratedTotal === 1 ? 'finding' : 'findings' }} included. Unassessed means no recognized rating is recorded.</p>
                    <a href="{{ route('action.viewlist', array_merge($findingFilters, ['view' => 'open'])) }}">View open findings <span aria-hidden="true">→</span></a>
                @else
                    <p class="corrective-workload-caption mb-0">No open findings match these filters.</p>
                @endif
            </section>
            @php
                $ratingContext = request()->only(['year', 'q', 'schedule_q', 'period', 'opened_year']);
                $ratingContext = array_filter($ratingContext, static fn ($value, $key) => $key === 'year' || ($value !== null && $value !== ''), ARRAY_FILTER_USE_BOTH);
                if (array_key_exists('year', $ratingContext)) {
                    $ratingContext['year'] = $ratingContext['year'] ?? '';
                }
                $allRatingYears = empty($findingFilters['opened_year']) ? [] : ['rating_year' => 'all'];
            @endphp
            <section class="corrective-analysis-panel" id="rating-totals" aria-labelledby="audit-rating-totals-title" data-audit-chart-panel="findings-overview-rating-totals">
                <div class="audit-rating-header">
                    <div>
                        <h3 id="audit-rating-totals-title">Finding totals by rating</h3>
                        <label class="corrective-graph-select d-print-none">
                            <input type="checkbox" data-audit-chart-select="findings-overview-rating-totals" aria-label="Include finding totals by rating in export"> Include in export
                        </label>
                    </div>
                    <form method="get" class="audit-block-filters audit-rating-year d-print-none" action="{{ route('audit.analysis').'#rating-totals' }}" aria-label="Filter finding totals by rating year" data-audit-rating-endpoint="{{ route('audit.analysis.rating') }}">
                        @foreach($ratingContext as $filterName => $filterValue)
                            <input type="hidden" name="{{ $filterName }}" value="{{ $filterValue }}">
                        @endforeach
                        <label for="audit-rating-year">Created in
                            <input type="number" class="form-control" id="audit-rating-year" name="rating_year" min="1900" max="9998" placeholder="All years" value="{{ $overview['ratingOpenedYear'] ?? '' }}">
                        </label>
                        <button type="submit" class="btn audit-primary">Apply</button>
                        <a class="btn audit-secondary" href="{{ route('audit.analysis', $ratingContext + $allRatingYears).'#rating-totals' }}">All years</a>
                    </form>
                </div>
                <p class="audit-help" data-audit-rating-status role="status" aria-live="polite" hidden></p>
                <div data-audit-rating-content>
                    @include('user.audit.shared.rating-totals')
                </div>
            </section>
        </div>
        @isset($overview['repeatFindings'])
            @include('user.audit.shared.repeat-findings')
        @endisset
        @if($chartsById->has('findings-progress'))
            <div class="corrective-analysis-grid corrective-workload-grid">
                @include('user.audit.shared.findings-overview-chart', ['chart'=>$chartsById['findings-progress']])
            </div>
        @endif
    </div>
</div>
<script type="application/json" data-audit-analysis-charts>{!! json_encode($overview['charts'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
