@php
    // Optional trial end date. Shown when the Trial plan is selected or a date is already saved/entered,
    // so it also works without JavaScript and after validation errors.
    $trialValue = $trialEditing ? old('trial_ends_at', $trialCurrent) : $trialCurrent;
    $trialValue = is_string($trialValue) ? $trialValue : '';
    $trialVisible = $trialPlan === 'trial' || $trialValue !== '' || ($trialEditing && $errors->has('trial_ends_at'));
@endphp
<div class="{{ $trialColumn ?? 'mb-3' }}" data-trial-end @if(!$trialVisible) hidden @endif>
    <label class="form-label" for="{{ $trialId }}">Trial end date <span class="text-muted fw-normal">(optional)</span></label>
    <input class="form-control" type="date" id="{{ $trialId }}" name="trial_ends_at" value="{{ $trialValue }}" aria-describedby="{{ $trialId }}-hint" {{ ($trialReadonly ?? false) ? 'readonly' : '' }}>
    <small class="form-text text-muted" id="{{ $trialId }}-hint">Optional. Informational only; workspaces are not auto-suspended.</small>
</div>
