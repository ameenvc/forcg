@php
    $tones = ['High' => 'red', 'Moderate' => 'warning', 'Low' => 'success', 'Approved' => 'success',
        'Review Pending' => 'warning', 'Completed' => 'blue', 'Disapproved' => 'red', 'Closed' => 'gray'];
@endphp
@if ($text)
    <span class="status status-{{ $tones[$text] ?? 'gray' }}">{{ $text }}</span>
@else
    —
@endif
