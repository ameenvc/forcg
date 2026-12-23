@extends('pages.datatables')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page objective-register-shell">
@include('user.objectives.shared.header',['objectivePageTitle'=>'Objectives','objectivePageKind'=>'table','objectiveGlobalPage'=>true,'objectiveShowAi'=>false,'objectiveNav'=>'overview'])
@php
 $insightScope=array_intersect_key($filters ?? [],array_flip(['department','year','period','series']));
 $insightLink=function($metric=null,$department=null)use($insightScope){return route('objectives.portfolio',array_filter(array_merge($insightScope,['metric'=>$metric],$department!==null?['department'=>$department]:[]),function($value){return $value!==null && $value!=='';}));};
@endphp

<div class="content objective-module-page objective-overview">
 @foreach(['errmsg'=>'danger','msg'=>'primary'] as $key=>$tone)@if(Session::has($key))<div class="alert alert-{{ $tone }}">{{ Session::get($key) }}</div>@endif @endforeach
 <section class="block block-rounded"><div class="block-content">
  <div class="objective-directory-toolbar"><div><h2 class="sr-only">Department overview</h2></div><div class="objective-directory-tools"><div class="objective-directory-search"><label class="sr-only" for="objective-department-search">Search departments</label><i class="fa fa-search" aria-hidden="true"></i><input class="form-control" id="objective-department-search" type="search" placeholder="Search departments…"></div><label class="sr-only" for="objective-department-scope">Department view</label><select id="objective-department-scope" class="form-control"><option value="active">With objectives</option><option value="attention">Needs attention</option><option value="all">All departments</option></select></div></div>
  <div class="objective-overview-scope" aria-label="Objective scope and summary">
 @include('user.objectives.insights.cycle-navigation',['cycleBaseUrl'=>route('user.objectives.folders')])
 <div class="objective-summary-strip">
  @foreach(['pending'=>'Awaiting decisions','unreported'=>'Approved without results'] as $key=>$label)<a href="{{ $insightLink($key==='total'?null:$key) }}"><span>{{ $label }}</span><strong>{{ $snapshot['totals'][$key] }}</strong><i class="fa fa-arrow-right" aria-hidden="true"></i></a>@endforeach
 </div>
  </div>
  <div class="objective-overview-labels" aria-hidden="true"><span>Department</span><span>Objectives</span><span>Awaiting decisions</span><span>Period target met</span><span>Needs attention</span><span>Last updated</span><span></span></div>
  <div class="objective-overview-list">
   @foreach($snapshot['departments'] as $department)
   @php $counts=$department['counts'];$attention=$counts['total']-$counts['met'];$counts['attention']=$attention;$departmentUrl=$department['id'] ? url('/user/objectives/listofobjectives/'.rawurlencode($department['name']).($type ? '/'.$type : '')).'?'.http_build_query(['period'=>$snapshot['period']]) : $insightLink(); @endphp
   <article class="objective-overview-row" data-objective-department="{{ mb_strtolower($department['name']) }}" data-count="{{ $counts['total'] }}" data-attention="{{ $attention }}" @if(!$counts['total'])hidden @endif>
    <div class="objective-department-name"><span class="objective-header-icon" aria-hidden="true"><i class="fa fa-building"></i></span><div><h3>@if($department['id'])<a href="{{ $departmentUrl }}">{{ $department['name'] }}</a>@else{{ $department['name'] }}@endif</h3>@if($department['id'])<a class="objective-structure-link" href="{{ url('/user/objects/getsubdivsionfolder/'.rawurlencode($department['name']).($type ? '/'.$type : '')).'?'.http_build_query(['period'=>$snapshot['period']]) }}">Divisions &amp; subdivisions</a>@endif</div></div>
    @foreach(['total'=>'Objectives','pending'=>'Awaiting decisions','met'=>'Period target met','attention'=>'Needs attention'] as $key=>$label)<div class="objective-department-metric" data-label="{{ $label }}">@if($department['id'] && $counts[$key])<a class="objective-metric-{{ $key }}" href="{{ $insightLink($key==='total'?null:$key,$department['id']) }}" aria-label="{{ $department['name'] }}: {{ $counts[$key] }} {{ strtolower($label) }}">{{ $counts[$key] }}</a>@else<span>{{ $counts[$key] }}</span>@endif</div>@endforeach
    <div class="objective-last-update" data-label="Last updated">{{ $department['last_update'] ? date('d M Y',strtotime($department['last_update'])) : 'No recorded updates' }}</div>
    <a class="btn objective-secondary objective-open-department" href="{{ $departmentUrl }}" aria-label="Open {{ $department['name'] }} objectives">Open <i class="fa fa-arrow-right ml-1" aria-hidden="true"></i></a>
   </article>
   @endforeach
  </div><p id="objective-department-empty" @if($snapshot['totals']['total'])hidden @endif>@if(!$snapshot['totals']['total'] && $snapshot['period']==='current')@if($snapshot['cycle_summary']['all'])No current-cycle objectives in this scope. Existing records remain available under Historical or All cycles. Open a record and use Repeat to start a new cycle.@else No objectives have been recorded yet. Add your first objective to start this cycle.@endif @else No matching departments. Try “All departments” or clear your search.@endif</p>
 <div class="objective-cycle-totals"><span>Across all cycles:</span><a href="{{ route('objectives.portfolio',['period'=>'all']) }}"><strong>{{ $snapshot['cycle_summary']['all'] }}</strong> cycle records</a><a href="{{ route('objectives.portfolio',['period'=>'historical']) }}"><strong>{{ $snapshot['cycle_summary']['historical'] }}</strong> historical records</a><span><strong>{{ $snapshot['cycle_summary']['unique'] }}</strong> distinct objectives</span><span><strong>{{ $snapshot['cycle_summary']['recurring'] }}</strong> recurring series</span></div>
  <p class="objective-method-note">Period results apply to approved objectives with a numeric reported actual and target, and a recorded increase/decrease direction. Needs attention includes unfinished decisions, requested changes and approved objectives without a met period target. Counts do not represent a department score.</p>
 </div></section>
</div>
</div>
@endsection
