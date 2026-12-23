<div class="audit-work-cell">
@if($auditWork)
@unless($compactWork??false)<span class="audit-help">{{ $auditWork['linked'] }} linked · {{ $auditWork['completed'] }} complete</span>@endunless
@endif
<a class="btn audit-secondary audit-work-link" href="{{ route('audit.record',$workAudit->id) }}">View audit details</a>
</div>
