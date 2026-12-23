@extends('layouts.backend')

@section('content')
@component('user.managementreview.frame', ['reviewTitle' => 'Management Review Analysis', 'reviewIcon' => 'fa-chart-bar'])
@include('user.managementreview.year-toolbar')
@php
    $selected = $series[$year];
    $meetingTotal = $selected['completed'] + $selected['scheduled'];
    $completion = $meetingTotal ? round(100 * $selected['completed'] / $meetingTotal) : null;
    $yearlyMetrics = [
        'completed' => ['Completed meetings', 'meeting', 'fa-check-circle'],
        'scheduled' => ['Scheduled meetings', 'scheduled', 'fa-calendar-alt'],
        'cancelled' => ['Cancelled meetings', 'cancelled', 'fa-calendar-times'],
        'decisions' => ['Recorded decisions', 'decision', 'fa-clipboard-check'],
        'overdue' => ['Current overdue backlog', 'overdue', 'fa-clock'],
    ];
    if ($directAvailable) {
        $yearlyMetrics['direct_overdue'] = ['Current overdue direct actions', 'overdue', 'fa-clock'];
    }
    $chartLink = function ($key, $metricYear) {
        if ($key === 'decisions') return route('management.analysis', ['year' => $metricYear, 'view' => 'decisions']).'#review-analysis-decisions';
        if ($key === 'direct_overdue') return route('management.actions', ['year' => $metricYear, 'source' => 'direct', 'status' => 'overdue']);
        if ($key === 'overdue') return route('management.actions', ['year' => $metricYear, 'status' => 'overdue', 'source' => 'meeting']);
        return route('management.meetings', ['year' => $metricYear, 'status' => ucfirst($key)]);
    };
@endphp
<div class="management-review-analysis-heading">
    <div>
        <h2>{{ $year }} review performance</h2>
        <p>Meetings are grouped by meeting year. Direct actions are grouped by the year they were assigned. Overdue follow-up reflects open actions as of {{ $today->format('d M Y') }}.</p>
    </div>
    @if($completion !== null)
        <span class="management-review-completion"><strong>{{ $completion }}%</strong> meeting completion <small>Completed out of scheduled and completed meetings</small></span>
    @endif
</div>
<div class="management-review-year-charts">
    @foreach($yearlyMetrics as $key => [$label, $tone, $icon])
        @if($key !== 'decisions' || $decisionsAvailable)
            @php($max = max(1, max(array_column($series, $key))))
            <section class="management-review-card management-review-year-chart" aria-label="{{ $label }} by meeting year">
                <h2><i class="fa {{ $icon }}" aria-hidden="true"></i>{{ $label }}</h2>
                <ul>
                    @foreach($series as $metricYear => $counts)
                        <li>
                            <a href="{{ $chartLink($key, $metricYear) }}" aria-label="{{ $label }}, {{ $metricYear }}, {{ $counts[$key] }}. View records">
                                <span>{{ $metricYear }}</span>
                                <span class="management-review-chart-track" aria-hidden="true">
                                    <span data-tone="{{ $tone }}" style="width: {{ 100 * $counts[$key] / $max }}%"></span>
                                </span>
                                <strong>{{ number_format($counts[$key]) }}</strong>
                                <i class="fa fa-chevron-right" aria-hidden="true"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach
    @unless($decisionsAvailable)
        <section class="management-review-card"><h2>Recorded decisions</h2><p class="management-review-empty">Decision data will be available after the decisions database update is installed.</p></section>
    @endunless
</div>

@if($view === 'decisions')
    <section class="management-review-card mt-3" id="review-analysis-decisions" aria-labelledby="review-analysis-decisions-title" data-review-table>
        <h2 id="review-analysis-decisions-title"><i class="fa fa-clipboard-check" aria-hidden="true"></i>Recorded decisions · {{ $year }}</h2>
        @if($decisions->isNotEmpty())
            @include('user.managementreview.table-filters', [
                'filterPlaceholder' => 'Search displayed decisions…',
                'filterOptions' => ['assigned' => 'Follow-up assigned', 'unassigned' => 'No follow-up assignment', 'completed' => 'Follow-up completed'],
            ])
            <div class="management-review-table table-responsive" role="region" aria-label="Recorded decisions table" tabindex="0">
                <table class="table table-vcenter risk-module-table mb-0">
                    <thead><tr><th scope="col">Agenda item and decision</th><th scope="col">Owner</th><th scope="col">Due date</th><th scope="col">Follow-up</th></tr></thead>
                    <tbody>
                        @foreach($decisions as $item)
                            <tr data-review-row="{{ $item->completed_at ? 'completed' : ($item->owner_id ? 'assigned' : 'unassigned') }}">
                                <td>
                                    <a href="{{ route('management.recordminutes', $item->schedule_id) }}#decision-{{ $item->id }}"><strong>{{ $item->title }}</strong></a>
                                    <div>{{ $item->decision }}</div>
                                </td>
                                <td>{{ optional($item->owner)->name ?: '—' }}</td>
                                <td>{{ $item->due_date ?: '—' }}</td>
                                <td>{{ $item->completed_at ? 'Completed' : ($item->owner_id ? 'Assigned' : '—') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="management-review-empty mt-2" data-review-no-match hidden>No displayed decisions match these filters.</p>
            <div class="mt-3">{{ $decisions->fragment('review-analysis-decisions')->links('shared.tables.pagination') }}</div>
        @else
            <p class="management-review-empty">No recorded decisions are available for {{ $year }}.</p>
        @endif
    </section>
@endif
@endcomponent
@endsection
