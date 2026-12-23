@php
    $title = $isApproval ? 'Approval decision' : 'Review decision';
    $remarksField = $isApproval ? 'higherremarks' : 'remarks';
    $proposalField = $isApproval ? 'higherproposal' : 'proposal';
    $choices = [
        2 => $isApproval
            ? ['Approve objective', 'The objective can move to results reporting.']
            : ['Accept objective', 'The objective moves to approval after all assigned reviewers accept.'],
        1 => ['Request changes', 'Return the objective for revision and resubmission.'],
    ];
@endphp
<div class="of-section-heading"><span>02</span><h2>{{ $title }}</h2></div>
<fieldset class="objective-decision-options" data-objective-decision>
    <legend>Decision <span class="text-danger" aria-hidden="true">*</span></legend>
    <div class="objective-decision-cards">
        @foreach($choices as $value => [$label, $description])
            <label class="objective-decision-card">
                <input type="radio" name="question" value="{{ $value }}" required @if((string) old('question') === (string) $value) checked @endif>
                <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
            </label>
        @endforeach
    </div>
</fieldset>
<div class="objective-decision-feedback">
    <div class="form-group">
        <label for="{{ $remarksField }}">Comments <span class="rf-optional">Optional</span></label>
        <textarea class="form-control" id="{{ $remarksField }}" name="{{ $remarksField }}" rows="2">{{ old($remarksField) }}</textarea>
    </div>
    <div class="form-group">
        <label for="{{ $proposalField }}">Suggested changes</label>
        <textarea class="form-control" id="{{ $proposalField }}" name="{{ $proposalField }}" rows="2"
            data-objective-proposal aria-describedby="{{ $proposalField }}-hint"
            @if((string) old('question') === '1') required @endif>{{ old($proposalField) }}</textarea>
        <small class="risk-field-hint" id="{{ $proposalField }}-hint">Required when requesting changes.</small>
    </div>
</div>
