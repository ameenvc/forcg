<span class="d-inline-block text-nowrap">{{ \App\Helpers\SafetyDisplay::date($record->correction_target_date) }}</span>
@if($record->correctionIsOverdue())
    @include('shared.tables.workflow-status', ['stageMayWrap' => false, 'workflowTone' => 'danger', 'workflowStatus' => 'Overdue'])
@endif
