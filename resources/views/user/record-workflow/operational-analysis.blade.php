@extends('layouts.backend')
@section('record-workflow-module', $module)
@section('record-workflow-title', $title)
@if(isset($calibrationOverview))
    @section('record-workflow-analysis', 'true')
@endif
@section('exportadd')
@include('user.record-workflow.analysis-export-controls')
@unless(isset($calibrationOverview))
<a href="{{ $registerUrl }}" class="btn btn-outline-primary risk-header-button">Open register</a>
@endunless
@endsection

@section('content')
<link rel="stylesheet" href="{{ asset('css/safety-workspace.css') }}?v={{ filemtime(public_path('css/safety-workspace.css')) }}">
@php
    $useOverviewStyle = $module === 'incident' || isset($calibrationOverview);
@endphp
@if(isset($calibrationOverview))
<link rel="stylesheet" href="{{ versionedCache('css/corrective-analysis.css') }}">
@endif
@if($useOverviewStyle)
<script src="{{ asset('js/plugins/chart.js/Chart.min.js') }}"></script>
<script src="{{ versionedCache('js/overview-bar-values.js') }}"></script>
@endif
<div class="safety-analysis operational-dashboard {{ $useOverviewStyle ? 'record-workflow' : '' }}{{ isset($calibrationOverview) ? ' calibration-analysis' : '' }}" data-operational-analysis>
    @isset($incidentOverview)
        @include('user.incident.analysis-workload')
    @elseif(isset($calibrationOverview))
        @include('user.calibration.analysis-workload')
    @else
    @include('shared.forms.analysis-toolbar')
    <section class="safety-analysis-overview" aria-label="{{ $title }} overview">
        <dl class="record-analysis-metrics mb-0">
            @foreach($metrics as $label => $count)
                <div>
                    <dt>
                        @if(isset($metricLinks[$label]))
                            <a href="{{ $metricLinks[$label] }}">{{ $label }}</a>
                        @else
                            {{ $label }}
                        @endif
                    </dt>
                    <dd>{{ number_format($count) }}@if($label === 'Within calibration date' && isset($coveragePercent)) <small>({{ $coveragePercent }}%)</small>@endif</dd>
                </div>
            @endforeach
        </dl>
    </section>
    @endisset

    @php
        $chartId = 0;
        $dashboardCharts = collect($sections)->collapse()->values()->all();
    @endphp
    @foreach($sections as $section => $charts)
        <section class="safety-analysis-section" aria-labelledby="analysis-section-{{ $loop->index }}">
            <h2 id="analysis-section-{{ $loop->index }}">{{ $section }}</h2>
            <div class="safety-analysis-grid{{ $useOverviewStyle ? ' corrective-analysis-overview corrective-analysis-grid corrective-workload-grid overview-chart-grid' : '' }}">
                @foreach($charts as $chart)
                    @php
                        $chartId++;
                        $hasRecords = collect($chart['series'])->flatten()->sum() > 0;
                    @endphp
                    @if(isset($chart['yearly']))
                        @include('user.record-workflow.activity-trend')
                        @continue
                    @elseif($chart['type'] === 'ranked')
                        @include('user.record-workflow.ranked-counts', ['rankedTitleId' => 'operational-chart-'.$chartId])
                        @continue
                    @elseif($chart['type'] === 'stage-distribution')
                        @include('user.record-workflow.overview-distribution', [
                            'distributionId' => 'operational-chart-'.$chartId, 'distributionTitle' => $chart['title'],
                            'distributionUnit' => $module === 'incident' ? 'recorded incidents' : 'instruments',
                            'distributionColors' => isset($calibrationOverview) ? [
                                'Calibrated' => '#3b9e86', 'Expired' => '#d45870', 'Due within 30 days' => '#e6b04b',
                                'Under Calibration' => '#596bb0', 'Not Calibrated' => '#8167a4',
                                'No due date' => '#8e9bb1', 'Obsolete' => '#657089',
                            ] : [],
                        ])
                        @continue
                    @elseif($chart['type'] === 'investigation-follow-up')
                        @include('user.incident.investigation-follow-up')
                        @continue
                    @elseif($chart['type'] === 'weekday-pareto')
                        @include('user.corrective.pareto-panel', [
                            'paretoGroup' => 'weekday', 'paretoKey' => 'incident-weekday', 'initialMode' => 'open',
                            'openCounts' => array_combine($chart['labels'], $chart['series']['Records']),
                            'lateCounts' => [], 'paretoFixedLabel' => 'Incidents',
                        ])
                        @continue
                    @endif
                    <article class="{{ $useOverviewStyle ? 'corrective-analysis-panel' : 'safety-analysis-panel' }}">
                        <header @unless($useOverviewStyle) class="safety-analysis-panel-heading" @endunless>
                            <h3 id="operational-chart-{{ $chartId }}">{{ $chart['title'] }}</h3>
                        </header>
                        @if($chart['note'])
                            <p class="{{ $useOverviewStyle ? 'corrective-period-label' : 'operational-chart-note' }}">{{ $chart['note'] }}</p>
                        @endif
                        @if($hasRecords)
                            <div @if($useOverviewStyle) class="corrective-analysis-chart" @else data-safety-chart @endif>
                                <canvas data-operational-chart="{{ $chartId }}" @if($useOverviewStyle) data-operational-overview-chart @endif @if($module === 'incident') data-incident-bars @endif role="img" aria-labelledby="operational-chart-{{ $chartId }}"></canvas>
                            </div>
                            <details class="{{ $useOverviewStyle ? 'corrective-trend-counts' : 'safety-chart-data' }}">
                                <summary>{{ $useOverviewStyle ? 'View chart counts' : 'View chart data' }}</summary>
                                @include('user.record-workflow.operational-chart-counts', ['categoryLabel' => 'Category'])
                            </details>
                        @else
                            <p class="operational-chart-note operational-chart-empty">No records for this chart.</p>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
