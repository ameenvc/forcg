@php
    $percent = is_numeric($issue->average_percent ?? null) ? $issue->average_percent : null;
    if ($percent === null && preg_match('/(\d+(?:\.\d+)?)%/', (string) ($issue->impl_status ?? ''), $match)) {
        $percent = $match[1];
    }
@endphp
@include('shared.module-progress', ['percent' => $percent, 'label' => 'Action progress', 'empty' => $issue->impl_status ?: '—'])
