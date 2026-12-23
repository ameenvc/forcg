@php
    $assessment = $data->first();
    $periodic = $stage === 'periodic';
    $approval = $stage === 'approval';
    $title = $approval ? 'Approve environmental assessment' : ($periodic ? 'Secondary review' : 'Initial review');
    $action = $approval ? route('user.enviaspects.add_approve') : url('user/enviaspects/'.($periodic ? 'secondaryreview' : 'review'));
    $positiveLabel = $approval ? 'Approve' : ($periodic ? 'Confirm review' : 'Accept');
    $positiveHint = $approval ? 'Approve the assessment.' : ($periodic ? 'Record that the assessment was reviewed.' : 'Send the assessment for approval.');
    $submitLabel = $approval ? 'Save approval decision' : ($periodic ? 'Complete periodic review' : 'Complete initial review');
    $back = session('envidept') ? route('enviaspects.dep', session('envidept')) : url('user/enviaspects/all');
    $factorLabels = ['A' => 'Probability', 'B' => 'Consequence', 'C' => 'Regulatory requirement', 'D' => 'Quantity', 'E' => 'Control measure'];
    $factorChoices = $periodic ? [
        'A' => [1, 2, 3, 4], 'B' => [0.1, 1, 3, 5, 10], 'C' => [1, 2], 'D' => [1, 2, 3, 4, 5], 'E' => [1, 2, 3],
    ] : [
        'A' => $enviaspect_probabilities, 'B' => $enviaspect_consequences, 'C' => $enviaspect_regulatory_requirements,
        'D' => $enviaspect_quantities, 'E' => $enviaspect_control_measures,
    ];
@endphp
@include('user.assessment.header', [
    'assessmentModule' => 'Environmental Aspects',
    'assessmentTitle' => $title,
    'assessmentIcon' => 'clipboard',
    'assessmentBack' => $back,
])
<div class="content assessment-workflow-page">
    @include('user.assessment.notices')
    @if($assessment)
        <form class="risk-module-form assessment-entry-form assessment-review" method="POST"
              action="{{ $action }}" data-assessment-review="aspect"
              data-impact-endpoint="{{ route('enviaspects.displayimpactdetailajax') }}">
            @csrf
            <input type="hidden" name="posted" value="{{ $Eid }}">
            <section aria-labelledby="assessment-review-context-title">
                @include('shared.forms.section-heading', ['number' => '01', 'headingId' => 'assessment-review-context-title', 'title' => 'Assessment details'])
                <dl class="assessment-entry-review-context">
                    @foreach([
                        'Environmental activity' => $assessment->activity,
                        'Department' => optional($assessment->dept)->departmentname,
                        'Division' => optional($assessment->division)->name,
                        'Subdivision' => optional($assessment->area)->name,
                        'Location' => $assessment->location,
                        'Assessment team' => $assessment->team,
                        'Assessment date' => $assessment->date,
                    ] as $label => $value)
                        @if($value !== null && $value !== '')
                            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                        @endif
                    @endforeach
                </dl>
            </section>

            <section aria-labelledby="assessment-review-items-title">
                @include('shared.forms.section-heading', [
                    'number' => '02', 'headingId' => 'assessment-review-items-title', 'title' => 'Aspects and impacts',
                    'description' => 'Check each aspect, its impact, and the factors that determine its significance.',
                ])
                <div data-review-items>
                    @foreach($data1 as $aspect)
                        @include('user.enviaspects.review-aspect', ['aspect' => $aspect, 'index' => $loop->index])
                    @endforeach
                    @unless($periodic)
                        @for($index = $data1->count(); $index < count((array) old('aspects', [])); $index++)
                            @include('user.enviaspects.review-aspect', ['aspect' => null, 'index' => $index])
                        @endfor
                    @endunless
                </div>
                @if(!$periodic && $data1->isNotEmpty())
                    <button type="button" class="btn btn-outline-primary" data-review-add>
                        <i class="fa fa-plus" aria-hidden="true"></i> Add aspect
                    </button>
                    <template data-review-card-template>
                        @include('user.enviaspects.review-aspect', ['aspect' => null, 'index' => -1])
                    </template>
                @elseif($data1->isEmpty())
                    <p class="assessment-field-hint">There are no aspects to review for this assessment.</p>
                @endif
            </section>

            @include('user.assessment.review-decision', [
                'feedback' => $assessment->proposechanges,
                'feedbackRequiredOnReturn' => !$periodic,
            ])

            <footer class="assessment-review-footer record-intake-actions workflow-decision" role="group" aria-label="Assessment review">
                <span class="workflow-decision-title">Assessment review</span>
                <a href="{{ $back }}" class="btn workflow-decision-button workflow-decision-button--secondary">Cancel</a>
                <button type="submit" class="btn workflow-decision-button workflow-decision-button--primary" @if($data1->isEmpty()) disabled @endif>{{ $submitLabel }}</button>
            </footer>
        </form>
        <script defer src="{{ versionedCache('js/assessment-review.js') }}"></script>
    @else
        <p class="alert alert-info">This assessment is unavailable.</p>
    @endif
</div>
