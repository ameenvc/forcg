@php($supportReadOnly = $supportReadOnly ?? false)
<section class="assessment-criteria mb-3" data-ohs-support data-url="{{ route('ohsrisk.support', [], false) }}" data-department="{{ $supportDepartment ?? '' }}"
    data-division="{{ $supportDivision ?? '' }}" data-area="{{ $supportArea ?? '' }}" data-csrf="{{ csrf_token() }}"
    @if($supportReadOnly) data-trend-only @endif>
    <h2 class="h6">Assessment support</h2>
    <div class="department-directory-actions">
        @unless($supportReadOnly)<button type="button" class="btn btn-outline-primary" data-ohs-mode="compare">Compare first hazard rating</button>@endunless
        <button type="button" class="btn btn-outline-primary" data-ohs-mode="trend">Check reporting trends</button>
        @if(!$supportReadOnly && config('risk_ai.enabled') && \App\Services\ModuleAiProvider::available('risk_ai'))
            <button type="button" class="btn btn-outline-primary" data-ohs-mode="task">Suggest job steps and controls</button>
            <button type="button" class="btn btn-outline-primary" data-ohs-photo>Draft from photo</button>
            <input type="file" accept="image/jpeg,image/png,image/webp" capture="environment" aria-label="Walkthrough photo" data-ohs-photo-input hidden>
        @endif
    </div>
    @if(!$supportReadOnly && config('risk_ai.enabled') && \App\Services\ModuleAiProvider::available('risk_ai'))
        <p class="small mt-2">AI drafting sends the selected photo or task and relevant reviewed examples to the configured provider. Use photos without identifiable people or sensitive material.</p>
    @endif
    <p role="status" class="mt-2 mb-0" data-ohs-result></p>
    <ul class="mt-2 mb-0" data-ohs-candidates hidden></ul>
    @unless($supportReadOnly)
    <div data-ohs-suggestions hidden>
        <div data-ohs-output></div>
        <button type="button" class="btn btn-outline-primary" data-ohs-use>Use draft in empty first-row fields</button>
    </div>
    @endunless
</section>
<script defer src="{{ asset('js/ohs-support.js') }}?v={{ filemtime(public_path('js/ohs-support.js')) }}"></script>
