@php
    $tone = static function ($rating) {
        return ['High' => 'high', 'Moderate' => 'moderate', 'Low' => 'low'][$rating ?? ''] ?? 'neutral';
    };
    $files = array_filter(array_map('trim', explode(',', (string) $value->file)), static function ($file) {
        return $file !== '' && strcasecmp($file, 'NULL') !== 0;
    });
@endphp
<div id="viewModal{{ $value->id }}" class="modal fade risk-quick-view record-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="opportunity-preview-{{ $value->id }}">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="risk-detail-eyebrow">Opportunity details · {{ $value->dep_id }}</span>
                    <h2 class="modal-title" id="opportunity-preview-{{ $value->id }}">{{ $value->oppname }}</h2>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close opportunity details"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body rq-body">
                <section class="rq-section">
                    <h3>Assessment &amp; context</h3>
                    <div class="rq-assessment">
                        @foreach (['Likelihood' => $value->likelihood, 'Benefit' => $value->benefit, 'Positive impact' => $value->impact] as $label => $rating)
                            <div><span>{{ $label }}</span><strong class="rq-tone-{{ $tone($rating) }}">{{ $rating ?: 'Not assessed' }}</strong></div>
                        @endforeach
                    </div>
                    <dl class="rq-facts">
                        <div><dt>Reference</dt><dd>@include('shared.record-reference', ['reference' => $value->dep_id, 'referenceUrl' => route('opportunity.detail', $value->id)])</dd></div>
                        <div><dt>Department</dt><dd>{{ optional($value->dept)->departmentname ?: 'Not recorded' }}{{ $value->division ? ' · '.$value->division->name : '' }}{{ $value->area ? ' · '.$value->area->name : '' }}</dd></div>
                        <div><dt>Type</dt><dd>{{ collect($value->type_relation)->pluck('name')->implode(', ') ?: 'Not recorded' }}</dd></div>
                        <div><dt>Process stage</dt><dd>@if($value->status) @include('user.opportunity._badge', ['text' => $value->status]) @else Not recorded @endif</dd></div>
                    </dl>
                </section>
                <div class="rq-columns">
                    <section class="rq-section"><h3>Opportunity description</h3><p class="rq-prose">{{ $value->oppdes ?: 'Not recorded' }}</p></section>
                    <section class="rq-section">
                        <h3>Action plan</h3>
                        <p class="rq-prose">{{ $value->action ?: 'Not recorded' }}</p>
                        @if ($value->actionstatus !== null && $value->actionstatus !== '')
                            <dl class="rq-facts rq-two mt-3">
                                <div><dt>Action progress</dt><dd>@include('user.opportunity._progress', ['actionStatus' => $value->actionstatus])</dd></div>
                            </dl>
                        @endif
                    </section>
                </div>
                <section class="rq-section">
                    <h3>Accountability</h3>
                    <dl class="rq-facts">
                        <div><dt>Responsible person</dt><dd>{{ optional($value->byresponsibility)->name ?: ($value->responsibility ?: 'Not assigned') }}</dd></div>
                        <div><dt>Target date</dt><dd>{{ $value->tardate ?: 'Not recorded' }}</dd></div>
                        <div><dt>Approver</dt><dd>{{ optional($value->opportunityapprover)->name ?: 'Not assigned' }}</dd></div>
                        <div><dt>Closure reviewer</dt><dd>{{ optional($value->closurereviewer)->name ?: 'Not assigned' }}</dd></div>
                    </dl>
                </section>
                @if ($value->reason || $value->ndareason)
                    <section class="rq-section">
                        @if ($value->reason)<h3>Review feedback</h3><p class="rq-prose">{{ $value->reason }}</p>@endif
                        @if ($value->ndareason)<h3 @if($value->reason) class="mt-3" @endif>Closure remarks</h3><p class="rq-prose">{{ $value->ndareason }}</p>@endif
                    </section>
                @endif
                @if ($files)
                    <section class="rq-section">
                        <h3>Attachments <span class="rq-count">{{ count($files) }}</span></h3>
                        <div class="rq-tags">
                            @foreach ($files as $file)
                                <a href="{{ asset('storage/opportunity/'.rawurlencode($file)) }}" download="{{ $file }}"><i class="fa fa-download" aria-hidden="true"></i> {{ $file }}</a>
                            @endforeach
                        </div>
                    </section>
                @endif
                <section class="rq-section">
                    <h3>Record history</h3>
                    <div class="rq-audit">
                        <div><span>Added by</span><strong>{{ optional($value->postedByOpportunity)->name ?: ($value->postedby ?: 'Administrator') }}</strong><time>{{ $value->createdat ?: 'Not recorded' }}</time></div>
                        <div><span>Reviewed</span><strong>{{ ($value->approved_at || $value->reviewdate) ? (optional($value->opportunityapprover)->name ?: 'Not recorded') : 'Pending' }}</strong><time>{{ $value->approved_at ?: ($value->reviewdate ?: 'Not recorded') }}</time></div>
                        <div><span>Closed</span><strong>{{ $value->closed_at ? (optional($value->closurereviewer)->name ?: 'Not recorded') : 'Not recorded' }}</strong><time>{{ $value->closed_at ?: 'Not recorded' }}</time></div>
                    </div>
                </section>
            </div>
            <div class="modal-footer rq-footer">
                @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->opportunity($value, Auth::user()), 'workflowActionClass' => 'btn rq-button btn-outline-primary'])
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                <a class="btn rq-button rq-primary" href="{{ route('opportunity.detail', $value->id) }}">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</div>
