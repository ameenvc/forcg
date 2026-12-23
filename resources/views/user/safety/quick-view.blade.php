@php
    $isObservation = $safetyModule === 'hseobservation';
    $reference = $issue->register_reference;
@endphp
<div id="safety-view-{{ $issue->id }}" class="modal fade risk-quick-view safety-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="safety-view-title-{{ $issue->id }}">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            @include('user.record-workflow.quick-view-heading', [
                'quickViewLabel' => ($isObservation ? 'HSE observation' : 'Near miss') . ' · ' . $reference,
                'quickViewTitle' => $issue->title ?: $reference,
                'quickViewTitleId' => 'safety-view-title-' . $issue->id,
            ])
            <div class="modal-body rq-body">
                @include('user.safety.detail-sections')
            </div>
            <footer class="modal-footer rq-footer">
                @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->safety($issue, $safetyModule, isset($reviewers) ? collect($reviewers)->contains(Auth::user()->email) : null), 'workflowActionClass' => 'btn rq-button btn-outline-primary'])
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                <a href="{{ route($safetyModule . '.detail', $issue->id) }}" class="btn rq-button rq-primary">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </footer>
        </div>
    </div>
</div>
