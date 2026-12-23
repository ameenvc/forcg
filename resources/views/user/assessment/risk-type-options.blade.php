<fieldset class="form-group assessment-risk-type-options">
    <legend class="col-sm-12 col-form-label">Type of risk</legend>
    <div class="assessment-risk-type-choices mx-3">
        @foreach(['Hazard Based Risk' => 'Hazard-based risk', 'Other Risk' => 'Other risk'] as $value => $label)
            <label>
                <input type="radio" name="type" value="{{ $value }}" required @if($selectedRiskType === $value) checked @endif>
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
