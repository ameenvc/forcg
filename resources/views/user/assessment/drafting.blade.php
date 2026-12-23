@php
    $isAspectDraft = $assessmentKind === 'enviaspects';
    $draftExamples = $isAspectDraft ? [
        ['Equipment washing', 'Wastewater from equipment washing', 'Wash water may carry oil and detergents into drains or receiving waters.', '', 'water'],
        ['Packaging disposal', 'Discarded packaging materials', 'Mixed packaging waste may increase disposal volumes and reduce material recovery.', '', 'waste'],
    ] : [
        ['Workplace traffic', 'Shared routes for forklifts and pedestrians', 'Workers and visitors may be struck where vehicle and pedestrian routes intersect.', '', 'traffic'],
        ['Manual handling', 'Repeated lifting of heavy or awkward loads', 'Operators may experience strains when lifting, carrying, or repositioning loads.', '', 'manual-handling'],
    ];
    $illustrations = app(\App\Services\AssessmentIllustrations::class);
    $kind = $isAspectDraft ? 'aspect' : 'risk';
    $catalog = $illustrations->catalog($kind);
    $visuals = $illustrations->choices($kind)->keyBy('code');
    $images = config('assessment_illustrations.'.$kind, []);
    $codesByName = collect($images)->mapWithKeys(fn ($entry, $code) => [mb_strtolower($entry['name']) => $code]);
    $aspectTopicCodes = [
        'energy consumption' => 'energy',
        'water usage' => 'aspect-water-use',
        'waste generation' => 'waste',
        'emissions' => 'air',
        'air emission' => 'air',
        'noise pollution' => 'aspect-noise',
        'chemical spillage' => 'aspect-spill',
        'land use' => 'aspect-soil',
        'greenhouse gas emissions' => 'air',
        'ozone-depleting substances (ods) emissions' => 'air',
    ];
    $impacts = config('assessment_example_impacts.'.($isAspectDraft ? 'aspect' : 'risk'), []);
    $configuredExamples = $isAspectDraft
        ? collect($environmental_impact_details ?? [])->map(function ($entry) use ($codesByName, $aspectTopicCodes) {
            $name = mb_strtolower(trim($entry->title));
            return [$entry->title, $entry->title, $entry->impact, $entry->details, $codesByName->get($name) ?? $aspectTopicCodes[$name] ?? ''];
        })
        : collect();
    $draftExamples = $configuredExamples->concat($catalog->map(function ($entry) use ($impacts) {
        return [$entry->name, $entry->name, $impacts[$entry->code] ?? '', '', $entry->code];
    }))->concat($draftExamples)->unique(fn ($example) => mb_strtolower(trim($example[0])))->sortBy(0, SORT_NATURAL | SORT_FLAG_CASE);
    $liveDraft = config('risk_ai.enabled') && \App\Services\ModuleAiProvider::available('risk_ai');
@endphp
<div class="assessment-drafting" data-assessment-drafting data-draft-module-kind="{{ $assessmentKind }}"
     @if($liveDraft) data-draft-url="{{ route('assessment.ai.draft') }}" @endif>
    <div class="department-directory-actions">
        <button type="button" class="btn btn-outline-primary" data-draft-open="examples">Example library</button>
        @if($liveDraft)<button type="button" class="btn btn-outline-primary" data-draft-open="ai"><i class="fa fa-magic" aria-hidden="true"></i> AI drafting</button>@endif
    </div>
    <dialog class="assessment-draft-dialog risk-module-form" @include('user.assessment.illustration-sheets') aria-label="{{ $isAspectDraft ? 'Aspect drafting' : 'Hazard drafting' }}">
        <div class="assessment-draft-header">
            <h2 class="h5 mb-0">{{ $isAspectDraft ? 'Draft an aspect and impact' : 'Draft a hazard and potential harm' }}</h2>
            <button type="button" class="close" aria-label="Close drafting assistant" data-draft-close>&times;</button>
        </div>
        <div class="assessment-draft-body">
            <div data-draft-examples>
                <label for="assessment-example-search">Search {{ $isAspectDraft ? 'aspect' : 'hazard' }} examples</label>
                <input type="search" id="assessment-example-search" class="form-control mb-2" data-draft-example-search autocomplete="off">
                <small class="d-block mb-2" role="status" data-draft-example-count>{{ $draftExamples->count() }} examples</small>
                <div class="assessment-example-list">
                    @foreach($draftExamples as $example)
                        @php
                            [$label, $subject, $impact, $details, $visualCode] = $example;
                            $image = $images[$visualCode]['image'] ?? ($isAspectDraft ? 'generic-aspect' : 'generic-risk');
                        @endphp
                        <button type="button" class="btn btn-outline-primary" data-draft-subject="{{ $subject }}" data-draft-impact="{{ $impact }}" data-draft-details="{{ $details }}" data-draft-visual="{{ $visuals->has($visualCode) ? $visualCode : '' }}" data-draft-image="{{ $image }}">
                            <span class="assessment-hazard-art assessment-hazard-art-{{ $image }}" aria-hidden="true"></span>
                            <span>{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
            @if($liveDraft)
                <div data-draft-ai hidden>
                    <label for="assessment-draft-topic">Describe the activity or situation</label>
                    <textarea class="form-control mb-2" id="assessment-draft-topic" data-draft-topic maxlength="1000"></textarea>
                    <button type="button" class="btn btn-primary" data-draft-generate>Generate draft</button>
                </div>
            @endif
            <p class="mt-2 mb-0" role="status" data-draft-status></p>
            <div data-draft-fields hidden>
                <figure class="assessment-hazard-image" data-draft-illustration hidden>
                    <span class="assessment-hazard-art" aria-hidden="true"></span>
                    <figcaption></figcaption>
                </figure>
                <label for="assessment-draft-subject">{{ config('assessment_fields.labels.'.($isAspectDraft ? 'enviaspects' : 'hazards')) }}</label>
                <textarea class="form-control mb-2" id="assessment-draft-subject" data-draft-value="subject" maxlength="190"></textarea>
                <label for="assessment-draft-impact">{{ config('assessment_fields.labels.'.($isAspectDraft ? 'potential' : 'affect')) }}</label>
                <textarea class="form-control mb-3" id="assessment-draft-impact" data-draft-value="impact" maxlength="190"></textarea>
                @if($isAspectDraft)
                    <div data-draft-details-field hidden>
                        <label for="assessment-draft-details">Impact details</label>
                        <textarea class="form-control mb-3" id="assessment-draft-details" rows="3" data-draft-value="details"></textarea>
                    </div>
                @endif
                <button type="button" class="btn btn-primary" data-draft-apply>Use draft in current item</button>
            </div>
        </div>
    </dialog>
</div>
@once
<script src="{{ asset('js/assessment-drafting.js') }}?v={{ filemtime(public_path('js/assessment-drafting.js')) }}" defer></script>
@endonce
