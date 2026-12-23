<button type="button" class="btn register-toolbar-trigger register-ai-trigger" data-record-table-ai hidden
        data-toggle="modal" data-target="#workflow-register-ai" aria-haspopup="dialog">
    <i class="fa fa-magic mr-1" aria-hidden="true"></i>AI review
</button>
<div class="modal fade risk-quick-view" id="workflow-register-ai" tabindex="-1" role="dialog" aria-hidden="true"
     aria-labelledby="workflow-register-ai-title" data-register-ai-endpoint="{{ route('workflow.register-ai', $recordModule) }}">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title" id="workflow-register-ai-title">AI review</h2>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body rq-body">
                @if(config('risk_ai.enabled'))
                <p>Review a sample of up to 50 matching records. The sample includes references, titles, ratings, stages, and whether a responsible person is assigned.</p>
                @else
                    <p>AI review is disabled for this installation.</p>
                @endif
                <p data-register-ai-status role="status" aria-live="polite"></p>
                <div data-register-ai-results></div>
            </div>
            <div class="modal-footer rq-footer">
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                <button type="button" class="btn rq-button rq-primary" data-register-ai-run @unless(config('risk_ai.enabled')) disabled @endunless>Run review</button>
            </div>
        </div>
    </div>
</div>
