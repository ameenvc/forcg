<script type="application/json" id="corrective-overview-data">{!! json_encode([
    'scope' => $exportScope, 'overviewName' => $overviewName ?? 'Corrective Overview', 'exportSlug' => $exportSlug ?? 'corrective-overview', 'metrics' => $metrics, 'charts' => $charts, 'trendCharts' => $trendCharts, 'departmentCharts' => $departmentCharts, 'filters' => $filters + ['trend_view' => $overview['trendView']],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>

<div class="modal fade d-print-none" id="corrective-overview-review" tabindex="-1" role="dialog" aria-labelledby="corrective-overview-review-title">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="corrective-overview-review-title">Review performance</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button>
            </div>
            <form method="post" action="{{ route(isset($safety) ? $module.'.overview.review' : 'corrective.overview.review') }}">
                @csrf
                <div class="modal-body">
                    <label for="corrective-review-question">What would you like to review?</label>
                    <textarea class="form-control" id="corrective-review-question" name="review_question" rows="3" maxlength="1000" placeholder="For example, which backlog should we prioritise?"></textarea>
                    <p class="text-muted mt-2">Reviews use dashboard totals and provide built-in guidance when AI is unavailable.</p>
                    <p data-corrective-review-result role="status" aria-live="polite" style="white-space: pre-wrap"></p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Close</button>
                    <button class="btn btn-primary" type="submit">Run review</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade d-print-none" id="corrective-overview-help" tabindex="-1" role="dialog" aria-labelledby="corrective-overview-help-title">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="corrective-overview-help-title">{{ $overviewName ?? 'Corrective Overview' }} help</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button>
            </div>
            <div class="modal-body">
                <ul class="mb-0">
                    <li>Current backlog counts open {{ $recordPlural ?? 'NCRs' }}. Each activity and closure chart shows its reporting period.</li>
                    <li>Overdue counts are included in the open totals. Select a backlog card to open its queue.</li>
                    <li>On-time closure uses closed {{ $recordPlural ?? 'NCRs' }} with both target and closure dates.</li>
                    <li>Tick graphs individually or choose Select all graphs. Clear graph selection to export the full overview.</li>
                    <li>AI review interprets dashboard totals and can suggest next steps.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
