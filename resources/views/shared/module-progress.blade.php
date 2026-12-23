@php
    $progressValue = $percent ?? null;
    $progressValue = is_string($progressValue) ? rtrim(trim($progressValue), '%') : $progressValue;
    $progressValue = is_numeric($progressValue) ? max(0, min(100, $progressValue + 0)) : null;
    $progressComplete = ($completed ?? false) || $progressValue == 100;
    $progressCaption = $caption ?? ($progressValue == 100 ? 'Completed' : ($progressValue == 0 ? 'Not started' : 'In progress'));
@endphp
@if($progressValue === null)
    {{ $empty ?? '—' }}
@else
    <div class="mitigation-progress {{ $progressComplete ? 'is-complete' : '' }}">
        <div class="mitigation-progress-label"><span>{{ $progressCaption }}</span><strong>{{ $progressValue }}%</strong></div>
        <div class="mitigation-progress-track" role="progressbar" aria-label="{{ $label ?? 'Progress' }}: {{ $progressCaption }}" aria-valuenow="{{ $progressValue }}" aria-valuemin="0" aria-valuemax="100">
            <div class="mitigation-progress-fill" style="width:{{ $progressValue }}%"></div>
        </div>
        @isset($filterText)
            <span class="sr-only">{{ $filterText }}</span>
        @endisset
    </div>
@endif
