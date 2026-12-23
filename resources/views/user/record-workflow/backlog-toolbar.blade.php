@php
    $yearOptions = array_filter(array_map('intval', $backlogYears), fn ($year) => $year >= 1900 && $year <= 9998);
    if ($backlogYear) $yearOptions[] = (int) $backlogYear;
    $yearOptions = array_unique($yearOptions);
    rsort($yearOptions, SORT_NUMERIC);
@endphp
@once
<script defer src="{{ versionedCache('js/backlog-year-toolbar.js') }}"></script>
@endonce
@component('shared.forms.analysis-toolbar', [
    'analysisToolbarText' => $backlogAsOf.(!empty($backlogNote) ? ' · '.$backlogNote : ''),
    'analysisToolbarId' => $backlogAnchor ?? null,
    'analysisToolbarClass' => 'workflow-backlog-toolbar',
])
    <form method="get" action="{{ $backlogAction }}" class="d-print-none {{ $backlogFormClass ?? '' }}" data-backlog-year-form>
        @foreach($backlogFilterContext as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}" @if($value === null) disabled @endif>
        @endforeach
        <label for="{{ $backlogInputId }}">{{ $backlogYearLabel ?? 'Backlog creation year' }}</label>
        <select class="form-control" id="{{ $backlogInputId }}" name="{{ $backlogYearName ?? 'opened_year' }}" data-backlog-year-select>
            <option value="">All years</option>
            @foreach($yearOptions as $year)
                <option value="{{ $year }}" @if((int) $backlogYear === $year) selected @endif>{{ $year }}</option>
            @endforeach
        </select>
        <button class="btn corrective-year-apply" type="submit" data-backlog-year-apply>Apply</button>
    </form>
@endcomponent
