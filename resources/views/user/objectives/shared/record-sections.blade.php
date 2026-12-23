@php
 $recordCycle=app(\App\Services\ObjectiveCycleService::class)->describe($value);
 $sectionPrefix='objective-'.$value->Oid;
 $strategyTitle=app(\App\Services\StrategicObjectives::class)->title($value->strategic_objective_id ?? null);
 $displayUnit=$value->unit!=='No sign'?$value->unit:'';
@endphp
@include('user.objectives.shared.next-action')
<section class="rq-section objective-statement-panel" id="{{ $sectionPrefix }}-overview"><h3><i class="far fa-file-alt" aria-hidden="true"></i> Objective statement</h3><p class="rq-prose objective-statement" data-objective-ai-field="description">{{ $value->description ?: 'Not recorded' }}</p></section>
@if($strategyTitle)
<section class="rq-section objective-statement-panel" aria-label="Strategic objective connection">
    <h3><i class="fa fa-link" aria-hidden="true"></i> Strategic objective</h3>
    <p class="rq-prose">
        <a href="{{ Route::has('objectives.strategy.show') ? route('objectives.strategy.show',$value->strategic_objective_id) : route('objectives.portfolio',['strategy'=>$value->strategic_objective_id,'period'=>'all']) }}">{{ $strategyTitle }}</a>
    </p>
</section>
@endif
<section class="objective-key-metrics" aria-label="Objective measurement summary">
 <div><span><i class="fa fa-bullseye" aria-hidden="true"></i> Overall target</span><strong><span data-objective-ai-field="otarget">{{ app(\App\Services\ObjectiveMeasurement::class)->target($value)??'Not set' }}</span> <small>{{ $displayUnit }}</small></strong></div>
 <div><span><i class="fa fa-chart-line" aria-hidden="true"></i> Overall actual</span><strong class="{{ $value->oachieved !== null && $value->oachieved !== ''?'':'objective-metric-text' }}">{{ $value->oachieved !== null && $value->oachieved !== ''?$value->oachieved:'Not reported' }} <small>{{ $value->oachieved !== null && $value->oachieved !== ''?$displayUnit:'' }}</small></strong></div>
 <div><span><i class="far fa-calendar-alt" aria-hidden="true"></i> Reporting frequency</span><strong class="objective-metric-text" data-objective-ai-field="frequency">{{ $value->frequency ?: 'Not set' }}</strong></div>
 <div><span><i class="far fa-clock" aria-hidden="true"></i> Target date</span><strong class="objective-metric-text" data-objective-ai-field="tardate">{{ $recordView['tardate'] }}</strong></div>
</section>
@if(($showInlinePerformance ?? false) && isset($scheduleReports))@include('user.objectives.shared.reporting-schedule')@endif
@if(($showInlinePerformance ?? false) && isset($performance))<div class="objective-inline-performance" id="{{ $sectionPrefix }}-performance">@include('user.objectives.shared.performance-chart')<a class="objective-performance-report-link" href="{{ url('/user/objectives/viewreport/'.$value->Oid) }}"><i class="fa fa-chart-line" aria-hidden="true"></i> View period values &amp; full report</a></div>@endif
<div class="objective-detail-layout">
 <div class="objective-detail-main">
  <section class="rq-section" id="{{ $sectionPrefix }}-measurement"><h3><i class="fa fa-sliders-h" aria-hidden="true"></i> Scope &amp; measurement</h3><dl class="rq-facts rq-two">
   @foreach(['Department'=>optional($value->dep)->departmentname,'Division'=>optional($value->division)->name,'Subdivision'=>optional($value->area)->name,'Objective type'=>$value->objectiveTypes->pluck('name')->implode(', '),'Category'=>$value->objectivecategory] as $label=>$text)@if($text || in_array($label,['Department','Objective type']))<div><dt>{{ $label }}</dt><dd>{{ $text ?: 'Not recorded' }}</dd></div>@endif @endforeach
   <div><dt>Baseline</dt><dd data-objective-ai-field="baseline">{{ $value->baseline !== null && $value->baseline !== '' ? $value->baseline : 'Not recorded' }} {{ $value->baseline !== null && $value->baseline !== ''?$displayUnit:'' }}</dd></div>
   <div><dt>Measurement method</dt><dd>{{ \App\Services\ObjectiveMeasurement::METHODS[$value->target_nature]??'Not recorded' }}<span hidden data-objective-ai-field="nature">{{ $value->target_nature }}</span></dd></div>
   @if(!empty(app(\App\Services\ObjectiveMeasurement::class)->config($value)['completion_criteria']))<div><dt>Completion criteria</dt><dd>{{ app(\App\Services\ObjectiveMeasurement::class)->config($value)['completion_criteria'] }}</dd></div>@endif
   <div><dt>Program span</dt><dd>{{ $value->span ?: 'Not recorded' }}</dd></div><div><dt>Start date</dt><dd>{{ $recordView['fromdate'] }}</dd></div><div><dt>End date</dt><dd>{{ $recordView['todate'] }}</dd></div>
  </dl></section>
  <div class="rq-columns">@foreach(['methodology'=>'Delivery approach','resources'=>'Resources required'] as $key=>$label)<section class="rq-section"><h3><i class="fa {{ $key==='methodology'?'fa-route':'fa-tools' }}" aria-hidden="true"></i> {{ $label }}</h3><p class="rq-prose" data-objective-ai-field="{{ $key }}">{{ $value->$key ?: 'Not recorded' }}</p></section>@endforeach</div>
 </div>
 <aside class="objective-detail-sidebar" aria-label="Accountability and supporting information">
  <section class="rq-section" id="{{ $sectionPrefix }}-accountability"><h3><i class="fa fa-users" aria-hidden="true"></i> Accountability</h3><dl class="rq-facts objective-accountability-facts">@foreach(['owners'=>'Responsible persons','reviewers'=>'Reviewers','approver'=>'Approver'] as $key=>$label)<div><dt>{{ $label }}</dt><dd>@if($key==='owners')<span hidden data-objective-ai-field="responsibility">{{ $recordView['owners'] }}</span>@endif
