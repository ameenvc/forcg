<section class="corrective-analysis-panel" aria-labelledby="compliance-expiry-title">
    <h3 id="compliance-expiry-title">Licence expiry horizon</h3>
    <p class="corrective-workload-caption">Each licence appears in one expiry group.</p>
    @if(array_sum($licenceRenewals['buckets']))
        <div class="corrective-analysis-chart"><canvas data-compliance-chart="renewals" data-chart-type="bar" data-chart-semantic="true" role="img" aria-labelledby="compliance-expiry-title"></canvas></div>
        <details class="corrective-trend-counts">
            <summary>View chart counts</summary>
            @include('user.record-workflow.operational-chart-counts', [
                'categoryLabel' => 'Expiry horizon',
                'chart' => ['labels' => array_keys($licenceRenewals['buckets']), 'series' => ['Licences' => array_values($licenceRenewals['buckets'])]],
            ])
        </details>
    @else
        <p class="corrective-workload-caption">No licences or permits recorded.</p>
    @endif
</section>
