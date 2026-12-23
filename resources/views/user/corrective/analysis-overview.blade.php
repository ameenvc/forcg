@php
    $recordSingular = $recordSingular ?? 'NCR';
    $recordPlural = $recordPlural ?? 'NCRs';
    $categoryDimension = $categoryDimension ?? 'category';
    $workUrl = isset($safety) ? route($module.'.openissue') : url('user/corrective/openissue');
    $openedYear = $filters['opened_year'] ?? null;
    $openedYearLabel = $openedYear ? 'Created in '.$openedYear : 'All creation years';
    $yearFilterContext = array_intersect_key($filters, array_flip(['from', 'to', 'department', 'type_order']));
    $yearFilterContext['trend_view'] = $overview['trendView'];
    $workFilters = array_intersect_key($filters, isset($safety) ? ['department' => true, 'opened_year' => true] : ['opened_year' => true]);
    $allWorkUrl = $workUrl.($workFilters ? '?'.http_build_query($workFilters) : '');
    $cards = [
        'Open' => ['Open '.$recordPlural, 'folder-open', ucfirst($recordPlural).' across all open workflow stages.'],
        'Overdue' => ['Overdue', 'clock', 'Open '.$recordPlural.' with a past target date.'],
        'In review' => ['In review', 'user-check', 'Submissions or action plans awaiting review.'],
        'Awaiting closure' => ['Awaiting closure', 'check-circle', 'Records with completed actions awaiting closure.'],
    ];
    $followUp = [
        'Overdue' => ['Past the due date', 'Prioritise overdue actions.'],
        'In review' => ['Awaiting review', 'Review submissions and proposed actions.'],
        'Awaiting closure' => ['Ready for closure', 'Verify effectiveness before closing.'],
    ];
    $palette = ['#4e5994', '#8b75ba', '#1b7568', '#b55c69', '#537fa3', '#a47a37', '#6e8644', '#826086', '#586d86', '#a16b4d'];
    $slices = [];
    $angle = 0;
    foreach (array_values($overview['stages']) as $index => $count) {
        $end = $angle + 360 * $count / max(1, $metrics['Open']);
        $slices[] = $palette[$index % count($palette)].' '.$angle.'deg '.$end.'deg';
        $angle = $end;
    }
    $openWithoutTargetDate = $overview['openWithoutTargetDate'] ?? 0;
    $closedLast12Months = $overview['closedLast12Months'] ?? 0;
    $closureWorkload = $closedLast12Months + $metrics['Open'];
    $workloadClosureShare = $closureWorkload ? 100 * $closedLast12Months / $closureWorkload : null;
    $onTime = $overview['closedWithDates'] ? (int) round(100 * $overview['onTime'] / $overview['closedWithDates']) : null;
@endphp
<link rel="stylesheet" href="{{ versionedCache('css/corrective-analysis.css') }}">

