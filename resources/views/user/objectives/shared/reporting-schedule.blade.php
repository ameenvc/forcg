@php $reportingSchedule=app(\App\Services\ObjectiveSchedule::class)->present($objective,$scheduleReports??collect()); @endphp
@if($reportingSchedule['available'])
<section class="rq-section objective-reporting-schedule"><div class="objective-panel-heading"><div><h3>Reporting schedule</h3><p>{{ $reportingSchedule['reported'] }} of {{ $reportingSchedule['total'] }} periods reported · {{ $reportingSchedule['overdue'] }} overdue</p></div>
@if($reportingSchedule['next'] && app(\App\Services\ModuleWorkflowAccess::class)->objective($objective,'report'))<a class="btn objective-primary" href="{{ url('/user/objectives/add?val='.$objective->Oid) }}">Record results</a>@endif</div>
@if($reportingSchedule['next'])<p><strong>{{ $reportingSchedule['next']['status']==='overdue'?'Result overdue':'Next result due' }} · {{ \Carbon\Carbon::parse($reportingSchedule['next']['due'])->format('d M Y') }}</strong> · {{ $reportingSchedule['next']['label'] }}</p>@else<p>All expected periods have a numeric reported result.</p>@endif
<small>Reporting deadlines allow {{ config('module_workflow.report_grace_days',7) }} days after each period. Reported results remain separate from workflow approval.</small></section>
@endif
