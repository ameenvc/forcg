@php
    $ratingQuery = isset($filters['rating_year']) ? ['rating_year' => $filters['rating_year']] : [];
    $findingQuery = request()->only(['q', 'opened_year']);
    $findingQuery = array_filter($findingQuery, static fn ($value) => $value !== null && $value !== '');
    $scheduleQuery = request()->only(['year', 'schedule_q', 'period']);
    $scheduleQuery = array_filter($scheduleQuery, static fn ($value, $key) => $key === 'year' || ($value !== null && $value !== ''), ARRAY_FILTER_USE_BOTH);
    if (array_key_exists('year', $scheduleQuery)) {
        $scheduleQuery['year'] = $scheduleQuery['year'] ?? '';
    }
@endphp
@if($analysisBlock === 'attention')
    @include('user.record-workflow.backlog-toolbar', [
        'backlogAnchor' => 'backlog',
        'backlogAsOf' => $findingAnalysis['overview']['periods']['backlog'],
        'backlogYear' => $findingAnalysis['filters']['opened_year'] ?? null,
        'backlogYears' => $findingAnalysis['overview']['backlogYears'],
        'backlogInputId' => 'audit-findings-year',
        'backlogAction' => route('audit.analysis').'#backlog',
        'backlogFilterContext' => $scheduleQuery + $ratingQuery + array_intersect_key($findingQuery, ['q' => true]),
        'backlogFormClass' => 'audit-block-filters',
    ])
@else
<form method="get" class="audit-block-filters" action="{{ route('audit.analysis').'#audit-insights-schedules' }}" aria-label="Audit programme filters">
@foreach($ratingQuery as $filterName => $filterValue)
<input type="hidden" name="{{ $filterName }}" value="{{ $filterValue }}">
@endforeach
@foreach($findingQuery as $filterName => $filterValue)
<input type="hidden" name="{{ $filterName }}" value="{{ $filterValue }}">
@endforeach
<label for="audit-analysis-year">Schedule year<input class="form-control" id="audit-analysis-year" name="year" type="number" min="1900" max="9998" placeholder="All years" value="{{ $filters['year']??'' }}"></label>
<label for="audit-analysis-schedule-search">Search audits<input class="form-control" id="audit-analysis-schedule-search" type="search" name="schedule_q" value="{{ $filters['schedule_q']??'' }}" placeholder="Audit, department or auditor"></label>
<button class="btn audit-primary" type="submit">Apply</button><a class="btn audit-secondary" href="{{ route('audit.analysis',array_merge($findingQuery, $ratingQuery, ['year'=>''])).'#audit-insights-schedules' }}">All years</a>
</form>
@endif