<table data-analysis-export-table hidden>
    <thead><tr><th>Breakdown</th><th>Category</th><th>Series</th><th>Records</th></tr></thead>
    <tbody>
        @isset($calibrationOverview)
            @php
                $scope = 'As of '.$calibrationOverview['asOf'].' · '.($calibrationOverview['year'] ? 'Created in '.$calibrationOverview['year'] : 'All creation years');
            @endphp
            @foreach($metrics as $label => $count)
                <tr><td>Calibration workload</td><td>{{ $label }}</td><td>{{ $scope }}</td><td>{{ $count }}</td></tr>
            @endforeach
            @foreach($calibrationOverview['groups'] as $label => $group)
                <tr><td>Renewal priorities</td><td>{{ $label }}</td><td>{{ $scope }}</td><td>{{ $group['count'] }}</td></tr>
            @endforeach
            <tr><td>Calibration coverage</td><td>Within calibration date</td><td>{{ $scope }}</td><td>{{ $calibrationOverview['valid'] }}</td></tr>
            <tr><td>Calibration coverage</td><td>Non-obsolete instruments</td><td>{{ $scope }}</td><td>{{ $calibrationOverview['active'] }}</td></tr>
        @endisset
        @isset($incidentOverview)
            @php
                $scope = $incidentOverview['year'] ? 'Created in '.$incidentOverview['year'] : 'All creation years';
                $scope = 'As of '.$incidentOverview['asOf'].' · '.$scope;
            @endphp
            @foreach($incidentOverview['counts'] as $label => $count)
                <tr><td>Incident workload</td><td>{{ $label }}</td><td>{{ $scope }}</td><td>{{ $count }}</td></tr>
            @endforeach
        @endisset
        @foreach($sections as $charts)
            @foreach(collect($charts)->flatMap(fn ($chart) => isset($chart['yearly']) ? [$chart, $chart['yearly']] : [$chart]) as $chart)
                @foreach($chart['series'] as $series => $values)
                    @foreach($chart['labels'] as $index => $label)
                        <tr><td>{{ $chart['title'] }}</td><td>{{ $label }}</td><td>{{ $series }}</td><td>{{ $values[$index] }}</td></tr>
                    @endforeach
                @endforeach
            @endforeach
        @endforeach
    </tbody>
