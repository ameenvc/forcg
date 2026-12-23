<div data-review-table>
    @if($directActions->isNotEmpty())
        @include('user.managementreview.table-filters', [
            'filterPlaceholder' => 'Search displayed actions…',
            'filterOptions' => ['overdue' => 'Overdue', 'open' => 'Open', 'completed' => 'Completed'],
        ])
        <div class="management-review-table table-responsive" role="region" aria-label="Direct management actions" tabindex="0">
            <table class="table table-vcenter risk-module-table mb-0">
                <thead><tr><th scope="col">Action</th><th scope="col">Owner</th><th scope="col">Due date</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach($directActions as $item)
                        @php($status = $item->completed_at ? 'completed' : ($item->due_date < $today->toDateString() ? 'overdue' : 'open'))
                        <tr data-review-row="{{ $status }}">
                            <td>
                                <strong>{{ $item->action }}</strong>
                                <small class="d-block">{{ $item->title }} · Assigned by {{ $item->actor_name }}</small>
                                @if(preg_match('/^effectiveness-(meeting|direct)-([0-9]+)$/D', $item->source, $origin))
                                    @if($origin[1] === 'meeting' && $originMeetings->has((int) $origin[2]))
                                        <a href="{{ route('management.recordminutes', $originMeetings->get((int) $origin[2])) }}#decision-{{ $origin[2] }}">Original effectiveness check</a>
                                    @elseif($origin[1] === 'direct')
                                        <a href="{{ route('management.actions', ['source' => 'direct', 'action_id' => $origin[2]]) }}">Original action</a>
                                    @endif
                                @endif
                            </td>
                            <td>{{ optional($item->owner)->name ?: 'Owner unavailable' }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->due_date)->format('d M Y') }}</td>
                            <td>
                                <span class="badge {{ ['completed' => 'badge-success', 'overdue' => 'badge-danger', 'open' => 'badge-primary'][$status] }}">{{ ucfirst($status) }}</span>
                                @if($item->completed_at)
                                    <small class="d-block">{{ $item->completed_by }} · {{ $item->completed_at->copy()->setTimezone('Asia/Riyadh')->format('d M Y') }}</small>
                                    @if($item->completion_evidence)<p class="mb-0">{{ $item->completion_evidence }}</p>@endif
                                @elseif($canReviewDirectly || (Auth::user() instanceof \App\User && (int) Auth::id() === (int) $item->owner_id))
                                    <form class="mt-1" method="post" action="{{ route('management.direct-review.complete', $item->id) }}">
                                        @csrf
                                        <input type="hidden" name="year" value="{{ $year }}">
                                        @if($directCompletionReady)
                                            <label for="direct-completion-{{ $item->id }}">Completion evidence</label>
                                            <textarea class="form-control mb-2" id="direct-completion-{{ $item->id }}" name="completion_evidence" rows="2" maxlength="10000"></textarea>
                                        @endif
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Mark complete</button>
                                    </form>
                                @endif
                                @if($effectivenessReady)
                                    @include('user.managementreview.effectiveness-check', ['effectivenessKind' => 'direct', 'canRecordEffectiveness' => $canReviewDirectly])
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="management-review-empty mt-2" data-review-no-match hidden>No displayed actions match these filters.</p>
        <div class="mt-3">{{ $directActions->links('shared.tables.pagination') }}</div>
    @else
        <p class="management-review-empty">No direct actions match this view.</p>
    @endif
</div>
