@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Objective reports','objectivePageKind'=>'table'])
<div class="content objective-module-page"><div class="block block-rounded"><div class="block-content"><div class="table-responsive">
 <table class="table js-dataTable-full"><thead><tr><th>Objective ID</th><th>Objective</th><th>Target</th><th>Achieved</th><th>Target date</th><th>Reports</th></tr></thead><tbody>@foreach($data4 as $record)<tr><td data-search="{{ $record->objective_id }} {{ $record->legacy_reference ?? '' }}">@include('shared.record-reference',['reference'=>$record->objective_id,'referenceUrl'=>route('user.objective.detail',$record->Oid)])</td><td><a href="{{ route('user.objective.detail',$record->Oid) }}">{{ $record->objectives }}</a></td><td>{{ $record->otarget }} {{ $record->unit !== 'No sign' ? $record->unit : '' }}</td><td>{{ $record->oachieved !== null ? $record->oachieved : 'Not reported' }}</td><td>{{ $record->tardate }}</td><td><div class="objective-row-actions"><a class="btn objective-icon-button" href="{{ route('user.objectiveanalysis.getreports',$record->Oid) }}" aria-label="Performance report for {{ $record->objective_id }}"><i class="fa fa-chart-line" aria-hidden="true"></i></a></div></td></tr>@endforeach</tbody></table>
 </div></div></div></div>
</div>
@endsection