</table>
@if($module === 'calibration')
    @php
        $calibrationDeck = ['metrics' => $metrics + ['Within calibration date' => $calibrationOverview['valid'], 'Non-obsolete instruments' => $calibrationOverview['active']], 'charts' => collect($dashboardCharts)->flatMap(fn ($chart) => isset($chart['yearly']) ? [$chart, $chart['yearly']] : [$chart])->all(), 'scope' => $scope];
    @endphp
    <script type="application/json" data-calibration-analysis-data>@json($calibrationDeck, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
    <script defer src="{{ asset('js/pptxgen.bundle.js') }}"></script>
    <script defer src="{{ asset('js/calibration-analysis-export.js') }}?v={{ filemtime(public_path('js/calibration-analysis-export.js')) }}"></script>
    <p class="calibration-export-status" role="status" data-calibration-analysis-export-status></p>
@endif
@unless($useOverviewStyle)
<script src="{{ asset('js/plugins/chart.js/Chart.min.js') }}"></script>
@endunless
<script>
    (() => {
        if (!window.Chart) return;
        const charts = @json($dashboardCharts);
        const colors = ['#596ac9', '#348478', '#ba596d', '#c78936', '#449baf', '#8d60ae', '#64748b', '#557b35', '#a64c83', '#296fb0', '#905c46', '#607b9a', '#818166'];
        const contrast = getComputedStyle(document.querySelector('.operational-dashboard'));
        const ink = contrast.getPropertyValue('--record-ink').trim() || contrast.color;
        function renderChart(canvas, {title, type, labels, series}, trend = false) {
            const panelColor = name => getComputedStyle(canvas).getPropertyValue(name).trim();
            const auditStyle = trend || canvas.hasAttribute('data-operational-overview-chart');
            const textColor = auditStyle ? panelColor('--corrective-ink') || ink : ink;
            const gridColor = panelColor('--corrective-border');
            const trendColor = document.documentElement.dataset.riskTheme === 'dark' ? '#a2b2ff' : '#5364b5';
            const aging = ['Overdue corrective action aging', 'Expired calibration aging'].includes(title);
            const color = index => auditStyle && Object.keys(series).length === 1
                ? (aging ? panelColor('--corrective-coral') : trendColor)
                : colors[index % colors.length];
            const doughnut = type === 'doughnut';
            const horizontal = type === 'horizontalBar';
            const line = type === 'line';
            const stacked = Object.keys(series).length > 1;
            if (horizontal) {
                canvas.parentElement.style.setProperty('--analysis-chart-height', Math.max(250, labels.length * 27 + 60) + 'px');
            }
            const datasets = Object.entries(series).map(([label, data], index) => ({
                label,
                data,
                backgroundColor: doughnut ? labels.map((_, i) => color(i)) : color(index),
                borderColor: color(index),
                borderWidth: line ? (trend ? 2.5 : 2) : 0,
                pointRadius: auditStyle ? 4 : 3,
                fill: false,
                lineTension: auditStyle ? 0 : 0.15,
                ...(auditStyle ? {maxBarThickness: 36, pointStyle: line ? 'circle' : 'rect'} : {}),
            }));
            const category = {
                stacked,
                gridLines: {display: false},
                ticks: {
                    fontColor: textColor,
                    ...(line && auditStyle ? {maxTicksLimit: 6, maxRotation: 0} : {}),
                    autoSkip: !horizontal,
                    callback: value => String(value).length > 25 ? String(value).slice(0, 24) + '…' : value,
                },
            };
            const quantity = {stacked, ticks: {beginAtZero: true, precision: 0, fontColor: textColor},
                ...(auditStyle ? {gridLines: {color: gridColor}} : {})};
            if (auditStyle) quantity.ticks.maxTicksLimit = 6;
            return new Chart(canvas, {
                type,
                plugins: auditStyle && type === 'bar' && window.overviewBarValues ? [window.overviewBarValues] : [],
                data: {labels, datasets},
                options: {
                    responsive: true,
                    ...(auditStyle ? {layout: {padding: {top: 13}}} : {}),
                    maintainAspectRatio: false,
                    legend: {display: trend || (line && auditStyle) || doughnut || stacked, position: 'bottom', labels: {usePointStyle: true, boxWidth: 9, fontColor: textColor}},
                    tooltips: {mode: doughnut ? 'nearest' : 'index', intersect: doughnut},
                    ...(doughnut ? {cutoutPercentage: 68} : {
                        scales: {xAxes: [horizontal ? quantity : category], yAxes: [horizontal ? category : quantity]},
                    }),
                },
            });
        }
        document.querySelectorAll('[data-operational-chart]').forEach(canvas => {
            const monthly = charts[Number(canvas.dataset.operationalChart) - 1];
            if (!monthly.yearly) {
                let chart = renderChart(canvas, monthly);
                if (canvas.hasAttribute('data-operational-overview-chart')) {
                    document.documentElement.addEventListener('cgbod:themechange', () => {
                        chart.destroy();
                        chart = renderChart(canvas, monthly);
                    });
                }
                return;
            }
            const panel = canvas.closest('[data-incident-trend]');
            const buttons = panel.querySelectorAll('[data-incident-period]');
            const tables = panel.querySelectorAll('[data-incident-period-counts]');
            let active = 'monthly';
            let chart = renderChart(canvas, monthly, true);
            function renderPeriod() {
                const definition = active === 'yearly' ? monthly.yearly : monthly;
                panel.querySelector('[data-incident-trend-title]').textContent = definition.title;
                panel.querySelector('[data-incident-trend-period]').textContent = definition.note;
                buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.incidentPeriod === active)));
                tables.forEach(table => { table.hidden = table.dataset.incidentPeriodCounts !== active; });
                chart.destroy();
                chart = renderChart(canvas, definition, true);
            }
            buttons.forEach(button => button.addEventListener('click', () => {
                if (active === button.dataset.incidentPeriod) return;
                active = button.dataset.incidentPeriod;
                renderPeriod();
            }));
            document.documentElement.addEventListener('cgbod:themechange', renderPeriod);
        });
    })();
</script>
@endsection
