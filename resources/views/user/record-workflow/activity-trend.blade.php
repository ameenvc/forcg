<section class="corrective-analysis-panel" aria-labelledby="{{ $module }}-trend-title" data-incident-trend>
    <div class="corrective-trend-heading">
        <h3 id="{{ $module }}-trend-title" data-incident-trend-title>{{ $chart['title'] }}</h3>
        <div class="corrective-trend-switch corrective-pareto-switch d-print-none" role="group" aria-label="Trend period">
            <button type="button" data-incident-period="monthly" aria-pressed="true">Monthly</button>
            <button type="button" data-incident-period="yearly" aria-pressed="false">Yearly</button>
        </div>
    </div>
    <p class="corrective-period-label" data-incident-trend-period>{{ $chart['note'] }}</p>
    <div class="corrective-analysis-chart">
        <canvas data-operational-chart="{{ $chartId }}" role="img" aria-labelledby="{{ $module }}-trend-title"></canvas>
    </div>
    <details class="corrective-trend-counts">
        <summary>View period counts</summary>
        @foreach(['monthly' => $chart, 'yearly' => $chart['yearly']] as $mode => $definition)
            <div data-incident-period-counts="{{ $mode }}" @if($mode === 'yearly') hidden @endif>
                @include('user.record-workflow.operational-chart-counts', ['chart' => $definition, 'categoryLabel' => 'Period'])
            </div>
        @endforeach
    </details>
</section>
