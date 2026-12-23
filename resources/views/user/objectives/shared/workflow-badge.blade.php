@php
    $objectiveWorkflowLabel = [
        'Review Pending' => 'Pending review',
        'Reviewed' => 'Awaiting approval',
        'Rejected' => 'Needs changes',
        'Resubmit' => 'Resubmitted',
    ][$objectiveWorkflowStatus] ?? $objectiveWorkflowStatus;
@endphp
@include('shared.tables.workflow-status', [
    'workflowStatus' => $objectiveWorkflowLabel,
    'workflowTone' => $objectiveWorkflowStatus === 'Reviewed' ? 'active' : null,
])
