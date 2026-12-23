@if($directReviewsAvailable)
    @php
        $entries = $directReviews->get($input['source'], collect());
        $latestComment = $entries->first(function ($entry) { return $entry->review_comment !== null; });
        $latestAction = $entries->first(function ($entry) { return $entry->action !== null; });
        $reviewedEntry = $entries->first(function ($entry) { return $entry->reviewed_at !== null; });
        $restore = old('source') === $input['source'] && old('submission_key');
    @endphp
    @if($input['review_changed'])
        <p class="management-review-direct-summary">
            <span class="badge badge-warning">Changed since last review</span>
            {{ number_format($input['review_baseline']['count']) }} at review · {{ number_format($input['count']) }} now
            @if($input['review_baseline']['count'] === $input['count']) · Matching records or filters changed @endif
        </p>
    @endif
    @if($reviewedEntry)
        <p class="management-review-direct-summary">
            <span class="badge badge-success"><i class="fa fa-check" aria-hidden="true"></i> Reviewed</span>
            {{ $reviewedEntry->actor_name }} · {{ $reviewedEntry->reviewed_at->copy()->setTimezone('Asia/Riyadh')->format('d M Y H:i') }} Riyadh
        </p>
    @endif
    @if($latestComment)
        <p class="management-review-direct-summary"><strong>Latest comment by {{ $latestComment->actor_name }}</strong> · {{ $latestComment->review_comment }}</p>
    @endif
    @if($latestAction)
        <p class="management-review-direct-summary">
            <a href="{{ route('management.actions', ['year' => $latestAction->created_at->copy()->setTimezone('Asia/Riyadh')->year, 'source' => 'direct']) }}">
                {{ $latestAction->completed_at ? 'Completed action' : 'Assigned action' }}
            </a>
            · {{ optional($latestAction->owner)->name ?: 'Owner unavailable' }} · Due {{ \Carbon\Carbon::parse($latestAction->due_date)->format('d M Y') }}
        </p>
    @endif
    @if($canReviewDirectly)
        <div class="management-review-direct-editor" id="direct-review-{{ $input['source'] }}" data-review-direct-editor @unless($restore || ($decisionEditor ?? false)) hidden @endunless>
            <form method="post" action="{{ route('management.direct-review.save') }}">
                @csrf
                <input type="hidden" name="source" value="{{ $input['source'] }}">
                <input type="hidden" name="year" value="{{ $year }}">
                @if($decisionEditor ?? false)<input type="hidden" name="decision_origin" value="1">@endif
                <input type="hidden" name="submission_key" value="{{ $restore ? old('submission_key') : (string) \Illuminate\Support\Str::uuid() }}">
                @if($restore && $errors->any())
                    <ul class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                @endif
                <label class="management-review-check">
                    <input type="checkbox" name="reviewed" value="1" {{ $restore && old('reviewed') ? 'checked' : '' }}>
                    Mark reviewed
                </label>
                @if($evidenceReady)
                    @php($evidence = \Illuminate\Support\Arr::only($input, ['source', 'count', 'fingerprint', 'scope_key', 'url']) + ['captured_at' => now('Asia/Riyadh')->toIso8601String()])
                    <input type="hidden" name="input_evidence" value="{{ $restore ? old('input_evidence', \Illuminate\Support\Facades\Crypt::encryptString(json_encode($evidence))) : \Illuminate\Support\Facades\Crypt::encryptString(json_encode($evidence)) }}">
                    <div class="form-group">
                        <label for="review-escalation-{{ $input['source'] }}">Management decision queue</label>
                        <select class="form-control" id="review-escalation-{{ $input['source'] }}" name="escalation">
                            <option value="">Keep current escalation status</option>
                            <option value="escalate" {{ $restore && old('escalation') === 'escalate' ? 'selected' : '' }}>Escalate for a decision</option>
                            @if($input['escalated'])<option value="resolve" {{ $restore && old('escalation') === 'resolve' ? 'selected' : '' }}>Clear escalation</option>@endif
                        </select>
                    </div>
                @endif
                <div class="form-group">
                    <label for="review-comment-{{ $input['source'] }}">Review comment</label>
                    <textarea class="form-control" id="review-comment-{{ $input['source'] }}" name="review_comment" rows="2" maxlength="10000">{{ $restore ? old('review_comment') : '' }}</textarea>
                </div>
                @if($directReviewOwners->isNotEmpty())
                    <div class="form-group">
                        <label for="review-action-{{ $input['source'] }}">Action to assign</label>
                        <textarea class="form-control" id="review-action-{{ $input['source'] }}" name="action" rows="2" maxlength="10000">{{ $restore ? old('action') : '' }}</textarea>
                    </div>
                    <div class="management-review-fields management-review-fields-attendees">
                        <div>
                            <label for="review-owner-{{ $input['source'] }}">Owner</label>
                            <select class="form-control" id="review-owner-{{ $input['source'] }}" name="owner_id">
                                <option value="">Select owner</option>
                                @foreach($directReviewOwners as $owner)
                                    <option value="{{ $owner->id }}" {{ $restore && old('owner_id') == $owner->id ? 'selected' : '' }}>{{ $owner->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="review-due-{{ $input['source'] }}">Due date</label>
                            <input class="form-control" id="review-due-{{ $input['source'] }}" name="due_date" type="date" value="{{ $restore ? old('due_date') : '' }}">
                        </div>
                    </div>
                    @if($evidenceReady)
                        @include('user.managementreview.effectiveness-plan', ['planKey' => $input['source'], 'planDue' => $restore ? old('effectiveness_due') : null, 'planEvidence' => $restore ? old('expected_evidence') : null])
                    @endif
                @endif
                <button class="btn btn-sm btn-primary mt-3" type="submit">{{ ($decisionEditor ?? false) ? 'Save decision' : 'Save direct review' }}</button>
            </form>
        </div>
    @endif
@endif
