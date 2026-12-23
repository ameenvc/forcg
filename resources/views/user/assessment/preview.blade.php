@php
    $selected = $itemPreview ? $previewRecords->first() : null;
    $title = $selected->subject ?? $assessment->activity ?? 'Untitled assessment';
    $parentReferenceId = $environmental ? $assessment->Eid : $assessment->id;
    $facts = [
        'Department' => $assessment->departmentname,
        'Activity' => $assessment->activity,
        'Location' => $previewLocation,
        'Review status' => $assessment->$status,
        'Assessment created' => $assessment->created_at ?? $assessment->date ?? null,
        'Last review' => $assessment->last_review_date ?? $assessment->reviewed_at ?? null,
    ];
    if (!$environmental) {
        $facts['Assessor'] = $assessmentPeople['assessors']->get($assessment->postedby);
        $facts['Assessment team'] = $team;
        $facts['Risk owners'] = $assessmentPeople['owners']->get($assessment->id);
    }
@endphp
<div class="modal fade risk-quick-view assessment-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="assessment-preview-title">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="risk-detail-eyebrow">{{ $module }}  · @include('user.assessment.reference', ['environmentalReference' => $environmental, 'itemReference' => $selected !== null, 'referenceId' => $selected->item_id ?? $parentReferenceId])</span>
                    <h2 class="modal-title" id="assessment-preview-title">{{ $title }}</h2>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close assessment preview"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body rq-body">
                @forelse($previewRecords->take(8) as $record)
                    <section class="rq-section">
                        <h3>{{ $itemPreview ? 'Impact & controls' : ($record->subject ?: 'Untitled item') }}</h3>
                        @if($record->photo_url ?? null)
                            <figure class="assessment-hazard-image">
                                <img class="img-fluid rounded" src="{{ $record->photo_url }}" alt="Company photo for {{ $record->subject }}" loading="lazy">
                                <figcaption>Company photo</figcaption>
                            </figure>
                        @else
                            @include('user.assessment.hazard-image')
                        @endif
                        <dl class="rq-facts">
                            <div><dt>Reference</dt><dd>@include('user.assessment.reference', ['environmentalReference' => $environmental, 'itemReference' => true, 'referenceId' => $record->item_id, 'parentReferenceId' => $parentReferenceId, 'parentReferenceUrl' => $fullRecord.'#assessment-reference'])</dd></div>
                            <div><dt>{{ config('assessment_fields.labels.'.($environmental ? 'potential' : 'affect')) }}</dt><dd class="rq-prose">{{ $record->impact ?: 'Not recorded' }}</dd></div>
                            @if($environmental && !empty($record->obligation_reference))
                                <div><dt>{{ config('assessment_fields.labels.obligation_reference') }}</dt><dd class="rq-prose">{{ $record->obligation_reference }}</dd></div>
                            @endif
                            <div><dt>{{ config('assessment_fields.labels.control') }}</dt><dd class="rq-prose">{{ $record->control ?: 'Not recorded' }}</dd></div>
                            @unless($environmental)
                                <div><dt>{{ config('assessment_fields.labels.additional') }}</dt><dd class="rq-prose">{{ $record->additional ?: 'Not recorded' }}</dd></div>
                                <div><dt>Current risk score</dt><dd>{{ $record->OrR ?? 'Not recorded' }}<small class="d-block">Severity {{ $record->OrS ?? '—' }} × Likelihood {{ $record->OrL ?? '—' }}</small></dd></div>
                                <div><dt>Expected residual risk score</dt><dd>{{ $record->RR ?? 'Not recorded' }}<small class="d-block">Severity {{ $record->RS ?? '—' }} × Likelihood {{ $record->RL ?? '—' }}</small></dd></div>
                            @else
                                <div><dt>Significance score</dt><dd>{{ $record->total ?? 'Not recorded' }}</dd></div>
                            @endunless
                            <div><dt>{{ $environmental ? 'Significance' : 'Recorded rating' }}</dt><dd>@include('user.assessment.rating', ['rating' => $record->rating])</dd></div>
                        </dl>
                        <dl class="rq-facts">
                            @foreach([
                                'Added' => $record->created_at,
                                'Reviewed' => $record->reviewed_at,
                                'Record status' => $record->status ?? $record->risk_status ?? null,
                                'Control procedure' => trim(($record->proc_no ?? '').' '.($record->procedure ?? $record->procedur ?? '')),
                                $environmental ? config('assessment_fields.labels.details') : config('assessment_fields.labels.monitor') => $record->details ?? $record->monitor ?? null,
                            ] as $label => $value)
                                <div><dt>{{ $label }}</dt><dd class="rq-prose">{{ $value ?: 'Not recorded' }}</dd></div>
                            @endforeach
                        </dl>
                        @if($environmental)
                            <dl class="rq-facts mt-3">
                                @foreach([config('assessment_fields.labels.ER')=>$record->ER, 'Probability'=>$record->A, 'Consequence'=>$record->B, config('assessment_fields.labels.C')=>$record->C, 'Quantity'=>$record->D, 'Control weight'=>$record->E] as $label=>$value)
                                    <div><dt>{{ $label }}</dt><dd>{{ $value ?? '—' }}</dd></div>
                                @endforeach
                            </dl>
                        @endif
                    </section>
                @empty
                    <section class="rq-section"><p class="rq-prose">No {{ strtolower($itemName) }} are recorded for this assessment.</p></section>
                @endforelse
                @if($previewRecords->count() > 8)
                    <p>Showing the first eight items. Open the full record to see the rest.</p>
                @endif
                <section class="rq-section">
                    <h3>Assessment &amp; context</h3>
                    <dl class="rq-facts">
                        @foreach($facts as $label => $value)
                            <div><dt>{{ $label }}</dt><dd>{{ $value ?: 'Not recorded' }}</dd></div>
                        @endforeach
                    </dl>
                    @if(!empty($assessment->legal))
                        <h4 class="h6 mt-3">Related legal requirement</h4>
                        <p class="rq-prose">{{ $assessment->legal }}</p>
                    @endif
                    @if(!empty($assessment->proposechanges))
                        <h4 class="h6 mt-3">Reviewer proposal</h4><p class="rq-prose">{{ $assessment->proposechanges }}</p>
                    @endif
                </section>
            </div>
            <div class="modal-footer rq-footer">
                @include('user.record-workflow.action-links', ['workflowActionClass' => 'btn rq-button btn-outline-primary'])
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                <a class="btn rq-button rq-primary" href="{{ $fullRecord }}">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</div>
