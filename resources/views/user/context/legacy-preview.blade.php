@include('user.context.assets')
<div class="modal fade context-preview-modal" id="viewModal{{ $recordId }}" tabindex="-1" role="dialog" aria-labelledby="context-legacy-title-{{ $recordId }}" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="context-legacy-title-{{ $recordId }}">{{ $report['reference'] }} · {{ $report['title'] }}</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close preview"><span aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body context-preview-content rd-workspace">
                <div class="context-detail-actions">@include('user.context.actions')</div>
                @include('user.context.record-content', ['isPreview' => true])
            </div>
            <div class="modal-footer">
                <a class="btn btn-primary" href="{{ \App\Services\ContextRegister::recordUrl($kind, $recordId) }}">Open full record</a>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
