@if(!empty($workflowActions))
    <div class="record-intake-actions workflow-decision" role="group" aria-label="Workflow actions">
        <span class="workflow-decision-title">Workflow actions</span>
        @include('user.record-workflow.action-links', ['workflowActionClass' => 'btn btn-outline-primary'])
    </div>
@endif
