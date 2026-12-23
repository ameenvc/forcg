@php
    $stageLabel = trim((string) $workflowStatus) ?: 'Not recorded';
    $stageTone = $workflowTone ?? [
        'reviewed' => 'active', 'aspect reviewed' => 'active', 'active' => 'active',
        'accepted' => 'active', 'in progress' => 'active', 'actions complete' => 'active',
        'approved' => 'success', 'evaluation completed' => 'success', 'completed' => 'success', 'closed' => 'success',
        'verified' => 'success', 'course completed' => 'success', 'complied' => 'success',
        'approved aspect' => 'success', 'aspect approved' => 'success',
        'review pending' => 'warning', 'pending review' => 'warning', 'awaiting approval' => 'warning', 'awaiting evaluations' => 'warning',
        'approval pending' => 'warning', 'under review' => 'warning', 'review requested' => 'warning',
        'draft under review' => 'warning', 'awaiting acceptance' => 'warning', 'awaiting final closure' => 'active', 'awaiting periodic evaluation' => 'warning', 'resubmitted' => 'warning', 'due now' => 'warning',
        'partially complied' => 'warning', 'near to due' => 'warning', 'scheduled' => 'active',
        'rejected' => 'danger', 'changes requested' => 'danger', 'needs changes' => 'danger',
        'disapproved' => 'danger', 'not complied' => 'danger', 'periodic evaluation on due' => 'danger', 'due' => 'danger', 'cancelled' => 'danger',
    ][strtolower($stageLabel)] ?? 'neutral';
@endphp
@include('shared.tables.stage-badge', ['stageMayWrap' => $stageMayWrap ?? true])
