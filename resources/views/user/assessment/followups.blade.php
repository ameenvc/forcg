@php($followupUrl = route('assessment.followup.save', [$environmental ? 'aspects' : 'ohs', $environmental ? $assessment->Eid : $assessment->id, $record->item_id]))
<details class="mt-2">
    <summary>Follow-up actions ({{ $itemFollowups->count() }})</summary>
    @foreach($itemFollowups as $task)
        <div class="border rounded p-2 my-2">
            <strong>{{ $task->action }}</strong>
            <div>{{ $task->purpose === 'review' ? 'Scheduled review' : ($environmental ? 'Monitoring evidence' : 'Control verification') }}</div>
            <div>{{ $task->owner ?? 'Former user' }} · Due {{ $task->due_on }}</div>
            <div>{{ $task->verified_at ? 'Verified' : ($task->submitted_at ? 'Awaiting verification' : 'Open') }}
                @if(!$archived && !$task->verified_at && $task->due_on < today()->toDateString()) · <strong>Overdue</strong>@endif
            </div>
            @if($task->evidence)<p class="my-2">{{ $task->evidence }}</p>@endif
            @if(!$archived && !$task->verified_at && (int) $task->owner_id === (int) Auth::id())
                <form method="post" action="{{ $followupUrl }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="operation" value="submit">
                    <input type="hidden" name="followup" value="{{ $task->id }}">
                    <label class="d-block">Completion evidence
                        <textarea name="evidence" class="form-control" maxlength="4000" required placeholder="Record what was checked, when, the result and any evidence reference.">{{ $task->evidence }}</textarea>
                    </label>
                    <button class="btn btn-sm btn-outline-primary">Submit for verification</button>
                </form>
            @elseif(!$archived && !$task->verified_at && $task->submitted_at && $canEditItems)
                <form method="post" action="{{ $followupUrl }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="operation" value="verify">
                    <input type="hidden" name="followup" value="{{ $task->id }}">
                    <button class="btn btn-sm btn-outline-primary">Verify evidence</button>
                </form>
            @endif
        </div>
    @endforeach
    @if(!$archived && $followupOwners->isNotEmpty())
        <form method="post" action="{{ $followupUrl }}" class="mt-2">
            @csrf
            <input type="hidden" name="operation" value="assign">
            <label class="d-block">Purpose
                <select class="form-control" name="purpose" required>
                    <option value="control">{{ $environmental ? 'Monitoring evidence' : 'Control verification' }}</option>
                    <option value="review">Schedule review</option>
                </select>
            </label>
            <label class="d-block">Action
                <input class="form-control" name="action" maxlength="255" required placeholder="{{ $environmental ? 'Specify the monitoring method and applicable limit' : 'Specify the control and how it will be verified' }}">
            </label>
            <label class="d-block">Owner
                <select data-people-select class="form-control" name="owner" required>
                    <option value="">Select an owner</option>
                    @foreach($followupOwners as $ownerId => $ownerName)<option value="{{ $ownerId }}">{{ $ownerName }}</option>@endforeach
                </select>
            </label>
            <label class="d-block">Due date
                <input class="form-control" type="date" name="due_on" required>
            </label>
            <button class="btn btn-sm btn-primary">Assign action</button>
        </form>
    @endif
</details>
