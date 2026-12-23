@php
 $auditProgress=$scheduleProgress[$audit->id]??['available'=>false,'percentage'=>null,'answered'=>0,'total'=>0,'basis'=>'Checklist progress not available'];
 $auditCompleted=\App\Services\AuditPresentation::auditCompleted($audit);
 $auditProgressLabel=$auditProgress['basis'].($auditProgress['total']?' · '.$auditProgress['answered'].' / '.$auditProgress['total'].' checkpoints':'');
@endphp
<div class="audit-schedule-completion">
<span class="audit-status{{ $auditProgress['available'] && !$auditCompleted ? ' sr-only' : '' }}" data-tone="{{ $auditCompleted?'success':'pending' }}">{{ $auditCompleted?'Completed':'Not completed' }}</span>
@if($auditProgress['available'])
<a class="audit-schedule-checkpoint-progress" href="{{ route('audit.record',$audit->id) }}" title="{{ $auditProgressLabel }}" aria-label="View audit checklist progress: {{ $auditProgress['percentage'] }} percent. {{ $auditProgressLabel }}">
    @include('shared.module-progress', ['percent' => $auditProgress['percentage'], 'label' => 'Checklist progress'])
</a>
@else<small class="audit-muted">Progress not recorded</small>@endif
</div>
