@php($triage = $overview['exceptions'])
<div class="corrective-analysis-grid corrective-workload-grid">
    <section class="corrective-analysis-panel" aria-labelledby="near-miss-triage">
        <h3 id="near-miss-triage">Time to initial review</h3>
        <p class="corrective-workload-caption">{{ $overview['periods']['activity'] }} · Based on reports with a recorded initial review and valid submission date.</p>
        <p><strong>{{ $triage['median'] === null ? '—' : number_format($triage['median'], 1).' days' }}</strong> median · {{ number_format($triage['sample']) }} timed reviews</p>
        <div class="table-responsive">
            <table class="table table-sm mb-2">
                <thead><tr><th scope="col">Reporter type</th><th scope="col">Awaiting triage</th><th scope="col">Timed reviews</th><th scope="col">Median days</th></tr></thead>
                <tbody>
                    @foreach($triage['groups'] as $type => $group)
                        <tr><th scope="row">{{ $type }}</th><td>{{ $group['pending'] }}</td><td>{{ $group['sample'] }}</td><td>{{ $group['median'] === null ? '—' : number_format($group['median'], 1) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('user.record-workflow.exception-records', ['label' => 'Awaiting triage · Oldest first', 'records' => $triage['pending']])
        <p class="corrective-workload-caption">The triage queue respects the backlog creation year.</p>
    </section>
    <section class="corrective-analysis-panel" aria-labelledby="near-miss-reporters">
        <h3 id="near-miss-reporters">Top 10 near miss reporters</h3>
        <form method="get" action="{{ url()->current() }}#near-miss-reporters" class="d-flex flex-wrap align-items-center mb-3" style="gap: 8px">
            @foreach($filters as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <label for="near-miss-reporter-period" class="mb-0">Reporting period</label>
            <select class="form-control w-auto" id="near-miss-reporter-period" name="reporter_period">
                @foreach(['year' => 'Year to date', '30' => 'Last 30 days', '90' => 'Last 90 days', 'all' => 'All time'] as $period => $title)
                    <option value="{{ $period }}" {{ (string) $period === $reporterPeriod ? 'selected' : '' }}>{{ $title }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary" type="submit">Apply</button>
        </form>
        <p class="corrective-workload-caption">Ranked by reports submitted in this period with an identifiable, named reporter. The reporting period is independent of the backlog year.</p>
        @if($triage['reporters'])
            <div class="table-responsive">
                <table class="table table-sm mb-2">
                    <thead><tr><th scope="col">Reporter</th><th scope="col">Type</th><th scope="col">Reports</th></tr></thead>
                    <tbody>
                        @foreach($triage['reporters'] as $reporter)
                            <tr><th scope="row">{{ $reporter['name'] }}</th><td>{{ $reporter['type'] }}</td><td>{{ number_format($reporter['count']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="corrective-workload-caption">No named reporters in this period.</p>
        @endif
    </section>
</div>
