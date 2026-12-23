@extends('layouts.backend')
@push('assessment-head')
<link rel="stylesheet" href="{{ asset('css/risk-detail-workspace.css') }}?v={{ filemtime(public_path('css/risk-detail-workspace.css')) }}">
@endpush

@section('content')
@php
    $filters = request()->only(['q', 'status', 'rating', 'sort', 'items', 'department', 'from', 'to', 'rows', 'archived', 'work', 'attention', 'owner']);
    $filters['page'] = max(1, (int) request()->query('from_page', 1));
@endphp

<div class="content assessment-results assessment-record-page rd-workspace risk-module-page">
@php
    $addAssessmentAction = $environmental ? 'Add aspects' : 'Add risk';
    $detailActions = array_diff_key($actions, [$addAssessmentAction => true]);
    if (!$environmental) {
        unset($detailActions['Periodic review']);
    }
    $proposal = $assessment->$status === 'Rejected'
        ? ($environmental ? $assessment->proposechanges : $assessment->proposechange)
        : null;
    $hasOverview = $detailActions || $proposal;
@endphp
@include('user.assessment.header', [
    'assessmentModule' => $module,
    'assessmentTitle' => $environmental ? 'Environmental Aspect & Impacts' : 'Hazard Identification & Risk Assessment',
    'assessmentIcon' => 'clipboard',
    'assessmentContext' => $context,
    'assessmentRecordHeader' => true,
    'assessmentBack' => $registerUrl.'?'.http_build_query($filters),
])
    @include('user.assessment.notices')
    @if($environmental && $hasOverview)
        <section class="rd-card assessment-record-actions" id="assessment-actions" aria-labelledby="assessment-actions-title">
            <h2 class="h5" id="assessment-actions-title">Assessment actions</h2>
            @include('user.assessment.record-workflow-actions')
        </section>
    @endif
    <section class="rd-card assessment-results-card assessment-record-items" id="assessment-items" aria-labelledby="assessment-items-title">
        <header class="assessment-record-table-heading">
            <div class="assessment-record-table-top">
                <div class="assessment-record-table-title">
                    <span class="assessment-record-table-label">Activity Name</span>
                    <h2 class="h5 mb-0" id="assessment-items-title">{{ $assessment->activity ?: 'Untitled activity' }}</h2>
                </div>
                <div class="assessment-record-table-tools">
                    @include('user.assessment.matrix-toolbar', ['environmental' => $environmental])
                    @include('user.assessment.record-export-menu')
                    <form method="get" action="{{ url()->current() }}" class="assessment-table-options">
                        @foreach(request()->except(['page', 'rows']) as $name => $value)
                            @if(is_scalar($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
                        @endforeach
                        <label for="assessment-detail-rows">Rows
                            <select class="form-control" id="assessment-detail-rows" name="rows" onchange="this.form.requestSubmit()">
                                @foreach([10, 25, 50, 100] as $size)
                                    <option value="{{ $size }}" @if($records->perPage() === $size) selected @endif>{{ $size }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="sr-only" type="submit">Apply row count</button>
                    </form>
                </div>
            </div>
            @include('user.assessment.record-facts')
            @if(!$environmental && $hasOverview)
                <div aria-label="Assessment actions" role="group">
                    @include('user.assessment.record-workflow-actions')
                </div>
            @endif
        </header>
        <div class="table-responsive">
            <table class="assessment-register table table-vcenter">
                <thead><tr>
                    <th scope="col">Reference</th><th scope="col">{{ config('assessment_fields.labels.'.($environmental ? 'enviaspects' : 'hazards')) }}</th>
                    <th scope="col">{{ config('assessment_fields.labels.'.($environmental ? 'potential' : 'affect')) }}</th><th scope="col">Controls</th>
                    @if($environmental)
                        <th scope="col">Scoring factors</th><th scope="col">Total</th>
                    @else
                        <th scope="col">Current risk score</th><th scope="col">Expected residual risk score</th>
                    @endif
                    <th scope="col">{{ $environmental ? 'Significance' : 'Recorded rating' }}</th><th scope="col">Actions</th>
                </tr></thead>
                <tbody>
                    @forelse($records as $record)
                        <tr>
                            <td>@include('user.assessment.reference', ['environmentalReference' => $environmental, 'itemReference' => true, 'referenceId' => $record->item_id, 'parentReferenceId' => $assessment->Eid ?? $assessment->id, 'parentReferenceUrl' => '#assessment-reference'])</td>
                            <td>
                                {{ $record->subject ?? '—' }}
                                @if($record->photo_url || !empty($record->standard_visual))
                                    <details class="mt-2">
                                        <summary>{{ $record->photo_url ? 'Company photo' : 'Illustration' }}</summary>
                                        @if($record->photo_url)
                                            <img class="img-fluid rounded mt-2" src="{{ $record->photo_url }}" alt="Company photo for {{ $record->subject }}" loading="lazy">
                                        @else
                                            @include('user.assessment.hazard-image')
                                        @endif
                                    </details>
                                @endif
                            </td>
                            <td>
                                {{ $record->impact ?? '—' }}
                                @if($environmental)
                                    @if($record->ER)<small class="d-block">{{ $record->ER }}</small>@endif
                                    @if($record->details)<div>{{ $record->details }}</div>@endif
                                    @if($obligationsAvailable && $record->obligation_reference)
                                        <small class="d-block mt-1">{{ config('assessment_fields.labels.obligation_reference') }}: {{ $record->obligation_reference }}</small>
                                    @endif
                                @endif
                            </td>
                            <td class="assessment-controls-summary">
                                @if(!empty($record->control))
                                    @unless($environmental)
                                        <strong>{{ config('assessment_fields.labels.control') }}</strong>
                                    @endunless
                                    <div>{{ $record->control }}</div>
                                @endif
                                @if(!$environmental && !empty($record->additional))
                                    <strong>{{ config('assessment_fields.labels.additional') }}</strong><div>{{ $record->additional }}</div>
                                @endif
                                @if($environmental && ($record->proc_no || $record->procedure))
                                    <div><strong>Control procedure</strong> {{ $record->proc_no }} {{ $record->procedure }}</div>
                                @elseif(!$environmental && $record->monitor)
                                    <div><strong>{{ config('assessment_fields.labels.monitor') }}</strong> {{ $record->monitor }}</div>
                                @endif
                                @if(empty($record->control) && ($environmental || empty($record->additional)))—@endif
                            </td>
                            @if($environmental)
                                <td>Probability {{ $record->A ?? '—' }} · Consequence {{ $record->B ?? '—' }} · Regulatory {{ $record->C ?? '—' }} · Quantity {{ $record->D ?? '—' }} · Controls {{ $record->E ?? '—' }}</td>
                                <td>{{ $record->total ?? '—' }}</td>
                            @else
                                @foreach([[$record->OrS, $record->OrL, $record->OrR], [$record->RS, $record->RL, $record->RR]] as [$severity, $likelihood, $score])
                                    <td>
                                        @if($score !== null && $score > 0)
                                            @php($band = $score < 4 ? 'low' : ($score < 8 ? 'medium' : 'high'))
                                            <span class="assessment-rating assessment-rating-{{ $band }}">{{ $score }}</span>
                                            <small class="d-block">Severity {{ $severity ?? '—' }} × Likelihood {{ $likelihood ?? '—' }}</small>
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endforeach
                            @endif
                            <td>@include('user.assessment.rating', ['rating' => $record->rating])</td>
                            <td>
                                <div class="module-row-action-group">
                                    @include('user.assessment.actions', [
                                        'links' => $itemActions[$record->item_id] ?? [],
                                        'deleteRecordId' => $deletableItems->has($record->item_id) ? $record->item_id : null,
                                        'label' => 'Actions for '.$record->reference,
                                        'toolsModalId' => ($canEditItems || $illustrationChoices->isNotEmpty() || $followups->has($record->item_id)) ? 'assessment-item-tools-'.$record->item_id : null,
                                        'editInNewTab' => true,
                                    ])
                                    @unless($archived)
                                        @include('user.assessment.preview-button', ['detailUrl' => request()->fullUrl(), 'previewItem' => $record->item_id, 'previewLabel' => $record->subject])
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center">No {{ strtolower($itemName) }} have been recorded for this assessment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @foreach($records as $record)
            @if($canEditItems || $illustrationChoices->isNotEmpty() || $followups->has($record->item_id))
                @include('user.assessment.item-tools')
            @endif
        @endforeach
        @include('user.assessment.table-footer', ['paginator' => $records, 'rowLabel' => strtolower($itemName)])
    </section>
        <section class="rd-card assessment-detail-history" id="assessment-history" aria-labelledby="assessment-history-title">
            <h2 class="h5" id="assessment-history-title">Workflow history and audit trail</h2>
            @if($history->isEmpty())
                <p class="mb-0 text-muted">No workflow events have been recorded for this assessment.</p>
            @else
                <div class="table-responsive">
                    <table class="assessment-register table table-vcenter mb-0">
                        <thead>
                            <tr><th scope="col">Stage</th><th scope="col">Outcome</th><th scope="col">Recorded by</th><th scope="col">Date and time</th><th scope="col">Comments</th></tr>
                        </thead>
                        <tbody>
                            @foreach($history as $event)
                                <tr>
                                    <th scope="row">{{ ucfirst($event->stage) }}</th>
                                    <td>{{ $event->outcome }}</td>
                                    <td>{{ $event->actor_name ?? '—' }}</td>
                                    <td>{{ $event->occurred_at }}</td>
                                    <td>{{ $event->comments ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($history->hasPages())
                    @include('user.assessment.table-footer', ['paginator' => $history, 'rowLabel' => 'workflow events'])
                @endif
            @endif
        </section>
</div>
@endsection
