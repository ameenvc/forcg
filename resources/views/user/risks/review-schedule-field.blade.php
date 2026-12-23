@if(\Illuminate\Support\Facades\Schema::hasColumn('risks','next_review_date'))
<div class="form-group rf-review-date-field"><label for="next-review-date">Next risk review date</label><input class="form-control" type="date" id="next-review-date" name="next_review_date" min="{{ now()->toDateString() }}" value="{{ old('next_review_date',optional(app(\App\Services\RiskReviewStatus::class)->date($dat->next_review_date??null))->toDateString()) }}"><small>Set the next review deadline using your company’s risk review policy. Leave blank only if no review is scheduled.</small></div>
@endif
