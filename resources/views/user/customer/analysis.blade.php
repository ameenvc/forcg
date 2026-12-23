@extends('pages.datatables')
@section('content')
@include('user.customer.shared.assets')
<div class="content cs-workspace risk-module-page" data-cs-history data-cs-type-column="1">
    @include('user.customer.shared.header',['csTitle'=>'Satisfaction analysis','csAnalysisExport'=>true])
    @include('user.customer.shared.nav',['csPage'=>'analysis'])
    @component('shared.forms.analysis-toolbar')
<form action="{{ route('customer.analysis') }}" method="GET" class="cs-toolbar cs-analysis-filters">
        <div><label for="analysis-type">Survey type</label><select id="analysis-type" class="form-control" name="type"><option value="">All survey types</option>@foreach($surveyTypes as $key=>$label)<option value="{{ $key }}" {{ ($filters['type'] ?? null) === $key ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
        <div><label for="analysis-from">From</label><input id="analysis-from" class="form-control" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
        <div><label for="analysis-to">To</label><input id="analysis-to" class="form-control" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
        <button type="submit" class="btn btn-primary">Apply filters</button><a href="{{ route('customer.analysis') }}" class="btn btn-outline-secondary">Clear</a>
        @if($errors->any())<p class="text-danger mb-0" role="alert">{{ $errors->first() }}</p>@endif
    </form>
@endcomponent
    <div class="cs-summary" aria-label="Filtered results">
        <div><span>Survey responses</span><strong>{{ $summary->total }}</strong></div>
        <div><span>Average score</span><strong>{{ $summary->average_score === null ? '—' : round((float) $summary->average_score, 2).'%' }}</strong></div>
        <div><span>Poor or below average</span><strong>{{ $summary->below_average ?? 0 }}</strong></div>
    </div>
    <section class="cs-panel">
        <div class="cs-toolbar">
            <label class="register-search"><i class="fa fa-search" aria-hidden="true"></i><span class="sr-only">Search results</span><input type="search" class="form-control" data-cs-search placeholder="Search customer results"></label>
            <label class="cs-rows">Rows <select class="form-control" data-cs-rows><option>10</option><option selected>25</option><option>50</option><option>100</option></select></label>
        </div>
        <div class="table-responsive"><table class="table risk-module-table cs-table" data-cs-history-table>
            <thead><tr><th>Customer</th><th>Survey type</th><th>Responses</th><th>Average score</th><th>Latest response</th></tr></thead>
            <tbody>@foreach($rows as $row)
                <tr><td><a href="{{ route('customer.history',$row->id) }}">{{ $row->customer }}</a></td><td>{{ ucfirst($row->type ?: 'general') }}</td><td>{{ $row->responses }}</td><td data-order="{{ $row->average_score }}">{{ round((float) $row->average_score, 2) }}%</td><td data-order="{{ $row->latest_date }}">{{ \App\Helpers\SafetyDisplay::date($row->latest_date) }}</td></tr>
            @endforeach</tbody>
        </table></div>
    </section>
</div>
@endsection
