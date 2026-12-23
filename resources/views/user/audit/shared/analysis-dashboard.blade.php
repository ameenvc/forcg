@php
 $dashboardCounts=$dashboardFindings['counts'];
 $closureRate=$dashboardCounts['all']?(int)round(100*$dashboardCounts['closed']/$dashboardCounts['all']):0;
 $programmeTotal=array_sum($stages);
 $programmeComplete=($stages['Completed']??0)+($stages['Permanently closed']??0);
 $priorityDepartments=$dashboardFindings['summary']->filter(function($row){return $row->open_count>0;})->sortByDesc('open_count')->take(5);
 $largestWorkload=max(1,(int)$priorityDepartments->max('open_count'));
@endphp
<section class="audit-dashboard-hero" aria-labelledby="audit-dashboard-title">
<div class="audit-dashboard-intro">
<h2 id="audit-dashboard-title">Performance overview</h2>
<p>Finding status and audit coverage.</p>
<div class="audit-dashboard-hero-links"><a href="#audit-insights-attention">Explore findings <span aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'arrow-right'])</span></a>@if($canScheduleAnalysis)<a href="#audit-insights-schedules">Audit programme <span aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'arrow-right'])</span></a>@endif</div>
@if($canScheduleAnalysis)<dl class="audit-dashboard-programme"><div><dt>Scheduled audits <small>· {{ $filters['year']??'all years' }}</small></dt><dd>{{ number_format($programmeTotal) }}</dd></div><div><dt>Completed / closed</dt><dd>{{ number_format($programmeComplete) }}</dd></div><div><dt>Departments scheduled</dt><dd>{{ $departments->filter(function($row){return !empty($row->department);})->count() }}</dd></div></dl>@endif
</div>
<div class="audit-dashboard-orbit">
<div class="audit-dashboard-ring" style="--closure-angle:{{ $closureRate*3.6 }}deg" role="img" aria-label="{{ $closureRate }} percent of findings closed"><div><span>Finding closure{{ !empty($dashboardFindings['filters']['opened_year'])?' · '.$dashboardFindings['filters']['opened_year']:'' }}</span><strong>{{ $closureRate }}<small>%</small></strong><span>{{ number_format($dashboardCounts['closed']) }} of {{ number_format($dashboardCounts['all']) }} closed</span></div></div>
<p><small>Recorded finding status.</small></p>
</div>
</section>
<nav class="audit-dashboard-metrics" aria-label="Finding totals">
@foreach([
    'all' => ['All findings', 'clipboard', 'Findings recorded in the selected filters'],
    'open' => ['Open findings', 'list', 'Findings still open, including overdue work'],
    'overdue' => ['Overdue findings', 'calendar', 'Open findings past their due date'],
    'closed' => ['Closed findings', 'check', 'Findings closed on time or after the due date'],
] as $metric => [$label, $icon, $description])
    <a class="audit-dashboard-metric" data-metric="{{ $metric }}" data-audit-summary-metric="{{ $label }}" data-audit-summary-count="{{ $dashboardCounts[$metric] }}" href="{{ route('action.viewlist', array_merge($dashboardFindings['filters'], ['view' => $metric])) }}">
        <span class="audit-dashboard-metric-label">
            @include('user.audit.shared.icon', ['auditIcon' => $icon])
            {{ $label }}
        </span>
        <strong>{{ number_format($dashboardCounts[$metric]) }}</strong>
        <small>{{ $description }}</small>
    </a>
@endforeach
</nav>
<div class="audit-dashboard-focus">
<section class="audit-dashboard-focus-panel" aria-labelledby="audit-follow-up-title"><div class="audit-dashboard-section-title"><div><span class="audit-dashboard-eyebrow">FOLLOW-UP</span><h2 id="audit-follow-up-title">Where attention is needed</h2></div></div>
@foreach(['overdue'=>['Past the due date','Prioritise overdue actions.'],'review'=>['Awaiting review','Review responses and supporting evidence.'],'closure'=>['Ready for closure','Verify effectiveness before closing.']] as $metric=>$definition)
<a class="audit-dashboard-follow-up" @if($metric!=='overdue')data-audit-summary-metric="{{ $definition[0] }}" data-audit-summary-count="{{ $dashboardCounts[$metric] }}"@endif href="{{ route('action.viewlist',array_merge($dashboardFindings['filters'],['view'=>$metric])) }}"><span class="audit-dashboard-follow-up-count" data-metric="{{ $metric }}">{{ number_format($dashboardCounts[$metric]) }}</span><span><strong>{{ $definition[0] }}</strong><small>{{ $definition[1] }}</small></span><span aria-hidden="true">→</span></a>
@endforeach
</section>
<section class="audit-dashboard-focus-panel" aria-labelledby="audit-department-focus-title"><div class="audit-dashboard-section-title"><div><span class="audit-dashboard-eyebrow">DEPARTMENT WORKLOAD</span><h2 id="audit-department-focus-title">Open findings by department</h2></div></div>
<p class="audit-dashboard-caption">Top five by open findings · a workload comparison, not a risk rating.</p>
@forelse($priorityDepartments as $row)
<div class="audit-dashboard-department"><div>@if($row->department)<a href="{{ route('action.viewlist',array_merge($dashboardFindings['filters'],['view'=>'open','department'=>$row->department])) }}">{{ $dashboardFindings['departmentNames'][$row->department]??'Not recorded' }}</a>@else<span>Not recorded</span>@endif<strong>{{ number_format($row->open_count) }}</strong></div><div class="audit-dashboard-department-track" aria-hidden="true"><span style="width:{{ 100*$row->open_count/$largestWorkload }}%"></span></div></div>
@empty<p class="audit-empty">No open findings in this view.</p>@endforelse
</section>
</div>
