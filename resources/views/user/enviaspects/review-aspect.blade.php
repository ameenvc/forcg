<article class="assessment-review-card" data-review-item>
    <header class="assessment-review-card-heading">
        <h3 data-review-item-title>Aspect {{ $index + 1 }}</h3>
        <span class="assessment-rating assessment-rating-neutral" data-review-score aria-live="polite">Choose all five factors</span>
        @unless($aspect)
            <button type="button" class="btn btn-sm btn-outline-danger" data-review-remove>Remove aspect</button>
        @endunless
    </header>
    @if($aspect)
        <input type="hidden" name="slno[]" value="{{ $aspect->slno }}">
    @endif
    @if(!$periodic && $environmental_impact_details->isNotEmpty())
        <div class="assessment-review-template">
            <label>
                <span>Impact template</span>
                <select class="form-control" data-review-template>
                    <option value="">Choose a template</option>
                    @foreach($environmental_impact_details as $template)
                        <option value="{{ $template->id }}">{{ $template->title }}</option>
                    @endforeach
                </select>
            </label>
            <button type="button" class="btn btn-outline-primary" data-review-apply-template>Apply template</button>
            <p role="status" data-review-template-status></p>
        </div>
    @endif
    <div class="assessment-review-fields">
        <label>
            <span>{{ config('assessment_fields.labels.enviaspects') }}</span>
            <input type="text" class="form-control" name="aspects[]" value="{{ old('aspects.'.$index, optional($aspect)->enviaspects) }}" required>
        </label>
        <label>
            <span>{{ config('assessment_fields.labels.ER') }}</span>
            @php $condition = old('er.'.$index, optional($aspect)->ER); @endphp
            <select class="form-control" name="er[]">
                <option value="">Select condition</option>
                @foreach(array_unique(array_filter(['Emergency', 'Non Emergency', $condition])) as $option)
                    <option value="{{ $option }}" @if($condition === $option) selected @endif>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>{{ config('assessment_fields.labels.potential') }}</span>
            @php $impact = old('potential.'.$index, optional($aspect)->potential); @endphp
            @if($periodic)
                <select class="form-control" name="potential[]">
                    <option value="">Choose an impact</option>
                    @foreach(array_unique(array_filter(['Resource Depletion', 'Air Pollution', 'Water Pollution', 'Noise and Vibrational Effect', 'Land Contamination', 'Ozone Depletion', $impact])) as $option)
                        <option value="{{ $option }}" @if($impact === $option) selected @endif>{{ $option }}</option>
                    @endforeach
                </select>
            @else
                <input type="text" class="form-control" name="potential[]" value="{{ $impact }}">
            @endif
        </label>
        <label>
            <span>{{ config('assessment_fields.labels.control') }}</span>
            <input type="text" class="form-control" name="control[]" value="{{ old('control.'.$index, optional($aspect)->control) }}">
        </label>
        <label class="assessment-review-full-field">
            <span>{{ config('assessment_fields.labels.details') }}</span>
            <textarea class="form-control" rows="3" @if($periodic) readonly @else name="details[]" @endif>{{ old('details.'.$index, optional($aspect)->details) }}</textarea>
        </label>
    </div>
    <fieldset class="assessment-review-factors">
        <legend>Significance factors</legend>
        <div class="assessment-review-fields">
            @foreach($factorLabels as $key => $label)
                @php
                    $selected = old($key.'.'.$index, optional($aspect)->{$key});
                    $options = collect($factorChoices[$key])->mapWithKeys(function ($choice) {
                        return is_object($choice)
                            ? [(string) $choice->weightage => showDescriptions($choice->description).' ['.$choice->weightage.']']
                            : [(string) $choice => (string) $choice];
                    });
                    if ($selected !== null && $selected !== '' && !$options->has((string) $selected)) {
                        $options->put((string) $selected, 'Previously recorded ['.$selected.']');
                    }
                @endphp
                <label>
                    <span>{{ $label }}</span>
                    <select name="{{ $key }}[]" class="form-control" data-review-factor required>
                        <option value="">Select {{ strtolower($label) }}</option>
                        @foreach($options as $value => $optionLabel)
                            <option value="{{ $value }}" @if((string) $selected === (string) $value) selected @endif>{{ $optionLabel }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        </div>
    </fieldset>
</article>