<script src="{{ asset('js/plugins/chart.js/Chart.min.js') }}"></script>
<script src="{{ versionedCache('js/overview-bar-values.js') }}"></script>
<div class="corrective-analysis-overview">
    @include('user.record-workflow.backlog-toolbar', [
        'backlogAnchor' => 'overview-current-backlog',
        'backlogAsOf' => $overview['periods']['backlog'],
        'backlogNote' => $openWithoutTargetDate ? number_format($openWithoutTargetDate).' open '.($openWithoutTargetDate === 1 ? 'record has' : 'records have').' no valid target date' : null,
        'backlogYear' => $openedYear,
        'backlogYears' => $overview['backlogYears'],
        'backlogInputId' => 'overview-opened-year',
        'backlogAction' => url()->current().'#overview-current-backlog',
        'backlogFilterContext' => $yearFilterContext,
    ])
    <div class="corrective-analysis-metrics">
        @foreach($cards as $metric => [$label, $icon, $description])
            <a class="corrective-analysis-metric" href="{{ $metricLinks[$metric] }}">
                <span class="corrective-analysis-metric-label"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i>{{ $label }}</span>
                <strong @if($metric === 'Overdue') class="corrective-analysis-overdue" @endif>{{ number_format($metrics[$metric]) }}</strong>
                <span class="corrective-analysis-metric-description">{{ $description }}</span>
            </a>
        @endforeach
    </div>

    <div class="corrective-analysis-grid corrective-attention-grid corrective-attention-with-performance">
        <section class="corrective-analysis-panel corrective-attention-panel" aria-labelledby="corrective-attention-title">
            <div class="corrective-attention-heading">
                <div>
                    <h2 id="corrective-attention-title">
                        <span class="corrective-attention-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'clipboard'])</span>
                        Needs attention
                    </h2>
                    @if($overview['attention'])
                        <p class="corrective-attention-caption">{{ count($overview['attention']) }} shown · {{ number_format($metrics['Overdue']) }} overdue in backlog</p>
                    @endif
                </div>
                <a href="{{ $metricLinks['Overdue'] }}">View overdue queue <span aria-hidden="true">→</span></a>
            </div>
            @if($overview['attention'])
                <div class="corrective-attention-list">
                    <table class="corrective-attention-table" aria-labelledby="corrective-attention-title">
                        <thead>
                            <tr>
                                <th scope="col">{{ ucfirst($recordSingular) }} / Issue</th>
                                <th scope="col">Responsible</th>
                                <th scope="col">Stage</th>
                                <th scope="col">Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($overview['attention'] as $row)
                                <tr @if($row['days'] !== null && $row['days'] <= 0) data-priority="{{ $row['days'] < 0 ? 'overdue' : 'today' }}" @endif>
                                    <th scope="row">
                                        <a href="{{ $row['url'] }}">{{ $row['reference'] }}</a>
                                        <span class="corrective-attention-issue">{{ $row['title'] }}</span>
                                        @if(!empty($row['step']['href']) && $row['step']['href'] !== $row['url'])
                                            <a class="corrective-attention-next-step" href="{{ $row['step']['href'] }}">{{ $row['step']['label'] ?? 'View '.$recordSingular }} <span aria-hidden="true">→</span></a>
                                        @endif
                                    </th>
                                    <td><span class="corrective-attention-mobile-label" aria-hidden="true">Responsible</span>{{ $row['owner'] }}</td>
                                    <td><span class="corrective-attention-mobile-label" aria-hidden="true">Stage</span>@include('shared.tables.workflow-status', ['workflowStatus' => $row['stage'][0], 'workflowTone' => $row['stage'][1]])</td>
                                    <td>
                                        <span class="corrective-attention-mobile-label" aria-hidden="true">Due</span>
                                        @php
                                            $days = $row['days'];
                                        @endphp
                                        @if($days === null)
                                            <span class="corrective-attention-issue">No target date</span>
                                        @elseif($days < 0)
                                            <span class="corrective-attention-deadline" data-due-state="overdue">{{ number_format(abs($days)) }} {{ abs($days) === 1 ? 'day' : 'days' }} overdue</span>
                                        @elseif($days === 0)
                                            <span class="corrective-attention-deadline" data-due-state="today">Due today</span>
                                        @else
                                            Due in {{ number_format($days) }} {{ $days === 1 ? 'day' : 'days' }}
                                        @endif
                                        @if(!empty($row['deadline']))
                                            <time class="corrective-attention-target" datetime="{{ $row['deadline'] }}">{{ $row['deadlineLabel'] }}</time>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="corrective-attention-empty">No {{ $recordPlural }} need attention in this view.</p>
            @endif
        </section>
        <section class="corrective-analysis-panel corrective-my-work" aria-labelledby="corrective-my-work-title">
            <div class="corrective-attention-heading">
                <h2 id="corrective-my-work-title">
                    <span class="corrective-attention-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => 'users'])</span>
                    My work
                </h2>
                <a href="{{ $allWorkUrl }}">Open My work <span aria-hidden="true">→</span></a>
            </div>
            <ul class="corrective-follow-up">
                @foreach([
                    'overdue' => ['Past the due date', 'Prioritise your overdue '.$recordPlural.'.'],
                    'review' => ['Awaiting review', 'Entries and action plans in your queue for review.'],
                    'closure' => ['Ready for closure', 'Completed actions in your queue awaiting closure.'],
                ] as $group => [$label, $description])
                    <li>
                        <a href="{{ $workUrl }}?{{ http_build_query($workFilters + ['queue' => $group]) }}">
                            <strong class="corrective-follow-up-count @if($group === 'overdue') corrective-analysis-overdue @endif">{{ number_format($overview['myWork'][$group] ?? 0) }}</strong>
                            <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
                            <span aria-hidden="true">→</span>
                        </a>
                    </li>
                @endforeach
                <li>
                    <a href="{{ $allWorkUrl }}">
                        <strong class="corrective-follow-up-count">{{ number_format($overview['myWork']['total'] ?? 0) }}</strong>
                        <span><strong>Total in My work</strong><small>Each record counts once.</small></span>
                        <span aria-hidden="true">→</span>
                    </a>
                </li>
            </ul>
        </section>
        @include('user.record-workflow.performance-summary', [
            'summaryId' => 'corrective-banner-title',
            'summaryRate' => $workloadClosureShare,
            'summaryPeriod' => $openedYear ? 'Rolling 12 months · '.$openedYearLabel : $overview['periods']['rolling'],
            'summaryClosed' => $closedLast12Months,
            'summaryOpen' => $metrics['Open'],
            'summaryRecords' => $recordPlural,
            'summaryLinks' => ['corrective-trend-title' => 'Opened vs. closed', 'corrective-aging-title' => 'Overdue aging'],
        ])
    </div>

    <div class="corrective-analysis-section-heading">
        <h2>Performance</h2>
    </div>
    <div class="corrective-analysis-grid corrective-performance-grid">
        <section class="corrective-analysis-panel corrective-analysis-trend" aria-labelledby="corrective-trend-title" data-corrective-graph="trend">
            <div class="corrective-trend-heading">
                <h3 id="corrective-trend-title">Opened vs. closed</h3>
                <nav class="corrective-trend-switch d-print-none" aria-label="Trend view">
                    @foreach(['monthly' => 'Monthly', 'yearly' => 'Yearly'] as $view => $label)
                        <a data-trend-mode="{{ $view }}" href="{{ url()->current().'?'.http_build_query(['trend_view' => $view] + ($filters ?? [])) }}#corrective-trend-title"
                            @if(($overview['trendView'] ?? 'monthly') === $view) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
            @foreach($overview['trends'] as $mode => $definition)
                <div data-trend-content="{{ $mode }}" @if($overview['trendView'] !== $mode) hidden @endif>
                    <p class="corrective-trend-note">{{ $overview['periods'][$mode] }}</p>

                    @if($definition['counts'])
                        <div class="corrective-analysis-chart">
                            <canvas id="corrective-activity-trend-{{ $mode }}" data-theme-preserve role="img" aria-labelledby="corrective-trend-title"></canvas>
                        </div>
                        @if($mode === 'yearly' && !empty($overview['priorYtd']))
                            <p class="corrective-trend-note">Same period last year through {{ $overview['priorYtdEnd'] }} · {{ number_format($overview['priorYtd']['Opened']) }} opened, {{ number_format($overview['priorYtd']['Closed']) }} closed.</p>
                        @endif
                        <details class="corrective-trend-counts">
                            <summary>View period counts</summary>
                            <table class="table mb-0">
                                <thead><tr><th scope="col">Period</th><th scope="col">Opened</th><th scope="col">Closed</th></tr></thead>
                                <tbody>
                                    @foreach($definition['counts'] as $month => $counts)
                                        <tr><th scope="row">{{ $definition['labels'][$month] ?? $month }}</th><td>{{ $counts['Opened'] }}</td><td>{{ $counts['Closed'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </details>
                        <script>
                            (() => {
                                if (!window.Chart) return;
                                const canvas = document.getElementById('corrective-activity-trend-{{ $mode }}');
                                const chartStyle = getComputedStyle(canvas.closest('[data-corrective-graph]'));
                                const fontFamily = chartStyle.fontFamily;
                                const fontSize = parseFloat(chartStyle.fontSize);
                                const trend = @json($definition['counts']);
                                const labels = @json($definition['labels']);
                                const chartType = @json($definition['type']);
                                const chart = new Chart(canvas, {
                                    type: chartType,
                                    plugins: [window.overviewBarValues],
                                    data: {
                                        labels: Object.keys(trend).map(key => labels[key] || key),
                                        datasets: [
                                            {label: 'Opened', data: Object.values(trend).map(row => row.Opened)},
                                            {label: 'Closed', data: Object.values(trend).map(row => row.Closed), borderDash: [5, 3], pointStyle: 'rectRot'}
                                        ].map(series => ({
                                            borderWidth: 2.5,
                                            fill: false,
                                            lineTension: 0,
                                            pointRadius: series.data.map(count => count > 0 || series.data.length === 1 ? 3 : 0),
                                            pointHoverRadius: 5,
                                            pointHitRadius: 8,
                                            maxBarThickness: 32,
                                            ...series
                                        }))
                                    },
                                    options: {
                                        maintainAspectRatio: false,
                                        layout: {padding: {right: 10, left: 2}},
                                        legend: {
                                            position: 'bottom',
                                            align: 'center',
                                            labels: {fontFamily, fontSize, usePointStyle: true, boxWidth: 8, padding: 16}
                                        },
                                        tooltips: {mode: 'index', intersect: false},
                                        scales: {
                                            yAxes: [{ticks: {fontFamily, fontSize, beginAtZero: true, precision: 0, maxTicksLimit: 6, padding: 8, suggestedMax: chartType === 'bar' ? Math.max(1, ...Object.values(trend).flatMap(row => [row.Opened, row.Closed])) * 1.15 : undefined}, gridLines: {drawBorder: false, drawTicks: false}}],
                                            xAxes: [{ticks: {fontFamily, fontSize, autoSkip: true, maxTicksLimit: 7, maxRotation: 0}, gridLines: {display: false}}]
                                        }
                                    }
                                });

                                function applyTheme(printing = false) {
                                    const dark = !printing && document.documentElement.dataset.riskTheme === 'dark';
                                    const ink = dark ? '#d0def4' : '#303b55';
                                    chart.options.legend.labels.fontColor = ink;
                                    chart.options.scales.xAxes[0].ticks.fontColor = ink;
                                    chart.options.scales.yAxes[0].ticks.fontColor = ink;
                                    chart.options.scales.yAxes[0].gridLines.color = dark ? '#3b4862' : '#e0e6ef';
                                    const colors = dark ? ['#a2b2ff', '#63cfb9'] : ['#5668b1', '#197665'];
                                    chart.data.datasets.forEach((series, index) => {
                                        series.borderColor = colors[index];
                                        series.backgroundColor = colors[index];
                                        series.pointBorderColor = colors[index];
                                        series.pointBackgroundColor = dark ? '#24283a' : '#fff';
                                    });
                                    chart.update(0);
                                }
                                applyTheme();
                                document.documentElement.addEventListener('cgbod:themechange', () => applyTheme());
                                window.addEventListener('beforeprint', () => applyTheme(true));
                                window.addEventListener('afterprint', () => applyTheme());
                                canvas.closest('[data-trend-content]').addEventListener('corrective:trend-shown', () => {
                                    chart.resize();
                                    chart.update(0);
                                });
                            })();
                        </script>
                    @else
                        <p class="text-muted mb-0">No intake or closure dates match these filters.</p>
                    @endif
                </div>
            @endforeach
        </section>

        <section class="corrective-analysis-panel corrective-analysis-closure" aria-labelledby="corrective-closure-title" data-corrective-graph="closure">
            <h3 id="corrective-closure-title">On-time closure</h3>
            <p class="corrective-period-label">{{ $overview['periods']['activity'] }}</p>
            <p class="corrective-trend-note">Shows how often {{ $recordPlural }} closed in the reporting period met their target date.</p>
            @if($onTime !== null)
                <div class="corrective-closure-content">
                    <div class="corrective-analysis-gauge" style="--on-time: {{ $onTime * 1.8 }}deg">
                        <strong class="overview-closure-percent">{{ $onTime }}%</strong>
                    </div>
                    <p class="overview-closure-caption">{{ number_format($overview['onTime']) }} of {{ number_format($overview['closedWithDates']) }} closed on time</p>
                    <dl class="corrective-closure-summary">
                        <div>
                            <dt>Closed on time</dt>
                            <dd>{{ number_format($overview['onTime']) }}</dd>
                        </div>
                        <div>
                            <dt>Closed after target</dt>
                            <dd>{{ number_format($overview['closedWithDates'] - $overview['onTime']) }}</dd>
                        </div>
                    </dl>
                    <p class="corrective-closure-note">
                        Based on {{ number_format($overview['closedWithDates']) }} {{ $overview['closedWithDates'] === 1 ? $recordSingular : $recordPlural }} closed in this period with a target date.
                        @if($metrics['Closed'] > $overview['closedWithDates'])
                            {{ number_format($metrics['Closed'] - $overview['closedWithDates']) }} without a valid target date excluded.
                        @endif
                    </p>
                </div>
            @else
                <p class="text-muted mb-0">No eligible closures. Both closure and target dates are required.</p>
            @endif
        </section>
    </div>

    <div class="corrective-analysis-section-heading">
        <h2>Current workload</h2>
        <p>{{ $overview['periods']['backlog'] }} · {{ $openedYearLabel }}</p>
    </div>
    <div class="corrective-analysis-grid corrective-current-workload-grid">
        @include('user.corrective.pareto-panel', [
            'paretoGroup' => 'department', 'paretoKey' => 'overdue', 'initialMode' => 'overdue',
            'openCounts' => $openByDepartment, 'lateCounts' => $overdueByDepartment,
        ])
        <section class="corrective-analysis-panel corrective-stage-panel" aria-labelledby="corrective-stages-title" data-corrective-graph="stage">
            <h3 id="corrective-stages-title">Work by stage</h3>
            @if($overview['stages'])
                <div class="corrective-analysis-distribution">
                    <div class="corrective-analysis-ring" style="--stage-chart: conic-gradient({{ implode(',', $slices) }})" aria-hidden="true">
                        <span><strong>{{ number_format($metrics['Open']) }}</strong>Open {{ $recordPlural }}</span>
                    </div>
                    <ul class="corrective-analysis-legend" aria-label="Open record counts and shares by stage">
                        @foreach($overview['stages'] as $stage => $count)
                            <li>
                                <i style="--stage-color: {{ $palette[$loop->index % count($palette)] }}" aria-hidden="true"></i>
                                <span class="corrective-stage-name">{{ $stage }}</span>
                                <strong>{{ number_format($count) }}</strong>
                                <span class="corrective-stage-share">{{ round(100 * $count / max(1, $metrics['Open']), 1) }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <p class="text-muted mb-0">No open {{ $recordPlural }} match these filters.</p>
            @endif
        </section>

    </div>

    <div class="corrective-analysis-grid corrective-workload-grid">
        <section class="corrective-analysis-panel" aria-labelledby="corrective-aging-title" data-corrective-graph="aging">
            <h3 id="corrective-aging-title">Overdue aging</h3>
            <p class="corrective-period-label">{{ $overview['periods']['backlog'] }} · {{ $openedYearLabel }}</p>
            <p class="corrective-workload-caption">Open {{ $recordPlural }} grouped by days past their target date.</p>
            @if($metrics['Overdue'] && !empty($overview['aging']))
                <ul class="corrective-aging-columns" aria-label="Overdue record count by age">
                    @foreach($overview['aging'] as $range => $count)
                        <li>
                            <span class="corrective-aging-range">{{ $range }}</span>
                            <strong>{{ number_format($count) }}</strong>
                            <span class="corrective-aging-column" aria-hidden="true">
                                <i style="--aging-height: {{ 100 * $count / max($overview['aging']) }}%"></i>
                            </span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ $metricLinks['Overdue'] }}">View overdue queue <span aria-hidden="true">→</span></a>
            @else
                <p class="corrective-workload-caption mb-0">No overdue {{ $recordPlural }} in this view.</p>
            @endif
        </section>
        <section class="corrective-analysis-panel corrective-median-panel" aria-labelledby="corrective-median-title" data-corrective-graph="median">
            <h3 id="corrective-median-title">Median days to close</h3>
            <p class="corrective-period-label">{{ $overview['periods']['activity'] }}</p>
            <p class="corrective-workload-caption">Typical time from opening a record to closing it.</p>
            @if(isset($overview['medianClosureDays']))
                <p class="corrective-median-value">
                    <strong>{{ number_format($overview['medianClosureDays'], floor($overview['medianClosureDays']) == $overview['medianClosureDays'] ? 0 : 1) }}</strong>
                    <span>{{ $overview['medianClosureDays'] == 1 ? 'day' : 'days' }}</span>
                </p>
                <p class="corrective-workload-caption mb-0">
                    Based on {{ number_format($overview['closureSampleSize']) }} {{ $overview['closureSampleSize'] === 1 ? $recordSingular : $recordPlural }} closed in the reporting period with valid opening and closure dates.
                </p>
            @else
                <p class="corrective-workload-caption mb-0">No closures with valid opening and closure dates in this period.</p>
            @endif
        </section>
    </div>

    <div class="corrective-analysis-grid corrective-workload-grid">
        <section class="corrective-analysis-panel" aria-labelledby="corrective-follow-up-title">
            <p class="corrective-analysis-eyebrow">Follow-up</p>
            <h2 id="corrective-follow-up-title">Where attention is needed</h2>
            <ul class="corrective-follow-up">
                @foreach($followUp as $metric => [$label, $description])
                    <li>
                        <a href="{{ $metricLinks[$metric] }}">
                            <strong class="corrective-follow-up-count @if($metric === 'Overdue') corrective-analysis-overdue @endif">{{ number_format($metrics[$metric]) }}</strong>
                            <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
                            <span aria-hidden="true">→</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
        <section class="corrective-analysis-panel" aria-labelledby="corrective-open-department-title" data-corrective-graph="department">
            <p class="corrective-analysis-eyebrow">Department workload</p>
            <h2 id="corrective-open-department-title">Open {{ $recordPlural }} by department</h2>
            @php
                $busiestDepartments = collect($openByDepartment)->filter()->sortDesc()->take(5);
                $largestOpenCount = max(1, $busiestDepartments->max());
            @endphp
            @if($busiestDepartments->isNotEmpty())
                <p class="corrective-workload-caption">Top five departments by open record count.</p>
                <ul class="corrective-department-bars">
                    @foreach($busiestDepartments as $departmentName => $open)
                        <li>
                            <div><span>{{ $departmentName }}</span><strong>{{ number_format($open) }}</strong></div>
                            <div class="corrective-department-track" aria-hidden="true">
                                <span style="--bar-width: {{ 100 * $open / $largestOpenCount }}%"></span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-muted mb-0">No open {{ $recordPlural }} match these filters.</p>
            @endif
        </section>
    </div>
    <div class="corrective-analysis-grid corrective-workload-grid">
        @php
            $counts = $overview['openTypeCounts'] ?? [];
            $overdueCounts = $overview['overdueTypeCounts'] ?? [];
        @endphp
        <section class="corrective-analysis-panel" aria-labelledby="corrective-severity-title" data-corrective-graph="severity">
            <h3 id="corrective-severity-title">Open {{ $recordPlural }} by severity</h3>
            <p class="corrective-workload-caption">Number of open {{ $recordPlural }} at each severity level.</p>
            @if($counts)
                <ul class="corrective-category-bars corrective-category-with-overdue">
                    @foreach($counts as $label => $count)
                        <li data-severity="{{ strtolower($label) }}">
                            <span>{{ $label }}</span>
                            <div class="corrective-department-track" aria-hidden="true">
                                <span style="--bar-width: {{ 100 * $count / max(1, $metrics['Open']) }}%"></span>
                            </div>
                            <strong>{{ number_format($count) }} open · <span class="corrective-analysis-overdue">{{ number_format($overdueCounts[$label] ?? 0) }} overdue</span></strong>
                        </li>
                    @endforeach
                </ul>
                <p class="corrective-workload-caption">
                    {{ number_format($metrics['Open']) }} open {{ $recordPlural }} included.
                    Unassessed means no recognized severity is recorded.
                </p>
            @else
                <p class="corrective-workload-caption">No open {{ $recordPlural }} match this view.</p>
            @endif
            <a href="{{ $metricLinks['Open'] }}">View open {{ $recordPlural }} <span aria-hidden="true">→</span></a>
        </section>
        @include('user.corrective.pareto-panel', [
            'paretoGroup' => $categoryDimension, 'paretoKey' => 'category', 'initialMode' => 'open',
            'openCounts' => $overview['openCategoryCounts'] ?? [],
            'lateCounts' => $overview['overdueCategoryCounts'] ?? [],
        ])
    </div>
    @isset($overview['exceptions'])
        @if($safety ?? null)
            @include($safety->observation ? 'user.safety.hazard-hotspots' : 'user.safety.near-miss-triage')
        @else
            @include('user.corrective.recurrence-overview')
        @endif
    @endisset
</div>
