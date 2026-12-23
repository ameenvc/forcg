@php
    $dept = optional($issue->correctionDept)->departmentname;
    $resp_to_show = $correctionResponsibilities->pluck('name')->toArray();
    $detailUrl = route('corrective.detail', $issue->id);
    $correction = $issue->correction;
    $causes = explode('$', (string) $issue->rootcause);
    $dates = explode(',', (string) $issue->target_date);
    $actionTexts = explode('$', (string) $issue->correctiveaction);
    $actions = collect(array_pad($actionTexts, count($causes), ''))->map(static function ($action, $index) use ($causes, $dates) {
        $date = !empty($dates[$index]) ? strtotime($dates[$index]) : false;
        return ['action' => trim($action), 'cause' => trim($causes[$index] ?? ''), 'due' => $date === false ? null : date('d M Y', $date)];
    })->filter(static function ($item) { return $item['action'] !== '' || $item['cause'] !== ''; });
    $attachmentDirectory = 'storage/issue_files/';
    $files = collect($issueFiles)->concat($actionFiles)->filter(static function ($file) {
        return $file && strcasecmp($file, 'NULL') !== 0;
    })->unique();
    $history = [
        ['Added by', optional($issue->postedByCorrective)->name, $issue->postdate],
        ['Entry reviewed by', optional($issue->entryReviewedByCorrective)->name, $issue->entry_reviewed_by_date],
        ['Action reviewed by', optional($issue->actionReviewedByCorrective)->name, $issue->action_reviewed_at],
        ['Closed by', optional($issue->closedByCorrective)->name, $issue->closed],
    ];
@endphp
<div id="viewModal{{ $issue->id }}"
     class="modal fade risk-quick-view record-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="record-preview-corrective-{{ $issue->id }}">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="risk-detail-eyebrow">Corrective action details · {{ $issue->issueid }}</span>
                    <h2 class="modal-title" id="record-preview-corrective-{{ $issue->id }}">{{ $issue->title ?: 'Corrective action' }}</h2>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close preview">&times;</button>
            </div>
            <div class="modal-body rq-body">
                <section class="rq-section">
                    <h3>Assessment &amp; context</h3>
                    <div class="rq-assessment record-quick-assessment">
                        <div><span>Process stage</span><strong>
                            @include('user.corrective._detail-stage', ['corrective' => $issue])
                        </strong></div>
                            <div><span>Type</span><strong>@include('user.corrective._type-chip', ['correctiveType' => $issue->typ])</strong></div>
                    </div>
                    <dl class="rq-facts rq-two">
                        <div><dt>Category</dt><dd>{{ optional($issue->cat)->categoryname ?: (is_numeric($issue->category) ? 'Not recorded' : ($issue->category ?: 'Not recorded')) }}</dd></div>
                        <div><dt>Correction department</dt><dd>{{ $dept ?: 'Not recorded' }}</dd></div>
                        <div><dt>Correction due date</dt><dd>{{ $issue->correction_target_date ? date('d M Y', strtotime($issue->correction_target_date)) : 'Not recorded' }}</dd></div>
                        <div><dt>Correction owner</dt><dd>{{ implode(', ', $resp_to_show) ?: 'Not assigned' }}</dd></div>
                    </dl>
                </section>
                <div class="rq-columns">
                    <section class="rq-section"><h3>Observation</h3><p class="rq-prose">{{ $issue->observation ?: 'Not recorded' }}</p></section>
                    <section class="rq-section"><h3>Recommended action</h3><p class="rq-prose">{{ $issue->agreedaction ?: 'Not recorded' }}</p></section>
                </div>
                @include('user.record-workflow.quick-view-follow-up')
            </div>
            <div class="modal-footer rq-footer">
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                @include('user.record-workflow.action-links', ['workflowActionClass' => 'btn rq-button btn-outline-primary'])
                <a class="btn rq-button rq-primary" href="{{ $detailUrl }}">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</div>
