<section id="schedule-findings" class="{{ ($compactScheduleFindings??false)?'rq-section':'audit-detail-section' }} audit-schedule-findings">
<div class="audit-panel-heading"><h2>NCRs &amp; audit findings</h2>
@if($canAddScheduleFinding??false)
<a class="btn audit-primary" href="{{ url('/user/actionsystem/addauditobservation?val='.$record->id) }}">Add NCR</a>
@else
<div><button type="button" class="btn audit-secondary" disabled>Add NCR</button><p class="audit-help">{{ app(\App\Services\AuditScheduleFindings::class)->creationBlockedReason($record) }}</p></div>
@endif
</div>
<div class="audit-schedule-ncr-table" role="region" aria-label="NCRs linked to this audit schedule" tabindex="0">
<table class="table audit-register-table"><thead><tr><th scope="col">NCR #</th><th scope="col">Title</th><th scope="col">Status</th></tr></thead><tbody>
@forelse($scheduleFindings['findings'] as $finding)
<tr><td><a class="audit-record-reference" href="{{ route('user.actionsystem.detailopen',$finding->id) }}">{{ $finding->audit_reference }}</a></td><td>{{ $finding->title?:'Untitled finding' }}</td><td><span class="audit-status">{{ $finding->status==='open'?($finding->processstage?:'Open'):ucfirst($finding->status) }}</span></td></tr>
@empty
<tr><td colspan="3" class="audit-muted">No NCRs recorded for this schedule.</td></tr>
@endforelse
</tbody></table>
</div>
</section>
