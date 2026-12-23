<section data-record-stage class="record-intake-panel" aria-labelledby="record-intake-review-title" hidden>
    @include('shared.forms.section-heading', [
        'number' => '03',
        'headingId' => 'record-intake-review-title',
        'title' => 'Review',
        'description' => 'Check the record, assignments, and attachments before submitting.',
    ])
    <div data-record-review></div>
</section>
