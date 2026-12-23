<link rel="stylesheet" href="{{ asset('css/cgbod-forms.css') }}?v={{ filemtime(public_path('css/cgbod-forms.css')) }}">
<nav class="assessment-entry-steps" aria-label="Assessment progress" data-assessment-entry-steps hidden>
    <div class="assessment-entry-progress">
        <span data-entry-progress-label>Step 1 of 3</span>
        <small><span class="text-danger" aria-hidden="true">*</span> Required for submission</small>
    </div>
    @foreach(['details' => 'Activity details', 'items' => $entryEnvironmental ? 'Aspects and impacts' : 'Hazards and risks', 'review' => 'Review'] as $key => $label)
        <button type="button" class="assessment-entry-step" data-entry-step="{{ $key }}">
            <span class="assessment-entry-step-number" aria-hidden="true">{{ $loop->iteration }}</span>
            <span>{{ $label }}</span>
        </button>
    @endforeach
</nav>
<script defer src="{{ asset('js/assessment-entry-draft.js') }}?v={{ filemtime(public_path('js/assessment-entry-draft.js')) }}"></script>
