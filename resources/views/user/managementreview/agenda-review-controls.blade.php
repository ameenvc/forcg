@if($agendaReviewsAvailable)
    @php
        $topicReviews = $agendaReviews->get($topicKind.':'.$topicId, collect());
        $requestedReviewers = $topicReviews->pluck('reviewer_id')->map(fn ($id) => (int) $id)->all();
        $availableReviewers = $eligibleReviewers->reject(fn ($user) => in_array((int) $user->id, $requestedReviewers, true));
    @endphp
    @if($topicReviews->isNotEmpty() || ($data->status === 'Scheduled' && $availableReviewers->isNotEmpty()))
        <div class="management-agenda-reviews">
            @foreach($topicReviews as $review)
                <div class="management-agenda-review-status">
                    <div>
                        <strong>{{ optional($review->reviewer)->name ?: 'Reviewer unavailable' }}</strong>
                        @if($review->reviewed_at)
                            <span class="badge badge-success"><i class="fa fa-check" aria-hidden="true"></i> Reviewed</span>
                            <small>{{ $review->reviewed_at->copy()->setTimezone('Asia/Riyadh')->format('d M Y H:i') }} Riyadh</small>
                        @else
                            <span class="badge badge-warning">Review requested</span>
                            <small>Requested by {{ $review->requested_by }}</small>
                            @if($review->response_due)
                                <small>Due {{ $review->response_due }}@if($review->response_due < today('Asia/Riyadh')->toDateString()) · Overdue @endif</small>
                            @endif
                        @endif
                        @if($review->response_note)<p class="mb-0">{{ $review->response_note }}</p>@endif
                    </div>
                    @if(!$review->reviewed_at && $data->status === 'Scheduled' && $canManageConclusions && $availableReviewers->isNotEmpty())
                        <details>
                            <summary>Reassign</summary>
                            <form method="post" action="{{ route('management.agenda.review.request', $data->id) }}">
                                @csrf
                                <input type="hidden" name="topic_kind" value="{{ $topicKind }}">
                                <input type="hidden" name="topic_id" value="{{ $topicId }}">
                                <input type="hidden" name="replace_review_id" value="{{ $review->id }}">
                                <label for="reassign-reviewer-{{ $review->id }}">New reviewer</label>
                                <select class="form-control form-control-sm" id="reassign-reviewer-{{ $review->id }}" name="reviewer_id" required>
                                    <option value="">Select reviewer</option>
                                    @foreach($availableReviewers as $reviewer)<option value="{{ $reviewer->id }}">{{ $reviewer->name }}</option>@endforeach
                                </select>
                                @if($agendaResponseReady ?? false)
                                    <label for="reassigned-due-{{ $review->id }}">Response due</label>
                                    <input type="date" class="form-control form-control-sm" id="reassigned-due-{{ $review->id }}" name="response_due" value="{{ $review->response_due }}">
                                @endif
                                <button class="btn btn-sm btn-outline-primary" type="submit">Reassign review</button>
                            </form>
                        </details>
                    @endif
                    @if(!$review->reviewed_at && $data->status === 'Scheduled' && Auth::user() instanceof \App\User && (int) Auth::id() === (int) $review->reviewer_id)
                        <form method="post" action="{{ route('management.agenda.review.confirm', [$data->id, $review->id]) }}">
                            @csrf
                            @if($agendaResponseReady ?? false)
                                <label for="review-response-{{ $review->id }}">Review comment</label>
                                <textarea class="form-control form-control-sm" name="response_note" id="review-response-{{ $review->id }}" rows="2" maxlength="10000"></textarea>
                            @endif
                            <button class="btn btn-sm btn-outline-primary" type="submit"><i class="fa fa-check mr-1" aria-hidden="true"></i>Mark reviewed</button>
                        </form>
                    @endif
                </div>
            @endforeach
            @if($data->status === 'Scheduled' && $availableReviewers->isNotEmpty())
                <details>
                    <summary class="btn btn-sm btn-outline-primary">Request review</summary>
                    <form class="management-agenda-review-request" method="post" action="{{ route('management.agenda.review.request', $data->id) }}">
                        @csrf
                        <input type="hidden" name="topic_kind" value="{{ $topicKind }}">
                        <input type="hidden" name="topic_id" value="{{ $topicId }}">
                        <label class="sr-only" for="reviewer-{{ $topicKind }}-{{ $topicId }}">Reviewer for {{ $topicTitle }}</label>
                        <select class="form-control form-control-sm" name="reviewer_id" id="reviewer-{{ $topicKind }}-{{ $topicId }}" required>
                            <option value="">Select reviewer</option>
                            @foreach($availableReviewers as $reviewer)
                                <option value="{{ $reviewer->id }}">{{ $reviewer->name }}</option>
                            @endforeach
                        </select>
                        @if($agendaResponseReady ?? false)
                            <label for="review-due-{{ $topicKind }}-{{ $topicId }}">Response due</label>
                            <input class="form-control form-control-sm" type="date" name="response_due" id="review-due-{{ $topicKind }}-{{ $topicId }}">
                        @endif
                        <button class="btn btn-sm btn-primary" type="submit">Send request</button>
                    </form>
                </details>
            @endif
        </div>
    @endif
@endif
