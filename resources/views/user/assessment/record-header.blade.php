<header class="rd-hero">
    <div class="rd-hero-top">
        @include('shared.forms.back-link', [
            'backLinkUrl' => $assessmentBack,
            'backLinkLabel' => 'Back to assessments',
            'backLinkClass' => 'rd-back',
        ])
    </div>
    <div class="rd-identity assessment-record-identity">
        <div>
            @include('shared.forms.module-label', ['moduleName' => $assessmentModule])
            <h1>{{ $assessmentTitle }}</h1>
            @if(!empty($assessmentContext))<div class="rd-context">{{ $assessmentContext }}</div>@endif
        </div>
        @if(isset($actions[$addAssessmentAction]))
            <a class="btn btn-primary rd-button" href="{{ $actions[$addAssessmentAction] }}">
                <i class="fa fa-plus mr-1" aria-hidden="true"></i>{{ $addAssessmentAction }}
            </a>
        @endif
    </div>
    @include('user.assessment.section-navigation')
</header>
