<div class="assessment-entry-tools" data-assessment-entry-tools data-assessment-field-copy="{{ json_encode(config('assessment_fields')) }}" hidden>
    <p class="assessment-entry-activity" data-entry-activity hidden>
        <span>Activity</span>
        <strong></strong>
    </p>
    @include('user.assessment.drafting', ['assessmentKind' => $entryEnvironmental ? 'enviaspects' : 'ohsrisk'])
    <div class="assessment-entry-tool-actions">
        <button type="button" class="btn btn-outline-primary risk-header-button" data-assessment-entry-layout>Switch to table view</button>
        @include('user.assessment.matrix-toolbar', ['environmental' => $entryEnvironmental])
        <button type="button" class="btn btn-primary risk-header-button" data-assessment-entry-add>+ Add {{ $entryEnvironmental ? 'aspect' : 'hazard' }}</button>
    </div>
</div>
<nav class="assessment-entry-mode" aria-label="Item sections" data-entry-item-sections hidden>
    <a href="#assessment-items-title" class="assessment-entry-tab" data-entry-item-section="assessment" aria-current="true">{{ $entryEnvironmental ? 'Aspect & significance' : 'Risk assessment' }}</a>
    <a href="#assessment-items-title" class="assessment-entry-tab" data-entry-item-section="controls">Controls &amp; actions</a>
    <button type="button" class="assessment-entry-remove" data-entry-remove-item hidden>{{ $entryEnvironmental ? 'Remove aspect' : 'Remove hazard' }}</button>
</nav>
<p class="assessment-entry-section-help" data-entry-controls-help hidden>
    {{ $entryEnvironmental ? 'After saving, use the item’s follow-up section to assign monitoring or proposed improvements.' : 'Record existing controls, additional controls, monitoring, and expected residual risk here. Assign owners and due dates in the item’s follow-up section after saving.' }}
</p>
<script defer src="{{ asset('js/assessment-entry.js') }}?v={{ filemtime(public_path('js/assessment-entry.js')) }}"></script>
<template data-entry-scoring-template>
    <section class="assessment-entry-scoring" aria-label="{{ $entryEnvironmental ? 'Significance assessment' : 'Risk assessment' }}">
        <div class="assessment-entry-scoring-main">
            <h3 class="h5">{{ $entryEnvironmental ? 'Significance assessment' : 'Risk assessment' }}</h3>
            <div class="assessment-entry-scoring-guide">
                <h3>Scoring guidance</h3>
                @if($entryEnvironmental)
                    <p class="mb-1">Use the configured description and weight shown for each factor. Multiply the five weights to calculate significance.</p>
                    <p class="mb-1">Probability covers how often the impact may occur. Consequence covers its seriousness. Regulatory weight accounts for applicable obligations. Quantity reflects the scale, and control weight reflects the safeguards in place.</p>
                    <p class="mb-1">Check emergency response and applicable obligations separately. The operating condition is recorded alongside the calculated score.</p>
                @else
                    <p class="mb-1"><strong>Current risk</strong> uses controls already in place. <strong>Expected residual risk</strong> assumes the proposed controls are implemented and working.</p>
                    <p class="mb-1">Use your site’s approved 1–4 definitions. Consider credible harm when selecting severity and the frequency of exposure and reliability of controls when selecting likelihood. Higher numbers represent more severe or more likely outcomes.</p>
                @endif
            </div>
            @if($entryEnvironmental)
                <div class="assessment-aspect-scoring-context">
                    <div data-entry-operating-condition></div>
                    <div data-entry-score-illustration></div>
                </div>
            @endif
            <div class="assessment-entry-score-choices {{ $entryEnvironmental ? 'has-significance-factors' : '' }}" data-entry-score-choices></div>
            <div class="assessment-entry-scoring-result" data-entry-score-result role="status">
                <i class="fa fa-th" aria-hidden="true"></i>
                <div>
                    <small>{{ $entryEnvironmental ? 'Significance result' : 'Risk ratings' }}</small>
                    <strong data-entry-score-value>Not assessed yet</strong>
                    <p data-entry-score-hint></p>
                </div>
            </div>
        </div>
        <div class="assessment-entry-scoring-reference" role="group" aria-label="{{ $entryEnvironmental ? 'Significance scoring matrix' : '4 × 4 risk matrix' }}">
            @unless($entryEnvironmental)
                <small class="d-block mb-2">Purple shows current risk. Blue shows expected residual risk.</small>
            @endunless
            <div class="assessment-matrix-compact">
                @include('user.assessment.matrix', ['environmental' => $entryEnvironmental, 'compactMatrix' => true])
            </div>
        </div>
        @unless($entryEnvironmental)
            <div data-entry-score-illustration></div>
        @endunless
    </section>
</template>
