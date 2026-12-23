@extends('layouts.backend')
@section('record-workflow-module', $module)
@section('record-workflow-title', $complaint ? 'Complaint analysis' : 'Corrective action analysis')
@section('exportadd')
    @if($complaint)
        @component('shared.forms.dashboard-export', ['exportId' => 'complaint-analysis-export'])
            @foreach(['pdf' => 'PDF', 'excel' => 'Excel'] as $format => $label)
                <a class="dropdown-item" href="{{ url()->current().'?'.http_build_query($filters + ['export' => $format]) }}">{{ $label }}</a>
            @endforeach
        @endcomponent
    @else
        @include('user.corrective.overview-toolbar')
    @endif
@endsection
@section('content')
<section class="record-analysis-card{{ $complaint ? '' : ' corrective-overview-surface' }}">
    @if($complaint)
    @component('shared.forms.analysis-toolbar')
<form method="get" action="{{ url()->current() }}" class="record-analysis-filters">
        <label>Created from <input class="form-control" type="date" name="from" value="{{ $filters['from'] ?? ($overview['periodFrom'] ?? '') }}"></label>
        <label>Created to <input class="form-control" type="date" name="to" value="{{ $filters['to'] ?? ($overview['periodTo'] ?? '') }}"></label>
        <label>Department
            <select class="form-control" name="department">
                <option value="">All departments</option>
                @foreach($departments as $id => $name)
                    <option value="{{ $id }}" @if((int) ($filters['department'] ?? 0) === (int) $id) selected @endif>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn btn-primary risk-header-button">Apply filters</button>
        @if($filters)<a class="btn btn-outline-primary risk-header-button" href="{{ url()->current() }}">Clear filters</a>@endif
    </form>
@endcomponent
    @include('shared.forms.submission-errors')
    @endif
    @unless($complaint)
        <p class="d-print-none" role="status" aria-live="polite" data-corrective-tools-status hidden></p>
        @include('exporting.browser-branding')
        <div class="d-none d-print-block"><h2>Corrective Overview</h2><p>{{ $exportScope }}</p></div>
        @include('user.corrective.analysis-overview')
        @include('user.corrective.overview-tools')
        <script defer src="{{ asset('js/pptxgen.bundle.js') }}"></script>
        <script defer src="{{ versionedCache('js/corrective-overview-tools.js') }}"></script>
    @else
    <dl class="record-analysis-metrics">
        @foreach($metrics as $label => $count)
            <div class="position-relative">
                @if(isset($metricLinks[$label]))
                    <dt><a class="stretched-link" href="{{ $metricLinks[$label] }}">{{ $label }}<span class="sr-only"> in the {{ $complaint ? 'complaint' : 'NCR' }} register</span></a></dt>
                @else
                    <dt>{{ $label }}</dt>
                @endif
                <dd>{{ number_format($count) }}</dd>
            </div>
        @endforeach
    </dl>
    <div class="record-analysis-charts">
        @include('user.record-workflow.analysis-chart', ['chartId' => 'monthly-intake', 'chartTitle' => 'Monthly intake', 'chartValues' => $intake, 'chartNote' => 'Latest 12 months with records in this view.'])
        @include('user.record-workflow.analysis-chart', ['chartId' => 'closure-evidence', 'chartTitle' => 'Closure evidence', 'chartValues' => $metrics['Closed'] ? $closureEvidence : [], 'chartNote' => 'Closed records with or without structured evidence.'])
        @include('user.record-workflow.analysis-chart', ['chartId' => 'department-open', 'chartTitle' => 'Open work by department', 'chartValues' => $openByDepartment])
        @include('user.record-workflow.analysis-chart', ['chartId' => 'department-overdue', 'chartTitle' => 'Overdue work by department', 'chartValues' => $overdueByDepartment, 'chartTone' => 'overdue'])
        @foreach($extraCharts as $chartId => [$chartTitle, $chartValues])
            @include('user.record-workflow.analysis-chart', compact('chartId', 'chartTitle', 'chartValues'))
        @endforeach
    </div>
    <div class="record-analysis-breakdown">
        <section aria-labelledby="record-analysis-stage">
            <h2 id="record-analysis-stage" class="h5">Workflow stages</h2>
            <table class="table record-register-table">
                <thead><tr><th scope="col">Stage</th><th scope="col">Records</th></tr></thead>
                <tbody>
                    @forelse($stages as $stage => $count)
                        <tr>
                            <th scope="row">{{ $stage }}</th>
                            <td><span>{{ number_format($count) }}</span><progress class="record-analysis-bar" max="{{ max($stages) }}" value="{{ $count }}" aria-hidden="true"></progress></td>
                        </tr>
                    @empty
                        <tr><td colspan="2">No records match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        <section aria-labelledby="record-analysis-department">
            <h2 id="record-analysis-department" class="h5">By department</h2>
            <div class="table-responsive">
                <table class="table record-register-table">
                    <thead><tr><th scope="col">Department</th><th scope="col">Open</th><th scope="col">Overdue</th><th scope="col">Closed</th></tr></thead>
                    <tbody>
                        @forelse($byDepartment as $name => $counts)
                            <tr><th scope="row">{{ $name }}</th>@foreach($counts as $count)<td>{{ number_format($count) }}</td>@endforeach</tr>
                        @empty
                            <tr><td colspan="4">No records match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    @endunless
</section>
@endsection
