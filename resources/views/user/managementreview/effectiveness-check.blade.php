@if($item->effectiveness_due)
    @php
        $checkKey = $effectivenessKind.'-'.$item->id;
        $checkDate = \Carbon\Carbon::parse($item->effectiveness_due, 'Asia/Riyadh');
    @endphp
    <details class="mt-2">
        <summary>
            @if($item->effectiveness_checked_at)
                Effectiveness checked
            @elseif($checkDate->lt(today('Asia/Riyadh')))
                Effectiveness check overdue
            @else
                Effectiveness check due {{ $checkDate->format('d M Y') }}
            @endif
        </summary>
        <p class="my-2"><strong>Expected evidence</strong><br>{{ $item->expected_evidence }}</p>
        @if($item->effectiveness_checked_at)
            <p>{{ $item->effectiveness_result }}</p>
            <small>{{ $item->effectiveness_checked_by }} · {{ \Carbon\Carbon::parse($item->effectiveness_checked_at)->setTimezone('Asia/Riyadh')->format('d M Y') }}</small>
        @elseif($item->completed_at && $canRecordEffectiveness)
            <form method="post" action="{{ route('management.effectiveness.save', [$effectivenessKind, $item->id]) }}">
                @csrf
                @if(isset($year))<input type="hidden" name="year" value="{{ $year }}">@endif
                <label for="check-result-{{ $checkKey }}">Outcome</label>
                <select id="check-result-{{ $checkKey }}" name="result" class="form-control" required>
                    <option value="">Select outcome</option>
                    <option>Effective</option><option>Partially effective</option><option>Ineffective</option>
                </select>
                <label class="mt-2" for="check-evidence-{{ $checkKey }}">Observed evidence</label>
                <textarea id="check-evidence-{{ $checkKey }}" name="evidence" class="form-control" rows="3" maxlength="10000" required></textarea>
                @if(($effectivenessOwners ?? collect())->isNotEmpty())
                    <details class="mt-2">
                        <summary>Assign further action</summary>
                        <label for="further-action-{{ $checkKey }}">Action</label>
                        <textarea id="further-action-{{ $checkKey }}" name="further_action" class="form-control" rows="2" maxlength="10000"></textarea>
                        <label for="further-owner-{{ $checkKey }}">Owner</label>
                        <select id="further-owner-{{ $checkKey }}" name="further_owner" class="form-control">
                            <option value="">Select owner</option>
                            @foreach($effectivenessOwners as $owner)<option value="{{ $owner->id }}">{{ $owner->name }}</option>@endforeach
                        </select>
                        <label for="further-due-{{ $checkKey }}">Due date</label>
                        <input id="further-due-{{ $checkKey }}" name="further_due" type="date" class="form-control">
                    </details>
                @endif
                <button class="btn btn-sm btn-outline-primary mt-2" type="submit">Record effectiveness</button>
            </form>
        @endif
    </details>
@endif
