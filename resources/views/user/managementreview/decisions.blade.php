@if($decisions->isNotEmpty())
    <section class="management-review-card mb-3" id="meeting-review-decisions" aria-labelledby="meeting-decisions-title">
        <h2 id="meeting-decisions-title"><i class="fa fa-clipboard-check" aria-hidden="true"></i>Review decisions</h2>
        @if($errors->any())
            <ul class="alert alert-danger" role="alert">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        @foreach($decisions as $item)
            <article class="management-review-decision">
                <div class="management-review-agenda-item mb-2">
                    <h3 id="decision-{{ $item->id }}">{{ $item->title }}</h3>
                    @include('user.managementreview.view-source')
                </div>
                @include('user.managementreview.agenda-review-controls', ['topicKind' => 'decision', 'topicId' => $item->id, 'topicTitle' => $item->title])
                @if($data->status === 'Scheduled' && !$item->completed_at && $canManageConclusions)
                    <form method="post" action="{{ route('management.decision.save', [$data->id, $item->id]) }}" aria-labelledby="decision-{{ $item->id }}">
                        @csrf
                        <input type="hidden" name="edited_item" value="{{ $item->id }}">
                        @php($restore = (string) old('edited_item') === (string) $item->id)
                        @if($dispositionReady)
                            <div class="form-group">
                                <label for="decision-disposition-{{ $item->id }}">Outcome</label>
                                <select name="disposition" id="decision-disposition-{{ $item->id }}" class="form-control">
                                    <option value="recorded">Decision recorded</option>
                                    <option value="deferred" {{ ($restore ? old('disposition') : $item->disposition) === 'deferred' ? 'selected' : '' }}>Deferred for follow-up</option>
                                </select>
                            </div>
                        @endif
                        <div class="form-group">
                            <label for="decision-text-{{ $item->id }}">Decision or reason for deferral</label>
                            <textarea class="form-control" name="decision" id="decision-text-{{ $item->id }}" rows="3" maxlength="10000" required>{{ $restore ? old('decision') : $item->decision }}</textarea>
                        </div>
                        <div class="management-review-fields management-review-fields-attendees mb-2">
                            <div>
                                <label for="decision-owner-{{ $item->id }}">Follow-up owner</label>
                                <select class="form-control" name="owner_id" id="decision-owner-{{ $item->id }}">
                                    <option value="">No follow-up assignment</option>
                                    @foreach($decisionOwners as $owner)
                                        <option value="{{ $owner->id }}" {{ ($restore ? old('owner_id') : $item->owner_id) == $owner->id ? 'selected' : '' }}>{{ $owner->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="decision-due-{{ $item->id }}">Follow-up due date</label>
                                <input class="form-control" type="date" name="due_date" id="decision-due-{{ $item->id }}" value="{{ $restore ? old('due_date') : $item->due_date }}">
                            </div>
                        </div>
                        <p class="management-review-empty mb-2">Set both an owner and a due date to track this decision in Action follow-up.</p>
                        @if($effectivenessReady)
                            @include('user.managementreview.effectiveness-plan', ['planKey' => 'meeting-'.$item->id, 'planDue' => $restore ? old('effectiveness_due') : $item->effectiveness_due, 'planEvidence' => $restore ? old('expected_evidence') : $item->expected_evidence])
                        @endif
                        <button class="btn btn-sm btn-primary" type="submit">Save decision</button>
                    </form>
                @else
                    @if($item->disposition === 'deferred')<span class="badge badge-warning">Deferred</span>@endif
                    <p>{{ $item->decision ?: 'No decision recorded.' }}</p>
                    @if($item->owner_id)
                        <p>{{ optional($item->owner)->name ?? 'Owner unavailable' }} · Due {{ \Carbon\Carbon::parse($item->due_date)->format('d M Y') }}</p>
                    @endif
                @endif
                @if($item->completed_at)
                    <span class="badge badge-success">Follow-up completed</span>
                    @if($item->completed_by)<small>{{ $item->completed_by }}</small>@endif
                    @if($item->completion_evidence)<p>{{ $item->completion_evidence }}</p>@endif
                @elseif($item->owner_id && $item->due_date && $data->status !== 'Cancelled' && ($canManageConclusions || (Auth::user() instanceof \App\User && (int) Auth::id() === (int) $item->owner_id)))
                    <form class="mt-2" method="post" action="{{ route('management.decision.complete', [$data->id, $item->id]) }}">
                        @csrf
                        @if($dispositionReady)
                            <label for="meeting-completion-{{ $item->id }}">Completion evidence</label>
                            <textarea class="form-control mb-2" id="meeting-completion-{{ $item->id }}" name="completion_evidence" rows="2" maxlength="10000"></textarea>
                        @endif
                        <button class="btn btn-sm btn-outline-primary" type="submit">Mark follow-up complete</button>
                    </form>
                @endif
                @if($effectivenessReady)
                    @include('user.managementreview.effectiveness-check', ['effectivenessKind' => 'meeting', 'canRecordEffectiveness' => $canManageConclusions])
                @endif
            </article>
        @endforeach
    </section>
@endif
