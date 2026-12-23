@php
    $outcomes = ['met' => 'Met', 'below' => 'Not met', 'unreported' => 'Unreported', 'criteria' => 'Criteria incomplete'];
    $counts = $department['counts'];
    $linkFilters = $isTotal ? $filters : $filters + ['department' => $department['id'] ?? 'unrecorded'];
    $departmentUrl = route('objectives.portfolio', $linkFilters);
    $countColumns = ['total' => $counts['total'], 'approved' => $counts['approved'], 'unapproved' => $counts['total'] - $counts['approved']];
@endphp
<tr role="row" @if($isTotal) class="objective-department-list-total" @else data-department-name="{{ $department['name'] }}" @endif>
    <th scope="row" role="rowheader">
        <a href="{{ $departmentUrl }}">{{ $department['name'] }}</a>
    </th>
    <td role="cell" data-label="Objectives">
        <div class="objective-department-counts">
            @foreach($countColumns as $metric => $count)
                <span data-count-kind="{{ $metric }}">
                    @if($count)
                        <a href="{{ route('objectives.portfolio', $linkFilters + ($metric === 'total' ? [] : ['metric' => $metric])) }}"
                            aria-label="{{ $department['name'] }}, {{ $count }} {{ $metric }} objectives">{{ number_format($count) }}</a>
                    @else
                        <strong>0</strong>
                    @endif
                    <small>{{ ucfirst($metric) }}</small>
                </span>
            @endforeach
        </div>
    </td>
    <td role="cell" data-label="Reporting coverage" class="objective-department-report-coverage">
        @if($counts['approved'])
            <span><strong>{{ number_format($counts['reported']) }} of {{ number_format($counts['approved']) }}</strong> reported</span>
            <progress value="{{ $counts['reported'] }}" max="{{ $counts['approved'] }}" aria-label="Approved objectives reported for {{ $department['name'] }}"></progress>
        @else
            <span aria-label="No approved objectives">—</span>
        @endif
    </td>
    <td role="cell" data-label="Last report" class="objective-department-report-date">
        @if($department['last_report'])
            <time datetime="{{ $department['last_report'] }}">{{ date('d M Y', strtotime($department['last_report'])) }}</time>
        @else
            {{ $department['has_reports'] ? 'Date not recorded' : 'No report' }}
        @endif
    </td>
    <td role="cell" data-label="Target status">
        @if($counts['approved'])
            <div class="objective-department-outcomes">
                @foreach($outcomes as $outcome => $label)
                    @if($counts[$outcome])
                        <span class="objective-outcome objective-outcome-{{ $outcome }}">{{ number_format($counts[$outcome]) }} {{ $label }}</span>
                    @endif
                @endforeach
            </div>
        @else
            <span class="objective-analysis-caption">No approved objectives</span>
        @endif
    </td>
    <td role="cell" class="objective-department-action">
        <a href="{{ $departmentUrl }}" aria-label="View objectives for {{ $department['name'] }}">
            @include('user.audit.shared.icon', ['auditIcon' => 'arrow-right'])
        </a>
    </td>
</tr>
