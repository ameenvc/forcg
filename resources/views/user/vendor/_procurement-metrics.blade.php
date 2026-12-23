<p class="text-muted">{{ $scorecard['from'] }} to {{ $scorecard['to'] }}
    @if($scorecard['freshness']) · Evidence last imported {{ $scorecard['freshness'] }} @endif
</p>
<div class="table-responsive">
    <table class="table risk-module-table mb-2">
        <thead><tr><th scope="col">Indicator</th><th scope="col">Measured result</th><th scope="col">Coverage</th></tr></thead>
        <tbody>
            <tr><th scope="row">On-time delivery</th><td>{{ $scorecard['due'] ? number_format(100 * $scorecard['on_time'] / $scorecard['due'], 1).'%' : 'Insufficient data' }}</td><td>{{ $scorecard['on_time'] }} on time of {{ $scorecard['due'] }} eligible schedules</td></tr>
            @foreach($scorecard['quality'] as $unit => $quality)
                <tr><th scope="row">Rejection rate ({{ $unit }})</th><td>{{ number_format(100 * $quality['rejected'] / $quality['inspected'], 1) }}%</td><td>{{ $quality['rejected'] }} rejected of {{ $quality['inspected'] }} inspected</td></tr>
            @endforeach
            @if(!$scorecard['quality'])<tr><th scope="row">Rejection rate</th><td>Insufficient data</td><td>No inspection quantity</td></tr>@endif
            @if(!empty($scorecard['milestones']['due']))
                <tr><th scope="row">On-time service acceptance</th><td>{{ number_format(100 * $scorecard['milestones']['on_time'] / $scorecard['milestones']['due'], 1) }}%</td><td>{{ $scorecard['milestones']['on_time'] }} on time of {{ $scorecard['milestones']['due'] }} milestones</td></tr>
            @endif
        </tbody>
    </table>
</div>
@if($scorecard['unit_conflicts'])
    <p class="text-danger">{{ $scorecard['unit_conflicts'] }} delivery schedules excluded because receipt and schedule units differ.</p>
@endif
<details>
    <summary>Source references</summary>
    <p class="mb-1">Schedules · {{ implode(', ', array_slice($scorecard['schedule_ids'], 0, 30)) ?: 'None' }}</p>
    <p class="mb-1">Inspections · {{ implode(', ', array_slice($scorecard['inspection_ids'], 0, 30)) ?: 'None' }}</p>
    <p class="mb-0 text-muted">Shows up to 30 references per type. Rules version {{ $scorecard['version'] }}.</p>
</details>
