@php
    $implementationLabel=$progressFinding->impl_status?:'Not reported';
    $implementationPercent=preg_match('/(?:^|[^0-9])(100|[0-9]{1,2})%/', $implementationLabel,$implementationMatch)?(int)$implementationMatch[1]:null;
    $canUpdateProgress=($findingPolicy??app(\App\Services\AuditFindingActions::class))->allows($progressFinding,'progress');
    $progressDescription=$implementationPercent===null?'Implementation not reported':$implementationPercent.'% implemented'.($implementationPercent===100&&$progressFinding->status==='open'?'; awaiting effectiveness verification':'');
@endphp
<div class="audit-implementation-progress" data-progress="{{ $implementationPercent===null?'unreported':$implementationPercent }}">
@if($canUpdateProgress)
<a class="audit-progress-control audit-progress-update" href="{{ route('audit.finding.task',['id'=>$progressFinding->id,'finding_task'=>'progress']) }}" aria-label="Update implementation progress for {{ $progressFinding->audit_reference }}. {{ $progressDescription }}" title="Update progress · {{ $progressDescription }}">
@else
<div class="audit-progress-control" title="{{ $progressDescription }}">
@endif
@include('shared.module-progress', ['percent' => $implementationPercent, 'label' => 'Action implementation', 'empty' => 'Not reported'])
@if($canUpdateProgress)
    <span class="audit-progress-action">@include('user.audit.shared.icon',['auditIcon'=>'edit'])<span>Update</span></span>
@endif
@if($canUpdateProgress)
</a>
@else
</div>
@endif
</div>
