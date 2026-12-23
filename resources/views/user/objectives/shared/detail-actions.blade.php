@php $mayManageCycle=app(\App\Services\ObjectiveCycleService::class)->mayManage($objective); @endphp
@php
    $access = app(\App\Services\ModuleWorkflowAccess::class);
    $workflow = app(\App\Services\ObjectiveWorkflow::class)->present($objective);
@endphp
@include('user.objectives.shared.direct-decisions')
@if(app(\App\Services\ModuleWorkflowAccess::class)->objective($objective,'report'))<a class="btn objective-primary" href="{{ url('/user/objectives/add?val='.$objective->Oid) }}"><i class="fa fa-plus" aria-hidden="true"></i>Record results</a>@endif
<a class="btn objective-secondary" href="{{ url('/user/objectives/viewreport/'.$objective->Oid) }}" data-performance-preview="{{ url('/user/objectives/viewreport/'.$objective->Oid) }}?preview=1" aria-haspopup="dialog"><i class="fa fa-chart-line" aria-hidden="true"></i>Performance</a>
<a class="btn objective-secondary objective-detail-icon" href="{{ route('user.objective.exportPdf',$objective->Oid) }}" aria-label="Export objective PDF" title="Export PDF"><i class="far fa-file-pdf" aria-hidden="true"></i></a>
<button type="button" class="btn objective-secondary objective-detail-icon" data-objective-detail-excel aria-label="Export objective Excel" title="Export Excel"><i class="far fa-file-excel" aria-hidden="true"></i></button>
<div class="dropdown"><button class="btn objective-secondary objective-detail-icon" type="button" id="objective-record-more" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="More objective actions" title="More actions"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button><div class="dropdown-menu dropdown-menu-right" aria-labelledby="objective-record-more">
 @if(in_array($workflow['action'], ['review','approve'], true) && $access->objective($objective,$workflow['action']))
    <a class="dropdown-item" href="{{ url('/user/objectives/'.$workflow['action'].'?val='.$objective->Oid) }}"><i class="fa fa-check mr-2" aria-hidden="true"></i>{{ $workflow['label'] }}</a>
 @endif
 @if($mayManageCycle)<a class="dropdown-item" href="{{ route('objectives.cycle.edit',$objective->Oid) }}"><i class="far fa-calendar-alt mr-2" aria-hidden="true"></i>Manage cycle &amp; series</a>@endif
 @if($objective->objective_series_key)<a class="dropdown-item" href="{{ route('objectives.portfolio',['period'=>'all','series'=>$objective->objective_series_key]) }}"><i class="fa fa-history mr-2" aria-hidden="true"></i>View linked cycles</a>@endif
 <a class="dropdown-item" href="{{ url('/user/objectives/repeat?val='.$objective->Oid) }}"><i class="far fa-copy mr-2" aria-hidden="true"></i>Repeat for another cycle</a>
</div></div>
