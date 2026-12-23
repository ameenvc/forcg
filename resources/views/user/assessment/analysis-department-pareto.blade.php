@php
    $itemLabel = $environmental ? 'Aspects' : 'Risks';
    $departmentCounts = $priority['concentration']->filter(fn ($row) => $row->item_count > 0)
        ->groupBy(fn ($row) => $priority['departments'][$row->department] ?? 'Unassigned')
        ->map(fn ($rows) => (int) $rows->sum('item_count'))->all();
    ksort($departmentCounts, SORT_NATURAL | SORT_FLAG_CASE);
    arsort($departmentCounts);
    $chartCounts = array_slice($departmentCounts, 0, 8, true);
    $chartEntries = [];
    foreach ($chartCounts as $name => $count) {
        $chartEntries[] = [(string) $name, $count];
    }
    if (count($departmentCounts) > 8) {
        $chartEntries[] = [(count($departmentCounts) - 8).' other departments', array_sum(array_slice($departmentCounts, 8))];
    }
@endphp
<section class="corrective-analysis-panel" aria-labelledby="assessment-department-counts"
    @if($chartEntries)
        data-department-pareto
        data-chart-src="{{ versionedCache('js/plugins/chart.js/Chart.min.js') }}"
        data-chart-labels-src="{{ versionedCache('js/overview-bar-values.js') }}"
    @endif>
    <h3 id="assessment-department-counts">{{ $itemLabel }} by department</h3>
    <p class="corrective-period-label">{{ $itemLabel }} in this view, grouped by the assessment’s department.</p>
    @if($chartEntries)
        <div class="corrective-analysis-chart" data-workload-pareto hidden>
            <canvas role="img" aria-label="{{ $itemLabel }} by department and cumulative share"
                data-department-counts="{{ json_encode($chartEntries) }}" data-department-label="{{ $itemLabel }}" data-theme-preserve></canvas>
        </div>
        @include('user.risks._analysis_workload_counts', [
            'values' => $departmentCounts,
            'groupLabel' => 'Department',
            'countLabel' => $itemLabel,
            'summary' => 'View all department counts',
        ])
        @once
            <script defer src="{{ versionedCache('js/department-pareto.js') }}"></script>
        @endonce
    @else
        <p class="corrective-period-label">No {{ strtolower($itemLabel) }} match this view.</p>
    @endif
</section>
