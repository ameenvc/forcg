    @if(count($assignedEvaluations) === 1)
        <a class="btn btn-sm btn-outline-primary vendor-row-workflow" href="{{ $assignedEvaluations[0]['href'] }}"
           aria-label="{{ $assignedEvaluations[0]['label'] }} for {{ $vendor->vendor_name }}">{{ $evaluationControlLabel ?? 'Evaluate' }}</a>
    @elseif(count($assignedEvaluations) > 1)
        <div class="btn-group vendor-evaluation-menu">
            <button type="button" class="btn btn-sm btn-outline-primary vendor-row-workflow dropdown-toggle"
                    data-toggle="dropdown" data-display="static" aria-haspopup="true" aria-expanded="false"
                    id="{{ $evaluationControlId }}">{{ $evaluationControlLabel ?? 'Evaluate' }} <span class="vendor-action-count">{{ count($assignedEvaluations) }}</span></button>
            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $evaluationControlId }}">
                @include('user.record-workflow.action-links', ['workflowActions' => $assignedEvaluations, 'workflowActionClass' => 'dropdown-item'])
            </div>
        </div>
    @endif
