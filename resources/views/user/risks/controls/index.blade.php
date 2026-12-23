@extends('layouts.backend')
@section('content')
@include('shared.forms.risk-assets')
<link rel="stylesheet" href="{{ asset('css/risk-tables.css') }}?v={{ filemtime(public_path('css/risk-tables.css')) }}">
<div class="content risk-form-page risk-form-shell risk-module-page risk-monitoring-page">
@include('shared.forms.risk-page-header',['formTitle'=>'Risk controls & testing','formBackUrl'=>$risk?route('risk.detail',$risk->Rid):route('risk.index'),'formBackLabel'=>$risk?'Risk details':'Risk register','formRecord'=>$risk])
<div class="block block-rounded"><div class="block-content">
@if(!$ready)<p role="status">Control testing is not available yet. Contact your administrator to enable it.</p>
@else
@if($risk && $risk->action_status!=='Closed' && app(\App\Services\ModuleWorkflowAccess::class)->risk($risk,'edit'))<div class="risk-form-actions"><a class="btn btn-primary" href="{{ route('risk.controls.create',['risk'=>$risk->Rid]) }}"><i class="fa fa-plus" aria-hidden="true"></i> Add control</a></div>@elseif(!$risk)<p>Open a risk record to add its controls and testing plan.</p>@endif
@include('shared.forms.monitoring-filters',['filterSearchId'=>'control-search','filterStateId'=>'control-state','filterSearchLabel'=>'Search controls or risks'])
<div class="table-responsive"><table class="table risk-module-table"><thead><tr><th>Control &amp; risk</th><th>Current testing status</th><th>Last reviewed outcome</th><th>Next test due</th><th>Actions</th></tr></thead><tbody>
@forelse($controls as $control)<tr><td><a href="{{ route('risk.controls.show',$control->id) }}">{{ $control->name }}</a><small class="d-block">{{ $control->grp_id }} · {{ $control->riskname }}</small></td><td>{{ ucfirst(str_replace('_',' ',$control->summary['state'])) }}@if($control->summary['latest'])<small class="d-block">Reported: {{ str_replace('_',' ',$control->summary['latest']->outcome) }}</small>@endif</td><td>{{ $control->summary['accepted']?ucfirst(str_replace('_',' ',$control->summary['accepted']->outcome)):'No reviewed test for this definition' }}</td><td>{{ in_array($control->summary['state'],['archived','risk closed'])?'—':$control->summary['due'] }}@if($control->summary['overdue'])<strong class="d-block text-danger">Testing overdue</strong>@endif</td><td><a class="btn btn-sm btn-outline-primary module-row-icon" href="{{ route('risk.controls.show',$control->id) }}" title="View control" aria-label="View control {{ $control->name }}"><i class="far fa-eye" aria-hidden="true"></i></a></td></tr>@empty<tr><td colspan="5">No controls in this view. Existing narrative controls remain in the risk record.</td></tr>@endforelse
</tbody></table></div><p>Showing {{ $controls->firstItem()??0 }}–{{ $controls->lastItem()??0 }} of {{ $controls->total() }} controls</p>{{ $controls->links('shared.tables.pagination') }}
@endif
</div></div></div>
@endsection
