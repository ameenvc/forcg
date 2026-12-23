@php
    $rankedDepartments = $departmentObjectives->groupBy('department_id')
        ->map(fn ($objectives) => ['name' => $objectives->first()['department'], 'count' => $objectives->count()])
        ->sortBy('name')->sortByDesc('count')->values();
    $chartCounts = $rankedDepartments->take(8)
        ->map(fn ($department) => [$department['name'], $department['count']]);
    if ($rankedDepartments->count() > 8) {
        $otherDepartments = $rankedDepartments->slice(8);
        $chartCounts->push([$otherDepartments->count().' other departments', $otherDepartments->sum('count')]);
    }
@endphp
<section class="corrective-analysis-panel" aria-labelledby="objective-department-chart-title" data-department-pareto
    data-chart-src="{{ versionedCache('js/plugins/chart.js/Chart.min.js') }}"
    data-chart-labels-src="{{ versionedCache('js/overview-bar-values.js') }}">
    <h2 id="objective-department-chart-title">Objectives by department</h2>
    <p class="corrective-workload-caption">Current objectives by department in the selected year scope.</p>
    @if($chartCounts->isNotEmpty())
        <div class="corrective-analysis-chart" data-workload-pareto hidden>
            <canvas role="img" aria-label="Objective counts by department and cumulative share"
                data-department-counts="{{ $chartCounts->toJson() }}" data-department-label="Objectives" data-theme-preserve></canvas>
        </div>
        <details class="corrective-trend-counts">
            <summary>View all department counts</summary>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th scope="col">Department</th><th scope="col">Objectives</th></tr></thead>
                    <tbody>
                        @foreach($rankedDepartments as $department)
                            <tr><th scope="row">{{ $department['name'] }}</th><td>{{ number_format($department['count']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @else
        <p class="corrective-period-label">No current objectives in this view.</p>
    @endif
</section>
