<div class="assessment-illustration-picker" data-illustration-picker>
    <input class="form-control form-control-sm mb-1" type="search" placeholder="Find a standard example" aria-label="Find a standard example" data-illustration-search>
    <select class="form-control form-control-sm" name="standard_visual" aria-label="{{ $pickerLabel }}" data-illustration-select>
        <option value="">{{ $pickerLabel }}</option>
        @foreach($standardEntries as $entry)
            <option value="{{ $entry->code }}" data-image="{{ $entry->image }}" @if(($selectedIllustration ?? null) === $entry->code) selected @endif>{{ $entry->name }}</option>
        @endforeach
    </select>
    @if(isset($illustrationAiModule) && config('risk_ai.enabled') && \App\Services\ModuleAiProvider::available('risk_ai'))
        <button type="button" class="btn btn-sm btn-outline-primary mt-1" data-illustration-suggest="{{ route('assessment.illustration.suggest') }}" data-module="{{ $illustrationAiModule }}">Suggest with AI</button>
        <small class="d-block">Sends this description to the configured AI provider.</small>
        <div class="small" role="status" data-illustration-suggestions></div>
    @endif
    <figure class="assessment-hazard-image assessment-picker-preview" data-illustration-preview hidden>
        <span class="assessment-hazard-art" aria-hidden="true"></span>
        <figcaption></figcaption>
    </figure>
</div>
