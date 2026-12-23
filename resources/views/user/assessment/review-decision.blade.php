<section aria-labelledby="assessment-review-decision-title">
    @include('shared.forms.section-heading', ['number' => '03', 'headingId' => 'assessment-review-decision-title', 'title' => 'Review decision'])
    <fieldset class="assessment-review-decision">
        <legend>Outcome</legend>
        <div class="assessment-review-choices">
            <label>
                <input type="radio" name="question" value="2" @if((string) old('question') === '2') checked @endif required>
                <span><strong>{{ $positiveLabel }}</strong><small>{{ $positiveHint }}</small></span>
            </label>
            <label>
                <input type="radio" name="question" value="1" @if((string) old('question') === '1') checked @endif>
                <span><strong>Needs improvement</strong><small>Return the assessment with your feedback.</small></span>
            </label>
        </div>
    </fieldset>
    <label for="assessment-review-proposal">Reviewer feedback</label>
    <textarea id="assessment-review-proposal" name="proposal" class="form-control" rows="4"
              @if($feedbackRequiredOnReturn) maxlength="2000" data-required-on-return aria-describedby="assessment-feedback-hint" @endif>{{ old('proposal', $feedback) }}</textarea>
    @if($feedbackRequiredOnReturn)
        <small class="assessment-field-hint" id="assessment-feedback-hint">Required when returning the assessment for improvement.</small>
    @endif
</section>