@include('user.objectives.shared.people',['people'=>$recordView['people'][$key]??[],'fallback'=>$recordView[$key]])</dd></div>@endforeach</dl></section>
  <section class="rq-section"><h3><i class="far fa-calendar-check" aria-hidden="true"></i> Cycle &amp; work state</h3><dl class="rq-facts objective-accountability-facts"><div><dt>Reporting cycle</dt><dd>{{ $recordCycle['label'] }}<small>{{ $recordCycle['source'] }}</small></dd></div><div><dt>Cycle view</dt><dd>{{ $recordCycle['period']==='unclassified'?'Cycle not set':ucfirst($recordCycle['period']) }}{{ $recordCycle['carried']?' · Carried forward':'' }}</dd></div><div><dt>Work state</dt><dd>{{ ucfirst($recordCycle['lifecycle']) }}</dd></div></dl>@if($value->objective_carry_note)<p class="rq-prose objective-carry-note"><strong>Carry-forward note</strong><br>{{ $value->objective_carry_note }}</p>@endif</section>
  <section class="rq-section" id="{{ $sectionPrefix }}-attachments"><h3><i class="fa fa-paperclip" aria-hidden="true"></i> Supporting files <small>{{ $recordView['files']->count() }}</small></h3>@forelse($recordView['files'] as $file)<a class="objective-file-download" href="{{ asset('storage/objectives_files/' . rawurlencode($file)) }}" download="{{ $file }}"><i class="far fa-file-alt" aria-hidden="true"></i><span>{{ preg_replace('/_\d+_[^.]+(\.[^.]+)$/', '$1', $file) }}</span><i class="fa fa-download" aria-hidden="true"></i></a>@empty<p class="rq-prose">No attachments recorded.</p>@endforelse</section>
 </aside>
</div>
@if($value->remarks || $value->proposal || $value->higherremarks || $value->higherproposal)<section class="rq-section"><h3><i class="far fa-comments" aria-hidden="true"></i> Review &amp; approval feedback</h3><dl class="rq-facts rq-two">@foreach(['remarks'=>'Reviewer remarks','proposal'=>'Reviewer proposal','higherremarks'=>'Approver remarks','higherproposal'=>'Approver proposal'] as $key=>$label)@if($value->$key)<div><dt>{{ $label }}</dt><dd class="rq-prose">{{ $value->$key }}</dd></div>@endif @endforeach</dl></section>@endif
@php(app(\App\Services\PersonAvatar::class)->prime([$recordView['creator'],$recordView['reviewed'],$recordView['approved']]))
<section class="rq-section" id="{{ $sectionPrefix }}-history"><h3><i class="fa fa-history" aria-hidden="true"></i> Record history</h3><div class="rq-audit">@foreach(['creator'=>['Created by','created_at'],'reviewed'=>[$recordView['reviewed_label'] ?? 'Reviewed by','reviewed_at'],'approved'=>[$recordView['approved_label'] ?? 'Approved by','approved_at']] as $key=>$labels)<div><span>{{ $labels[0] }}</span>@include('shared.people.group',['personNames'=>$recordView[$key]])<time>{{ $recordView[$labels[1]] }}</time>@if(!empty($recordView[$key.'_context']))<small>{{ $recordView[$key.'_context'] }}</small>@endif</div>@endforeach</div>@include('shared.forms.change-history',['historyModule'=>'objectives','historyRecordId'=>$value->Oid,'changeEvents'=>$recordView['change_events'] ?? null])</section>
