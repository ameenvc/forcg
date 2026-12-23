<div class="assessment-entry-navigation" data-assessment-navigation
    data-draft-url="{{ url('user/module-drafts/'.$entryModule.'/'.$entryDraftKey) }}">
    <input type="hidden" name="_assessment_draft_version" value="">
    <div class="assessment-entry-draft" data-assessment-draft hidden>
        <button type="button" class="btn btn-outline-primary" data-save-entry-draft>Save draft</button>
        <button type="button" class="btn btn-outline-primary" data-restore-entry-draft hidden>Restore draft</button>
        <small role="status" data-entry-draft-status></small>
    </div>
    <div class="assessment-entry-step-actions" data-entry-step-actions hidden>
        <button type="button" class="btn btn-outline-primary" data-entry-back>Back</button>
        <button type="button" class="btn btn-primary" data-entry-next>Continue</button>
    </div>
    <div class="assessment-entry-step-actions" data-entry-submit>
        <button type="submit" class="btn btn-primary">Submit assessment</button>
    </div>
</div>
