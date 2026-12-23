@php
    $closedOn = $issue->closed ? strtotime($issue->closed) : false;
    $dueOn = $dueDate ? strtotime($dueDate) : false;
    $closedLate = $issue->status === 'closed after due'
        || ($closedOn !== false && $dueOn !== false && date('Y-m-d', $closedOn) > date('Y-m-d', $dueOn));
@endphp
<span class="badge" data-safety-tone="{{ $closedLate ? 'Moderate' : 'Low' }}">
    {{ $closedLate ? 'Closed after due' : 'Closed' }}
</span>
