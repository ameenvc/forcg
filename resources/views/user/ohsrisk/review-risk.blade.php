<article class="assessment-review-card" data-review-item>
    <header class="assessment-review-card-heading">
        <h3>Hazard {{ $index + 1 }}</h3>
    </header>
    <input type="hidden" name="slno[]" value="{{ $risk->id }}">
    <div class="assessment-review-fields">
        <label>
            <span>{{ config('assessment_fields.labels.R_NR_EM') }}</span>
            @php
                $condition = old('R_NR_EM.'.$index, $risk->R_NR_EM);
                $conditions = array_unique(array_filter(['Routine', 'Non Routine', 'Emergency', $condition]));
            @endphp
            <select class="form-control" name="R_NR_EM[]" required>
                <option value="">Choose a condition</option>
                @foreach($conditions as $option)
                    <option value="{{ $option }}" @if($condition === $option) selected @endif>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>{{ config('assessment_fields.labels.hazards') }}</span>
            <textarea class="form-control" rows="2" name="hazards[]" required>{{ old('hazards.'.$index, $risk->hazards) }}</textarea>
        </label>
        <label>
            <span>{{ config('assessment_fields.labels.affect') }}</span>
            <textarea class="form-control" rows="2" name="affect[]">{{ old('affect.'.$index, $risk->affect) }}</textarea>
        </label>
    </div>
    @foreach([
        ['Current risk', 'control', 'OrS', 'OrL'],
        ['Expected residual risk', 'additional', 'RS', 'RL'],
    ] as [$legend, $control, $severity, $likelihood])
        <fieldset class="assessment-review-factors" data-review-risk-rating>
            <legend>{{ $legend }}</legend>
            <div class="assessment-review-fields">
                <label>
                    <span>{{ config('assessment_fields.labels.'.$control) }}</span>
                    <textarea class="form-control" rows="2" name="{{ $control }}[]">{{ old($control.'.'.$index, $risk->{$control}) }}</textarea>
                </label>
                @foreach([$severity, $likelihood] as $factor)
                    <label>
                        <span>{{ config('assessment_fields.labels.'.$factor) }}</span>
                        <select class="form-control" name="{{ $factor }}[]" data-review-factor required>
                            <option value="">Choose a value</option>
                            @foreach(range(1, 4) as $value)
                                <option value="{{ $value }}" @if((string) old($factor.'.'.$index, $risk->{$factor}) === (string) $value) selected @endif>{{ $value }}</option>
                            @endforeach
                        </select>
                    </label>
                @endforeach
            </div>
            <p class="assessment-review-risk-score"><span class="assessment-rating assessment-rating-neutral" data-review-score aria-live="polite"></span></p>
        </fieldset>
    @endforeach
    <label class="assessment-review-monitor">
        <span>{{ config('assessment_fields.labels.monitor') }}</span>
        <textarea class="form-control" name="monitor[]" rows="2">{{ old('monitor.'.$index, $risk->monitor) }}</textarea>
    </label>
</article>
