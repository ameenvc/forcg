<section class="corrective-analysis-panel" aria-labelledby="compliance-trend-title" data-compliance-trend>
    <div class="corrective-trend-heading">
        <h3 id="compliance-trend-title" data-compliance-trend-title>Recorded evaluations by month</h3>
        <div class="corrective-trend-switch corrective-pareto-switch d-print-none" role="group" aria-label="Evaluation trend period">
            <button type="button" data-compliance-period="monthly" aria-pressed="true">Monthly</button>
            <button type="button" data-compliance-period="yearly" aria-pressed="false">Yearly</button>
        </div>
    </div>
    <p class="corrective-period-label" data-compliance-trend-period data-monthly="{{ $periods['monthly'] }}" data-yearly="{{ $periods['yearly'] }}">{{ $periods['monthly'] }}</p>
    <p class="corrective-workload-caption">Recorded outcomes for the requirements in view. A requirement can have more than one evaluation.</p>
    <div class="corrective-analysis-chart">
        <canvas data-compliance-chart="evaluationTrend" data-chart-type="line" role="img" aria-labelledby="compliance-trend-title"></canvas>
    </div>
    <details class="corrective-trend-counts">
        <summary>View period counts</summary>
        @foreach(['monthly' => 'evaluationTrend', 'yearly' => 'evaluationTrendYearly'] as $mode => $key)
            <div data-compliance-period-counts="{{ $mode }}" @if($mode === 'yearly') hidden @endif>
                @include('user.record-workflow.operational-chart-counts', [
                    'categoryLabel' => 'Period',
                    'chart' => ['labels' => array_keys($chartData[$key]), 'series' => ['Evaluations' => array_values($chartData[$key])]],
                ])
            </div>
        @endforeach
    </details>
</section>
