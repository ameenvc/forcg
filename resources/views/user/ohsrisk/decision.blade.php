@php
    $assessment = $data->first();
    $title = $periodic ? 'Secondary risk review' : 'Initial risk review';
    $back = empty($type) ? route('ohsrisk.register') : url('user/ohsrisk/folder/'.$type);
    $action = url('user/ohsrisk/'.($periodic ? 'secondaryreview' : 'initialreview'));
@endphp
@include('user.assessment.header', [
    'assessmentModule' => 'Health & Safety Risk',
    'assessmentTitle' => $title,
    'assessmentIcon' => 'clipboard',
    'assessmentBack' => $back,
])
<div class="content assessment-workflow-page">
    @include('user.assessment.notices')
    @if($assessment)
        <form class="assessment-entry-form risk-module-form assessment-review" method="POST" action="{{ $action }}" data-assessment-review="ohs">
            @csrf
            <input type="hidden" name="posted" value="{{ $Rid }}">
            <section aria-labelledby="assessment-review-context-title">
                @include('shared.forms.section-heading', ['number' => '01', 'headingId' => 'assessment-review-context-title', 'title' => 'Assessment details'])
                <dl class="assessment-entry-review-context">
                    @foreach([
                        'Assessment ID' => $assessment->actid,
                        'Activity' => $assessment->activity,
                        'Department' => optional($assessment->dept)->departmentname,
                        'Division' => optional($assessment->division)->name,
                        'Subdivision' => optional($assessment->area)->name,
                        'Location' => optional($assessment->loc)->name,
                        'Risk type' => $assessment->type,
                        'Assessment team' => $assessment->team,
                        'Related legal requirements' => $assessment->legal,
                        'Review date' => now()->toDateString(),
                    ] as $label => $value)
                        @if($value !== null && $value !== '')
                            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                        @endif
                    @endforeach
                </dl>
            </section>

            <section aria-labelledby="assessment-review-hazards-title">
                @include('shared.forms.section-heading', [
                    'number' => '02', 'headingId' => 'assessment-review-hazards-title', 'title' => 'Hazards and risk ratings',
                    'description' => 'Check the hazards and controls, then confirm the current and expected residual ratings.',
                ])
                <div data-review-items>
                    @foreach($data1 as $risk)
                        @include('user.ohsrisk.review-risk', ['index' => $loop->index])
                    @endforeach
                </div>
                @if($data1->isEmpty())
                    <p class="assessment-field-hint">There are no hazards to review for this assessment.</p>
                @endif
            </section>

            @include('user.assessment.review-decision', [
                'positiveLabel' => 'Confirm review',
                'positiveHint' => 'Record that the assessment was reviewed.',
                'feedback' => $assessment->proposechange,
                'feedbackRequiredOnReturn' => true,
            ])
            <footer class="assessment-review-footer record-intake-actions workflow-decision" role="group" aria-label="Risk assessment review">
                <span class="workflow-decision-title">Risk assessment review</span>
                <a href="{{ $back }}" class="btn workflow-decision-button workflow-decision-button--secondary">Cancel</a>
                <button type="submit" class="btn workflow-decision-button workflow-decision-button--primary" @if($data1->isEmpty()) disabled @endif>
                    {{ $periodic ? 'Complete periodic review' : 'Complete initial review' }}
                </button>
            </footer>
        </form>
        <script defer src="{{ versionedCache('js/assessment-review.js') }}"></script>
    @else
        <p class="alert alert-info">This assessment is unavailable.</p>
    @endif
</div>
