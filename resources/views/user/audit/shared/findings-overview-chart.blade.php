@php
    $switchedChart = isset($findingChartMode, $findingChartInitiallyVisible);
    $showTitle = !$switchedChart;
    $closureGauge = $closureGauge ?? false;
    $hasData = count($chart['labels']) && count($chart['series']);
@endphp
<section class="{{ $switchedChart ? 'audit-finding-chart-view' : 'corrective-analysis-panel' }} audit-finding-chart"
    data-audit-chart-panel="{{ $chart['id'] }}"
    @if(isset($chartAnchor)) id="{{ $chartAnchor }}" @endif
    @if($switchedChart) data-audit-finding-mode="{{ $findingChartMode }}" @unless($findingChartInitiallyVisible) hidden @endunless @endif
    @if($showTitle) aria-labelledby="{{ $chart['id'] }}-title" @else aria-label="{{ $chart['title'] }}" @endif>
    @if($showTitle)<h3 id="{{ $chart['id'] }}-title">{{ $chart['title'] }}</h3>@endif
    <label class="corrective-graph-select d-print-none">
        <input type="checkbox" data-audit-chart-select="{{ $chart['id'] }}" aria-label="Include {{ $chart['title'] }} in export"> Include in export
    </label>
    @isset($findingChartPeriod)<p class="corrective-period-label">{{ $findingChartPeriod }}</p>@endisset
    @if($closureGauge)
        <p class="corrective-trend-note">Shows how often findings closed in the reporting period met their target date.</p>
    @endif
    @if($hasData)
        <div class="corrective-analysis-chart audit-finding-chart-frame @if($closureGauge) audit-finding-gauge @endif">
            <canvas data-theme-preserve id="{{ $chart['id'] }}" role="img" aria-label="{{ $chart['title'] }}"></canvas>
            @if($closureGauge)
                <strong class="audit-finding-gauge-value overview-closure-percent">{{ round(100 * $overview['onTime'] / $overview['eligibleClosures']) }}%</strong>
            @endif
        </div>
        @if($closureGauge)
            <p class="overview-closure-caption">{{ number_format($overview['onTime']) }} of {{ number_format($overview['eligibleClosures']) }} closed on time</p>
            <dl class="corrective-closure-summary">
                <div><dt>Closed on time</dt><dd>{{ number_format($overview['onTime']) }}</dd></div>
                <div><dt>Closed after target</dt><dd>{{ number_format($overview['eligibleClosures'] - $overview['onTime']) }}</dd></div>
            </dl>
            <p class="corrective-closure-note">Based on {{ number_format($overview['eligibleClosures']) }} closures with a valid target date.</p>
        @endif
        <details class="corrective-trend-counts audit-chart-data">
            <summary>{{ $chart['id'] === 'findings-overview-monthly' || $chart['id'] === 'findings-overview-yearly' ? 'View period counts' : 'View chart counts' }}</summary>
            <div class="audit-table-scroll">
                <table class="table audit-register-table">
                    <thead><tr><th scope="col">Group</th>@foreach($chart['series'] as $series)<th scope="col">{{ $series['label'] }}</th>@endforeach @if(isset($chart['pareto']))<th scope="col">Cumulative share</th>@endif</tr></thead>
                    <tbody>
                        @foreach($chart['labels'] as $index => $label)
                            <tr><th scope="row">{{ $label }}</th>@foreach($chart['series'] as $series)<td>{{ $series['data'][$index] ?? 0 }}</td>@endforeach @if(isset($chart['pareto']))<td>{{ $chart['pareto'][$index] }}%</td>@endif</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @else
        <p class="text-muted mb-0">{{ $closureGauge ? 'No eligible closures. Both closure and target dates are required.' : 'No matching records available for this graph.' }}</p>
    @endif
</section>
