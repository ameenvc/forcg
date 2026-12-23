<section class="corrective-analysis-panel" aria-labelledby="objective-performance-trend">
    <h2 id="objective-performance-trend">Performance trend</h2>
    <p class="corrective-workload-caption">Share meeting target in the latest 12 months with assessed results. Results are grouped by reporting period end month.</p>
    @forelse(($snapshot['trend'] ?? collect()) as $month => $result)
        @php $share = round(100 * $result['met'] / $result['assessed']); @endphp
        <div class="objective-chart-row">
            <span>{{ \Carbon\Carbon::parse($month.'-01')->format('M Y') }}</span>
            <strong>{{ $share }}% · {{ number_format($result['met']) }} of {{ number_format($result['assessed']) }} assessed</strong>
            <span class="objective-chart-track" aria-hidden="true">
                <span class="objective-chart-fill objective-fill-met" style="width:{{ $share }}%"></span>
            </span>
        </div>
    @empty
        <p class="corrective-period-label">No assessed results in this view.</p>
    @endforelse
</section>
