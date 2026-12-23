@php
    $tone = [
        'Review Pending' => 'warning', 'Reviewed' => 'blue', 'Approved' => 'blue',
        'Rejected' => 'red', 'Partially Completed' => 'warning', 'Not Started' => 'secondary',
        'Completed' => 'success', 'Closed' => 'success',
    ][$status ?? ''] ?? 'secondary';
@endphp
<span class="status context-status status-{{ $tone }}">{{ $status ?: 'Unspecified' }}</span>
