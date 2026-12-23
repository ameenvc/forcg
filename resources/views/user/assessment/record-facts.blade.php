<dl class="rd-summary assessment-record-facts">
    <div id="assessment-reference"><dt>Assessment reference</dt><dd>@include('user.assessment.reference', ['environmentalReference' => $environmental, 'itemReference' => false, 'referenceId' => $environmental ? $assessment->Eid : $assessment->id])</dd></div>
    <div><dt>Department</dt><dd>{{ $assessment->departmentname ?? '—' }}</dd></div>
    <div><dt>Review status</dt><dd>@include('shared.tables.workflow-status', ['workflowStatus' => $assessment->$status])</dd></div>
    @if($environmental)
        <div><dt>Location</dt><dd>{{ $assessment->location ?: '—' }}</dd></div>
    @else
        <div><dt>Location</dt><dd>{{ $locationName ?: '—' }}</dd></div>
        <div><dt>Assessor</dt><dd>{{ $assessmentPeople['assessors']->get($assessment->postedby) ?? '—' }}</dd></div>
        <div><dt>Risk owners</dt><dd>{{ $assessmentPeople['owners']->get($assessment->id) ?? '—' }}</dd></div>
    @endif
</dl>
