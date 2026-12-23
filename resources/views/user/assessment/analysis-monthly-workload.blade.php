<section class="corrective-analysis-panel assessment-insights-section">
    <h3>Decisions by month</h3>
    <p>{{ $environmental ? 'Review, approval and archive events by decision date.' : 'Review and archive events by decision date.' }}</p>
    @if($priority['decisions']->isNotEmpty())
        @php($decisionPeak = max(1, (int) $priority['decisions']->max(function ($month) use ($environmental) { return $month->reviewed + ($environmental ? $month->approved : 0); })))
        <div class="assessment-month-chart assessment-overview-decisions" aria-hidden="true">
            @foreach($priority['decisions'] as $month)
                <div>
                    <span>{{ $month->period }}</span>
                    <div class="assessment-overview-decision-track">
                        <i style="width:{{ 100 * $month->reviewed / $decisionPeak }}%"></i>
                        @if($environmental)<i style="width:{{ 100 * $month->approved / $decisionPeak }}%"></i>@endif
                    </div>
                    <strong>{{ $month->reviewed + ($environmental ? $month->approved : 0) }}</strong>
                </div>
            @endforeach
        </div>
        <p class="small">Reviewed in blue @if($environmental) · Approved in green @endif</p>
    @endif
    <details class="corrective-trend-counts">
        <summary>View monthly counts</summary>
        <div class="table-responsive">
            <table class="table assessment-register table-vcenter">
                <thead><tr><th scope="col">Month</th><th scope="col">Reviewed</th>@if($environmental)<th scope="col">Approved</th>@endif<th scope="col">Returned</th><th scope="col">Archived</th></tr></thead>
                <tbody>
                @forelse($priority['decisions'] as $month)
                    <tr><th scope="row">{{ $month->period }}</th><td>{{ $month->reviewed }}</td>@if($environmental)<td>{{ $month->approved }}</td>@endif<td>{{ $month->returned }}</td><td>{{ $month->archived }}</td></tr>
                @empty
                    <tr><td colspan="{{ $environmental ? 5 : 4 }}">No decisions recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </details>
</section>

<section class="corrective-analysis-panel assessment-insights-section">
    <h3>Assessments by month created</h3>
    <p>Latest 12 months with recorded assessments.</p>
    @if($priority['monthly']->isNotEmpty())
        @php($monthPeak = max(1, (int) $priority['monthly']->max('assessments')))
        <div class="assessment-month-chart" aria-hidden="true">
            @foreach($priority['monthly'] as $entry)
                <div><span>{{ $entry->period }}</span><div><i style="width:{{ (int) $entry->assessments * 100 / $monthPeak }}%"></i></div><strong>{{ $entry->assessments }}</strong></div>
            @endforeach
        </div>
    @endif
    <details class="corrective-trend-counts">
        <summary>View monthly counts</summary>
        <div class="table-responsive">
            <table class="table assessment-register">
                <thead><tr><th scope="col">Month</th><th scope="col">Assessments</th><th scope="col">{{ $highLabel }}</th><th scope="col">Pending review</th></tr></thead>
                <tbody>
                @forelse($priority['monthly'] as $entry)
                    <tr><th scope="row">{{ $entry->period }}</th><td>{{ $entry->assessments }}</td><td>{{ $entry->high_count }}</td><td>{{ $entry->pending }}</td></tr>
                @empty
                    <tr><td colspan="4">No dated assessments match these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </details>
</section>
