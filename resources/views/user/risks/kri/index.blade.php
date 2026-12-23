@extends('layouts.backend')
@section('content')
@include('shared.forms.risk-assets')
<link rel="stylesheet" href="{{ asset('css/risk-tables.css') }}?v={{ filemtime(public_path('css/risk-tables.css')) }}">
<div class="content risk-form-page risk-form-shell risk-module-page risk-monitoring-page">
@include('shared.forms.risk-page-header',['formTitle'=>'Key risk indicators','formBackUrl'=>$risk?route('risk.detail',$risk->Rid):route('risk.index'),'formBackLabel'=>$risk?'Risk details':'Risk register','formRecord'=>$risk])
<div class="block block-rounded"><div class="block-content">
@if(!$ready)<p role="status">Indicator monitoring is not available yet. Contact your administrator to enable it.</p>
@else
<div class="risk-form-actions">
@if($risk && $risk->action_status!=='Closed' && app(\App\Services\ModuleWorkflowAccess::class)->risk($risk,'edit'))<a class="btn btn-primary" href="{{ route('risk.kri.create',['risk'=>$risk->Rid]) }}"><i class="fa fa-plus" aria-hidden="true"></i> Add indicator</a>@elseif(!$risk)<p>Open a risk record to add an indicator linked to that risk.</p>@endif
</div>
@include('shared.forms.monitoring-filters',['filterSearchId'=>'kri-search','filterStateId'=>'kri-state','filterSearchLabel'=>'Search indicators or risks'])
<div class="table-responsive"><table class="table risk-module-table"><thead><tr><th>Indicator &amp; risk</th><th>Latest reading</th><th>Status</th><th>Next reading due</th><th>Actions</th></tr></thead><tbody>
@forelse($indicators as $indicator)<tr><td><a href="{{ route('risk.kri.show',$indicator->id) }}">{{ $indicator->name }}</a><small class="d-block">{{ $indicator->grp_id }} · {{ $indicator->riskname }}</small></td><td>{{ $indicator->summary['reading']->value ?? 'Not recorded' }} {{ $indicator->summary['reading_unit'] }}@if($indicator->summary['reading'])<small class="d-block">{{ $indicator->summary['reading']->observed_on }}</small>@endif</td><td><span class="kri-state kri-{{ str_replace(' ','-',$indicator->summary['status']) }}">{{ ucfirst($indicator->summary['status']) }}</span></td><td>{{ ($indicator->archived||$indicator->summary['status']==='risk closed')?'—':$indicator->summary['due'] }}@if($indicator->summary['overdue'])<strong class="d-block text-danger">Reading overdue</strong>@endif</td><td><a class="btn btn-sm btn-outline-primary module-row-icon" href="{{ route('risk.kri.show',$indicator->id) }}" aria-label="View indicator {{ $indicator->name }}" title="View indicator"><i class="far fa-eye" aria-hidden="true"></i></a></td></tr>
@empty<tr><td colspan="5">No indicators in this view. Add indicators from the relevant risk’s details.</td></tr>@endforelse
</tbody></table></div>
<p>Showing {{ $indicators->firstItem()??0 }}–{{ $indicators->lastItem()??0 }} of {{ $indicators->total() }} indicators</p>{{ $indicators->links('shared.tables.pagination') }}
@endif
</div></div></div>
@endsection
