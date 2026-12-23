@php
    $isAspectPicker = $aspectPicker ?? false;
    $standardEntries = app(\App\Services\AssessmentIllustrations::class)->choices($isAspectPicker ? 'aspect' : 'risk');
@endphp
@if($standardEntries->isNotEmpty())
    <template data-standard-assessment-picker="{{ $isAspectPicker ? 'enviaspects' : 'hazards' }}">
        @include('user.assessment.illustration-select', ['pickerLabel' => $isAspectPicker ? 'Choose a standard aspect' : 'Choose a standard hazard', 'illustrationAiModule' => $isAspectPicker ? 'aspect' : 'risk'])
    </template>
@endif
