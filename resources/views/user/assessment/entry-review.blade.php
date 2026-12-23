<section class="assessment-entry-review" data-entry-panel="review" aria-labelledby="assessment-review-title" hidden>
    @include('shared.forms.section-heading', [
        'number' => '03',
        'headingId' => 'assessment-review-title',
        'title' => 'Review assessment',
        'description' => $entryEnvironmental
            ? 'Check the activity and significance ratings before sending the assessment for review and approval.'
            : 'Check the activity and the current and expected residual risk ratings before submitting.',
    ])
    <div class="assessment-entry-review-heading">
        <h3>Activity details</h3>
        <button type="button" class="btn btn-sm btn-outline-primary" data-entry-edit-details>Edit activity details</button>
    </div>
    <dl class="assessment-entry-review-context" data-entry-review-context>
        @foreach(['activity' => 'Activity', 'department' => 'Department', 'location' => 'Location', 'team' => 'Assessment team', 'owner' => 'Risk owner'] as $key => $label)
            <div data-entry-review-field="{{ $key }}" hidden>
                <dt>{{ $label }}</dt>
                <dd></dd>
            </div>
        @endforeach
    </dl>
    <h3>{{ $entryEnvironmental ? 'Aspects and significance' : 'Hazards and risk ratings' }}</h3>
    <ul class="assessment-entry-review-items" data-entry-review-items></ul>
    <p class="small mb-0 mt-3">After saving, use each item’s follow-up section to assign controls or reviews with an owner and due date. Record the verification method in the action. Reassess after relevant changes, incidents or monitoring exceedances.</p>
</section>
