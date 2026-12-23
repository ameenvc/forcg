@extends('layouts.multiselect')
@section('content')
<div class="content risk-module-page audit-workspace audit-my-work">
@include('user.audit.shared.header',['auditTitle'=>'My audits','auditTab'=>'mine','auditShowSchedule'=>false,'auditHideAssist'=>true])
<section class="audit-next-step"><h2>Your assigned audit work</h2><p>Start or continue an audit below. Your saved answers stay with the audit’s checklist record. Review and submit only after all required checkpoints are answered.</p></section>
<nav class="audit-stage-filters" aria-label="Assigned audit views"><a href="{{ route('audit.mine') }}" @if(($filters['view']??'open')==='open')aria-current="page"@endif>Needs my attention <span>{{ $openCount }}</span></a><a href="{{ route('audit.mine',['view'=>'all']) }}" @if(($filters['view']??'open')==='all')aria-current="page"@endif>All my audits <span>{{ $allCount }}</span></a></nav>
@if($showCompleted)<p class="audit-help" role="status">No audits are awaiting your work. Showing your completed or archived assignments.</p>@endif
<div class="audit-my-work-grid">
@forelse($audits as $audit)
<article class="audit-panel audit-my-work-card"><div class="audit-panel-heading">@include('shared.record-reference',['reference'=>\App\Services\AuditPresentation::auditReference($audit),'referenceUrl'=>route('audit.record',$audit->id)])@include('shared.tables.workflow-status', ['workflowStatus' => ($audit->archived??'NO')==='YES'?'Archived':\App\Services\AuditPresentation::label($audit->status)])</div><h2>{{ $audit->departmentname?:'Department not recorded' }}</h2><p>{{ \App\Services\AuditPresentation::date($audit->date) }}@if($audit->enddate&&$audit->enddate!==$audit->date) – {{ \App\Services\AuditPresentation::date($audit->enddate) }}@endif</p><p class="audit-my-focus">{{ \Illuminate\Support\Str::limit($audit->focus?:'Review the assigned checklist requirements.',180) }}</p>
@include('user.audit.shared.schedule-progress')
@include('user.audit.shared.audit-work',['workAudit'=>$audit,'auditWork'=>$work[$audit->id]])
@if($audit->status==='Planned')<p class="audit-help">Waiting for schedule acceptance before answers can be entered.</p>@elseif(!$work[$audit->id]['linked'])<p class="audit-help">No checklists linked yet. Open the audit to check with the coordinator.</p>@elseif(!$work[$audit->id]['can_record']&&$audit->status==='Accepted')<p class="audit-help">Answer-entry permission is required. Contact the audit coordinator.</p>@endif
</article>
@empty<section class="audit-panel audit-empty"><h2>No assigned audits in this view</h2><p>Ask the audit coordinator to confirm you are assigned as an auditor using the email on your account.</p></section>@endforelse
</div>{{ $audits->links('shared.tables.pagination') }}</div>
@endsection
