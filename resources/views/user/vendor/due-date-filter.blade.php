@php
    $dateFilter = $filters['due_date'] ?? $filters['due_period'] ?? $filters['due_by'] ?? null;
    $baseFilters = array_diff_key($filters, array_flip(['due_date', 'due_period', 'due_by']));
@endphp
<details class="vendor-due-filter">
    <summary>{{ $label }} @if($dateFilter)<small class="d-block">{{ $dateFilter }}</small>@endif</summary>
    <div class="vendor-due-filter-options">
        @if($dateFilter)<a href="{{ route('vendor.index', $baseFilters) }}">Clear filter</a>@endif
        @forelse($dueDates as $year => $months)
            <details @if(strpos($dateFilter ?? '', (string) $year) === 0) open @endif>
                <summary>{{ $year }}</summary>
                <a href="{{ route('vendor.index', $baseFilters + ['due_period' => $year]) }}">All of {{ $year }}</a>
                @foreach($months as $month => $days)
                    <details @if(strpos($dateFilter ?? '', $month) === 0) open @endif>
                        <summary>{{ \Carbon\Carbon::parse($month.'-01')->format('F') }}</summary>
                        <a href="{{ route('vendor.index', $baseFilters + ['due_period' => $month]) }}">Entire month</a>
                        @foreach($days as $day)
                            <a href="{{ route('vendor.index', $baseFilters + ['due_date' => $day]) }}">{{ \App\Helpers\SafetyDisplay::date($day) }}</a>
                        @endforeach
                    </details>
                @endforeach
            </details>
        @empty
            <span>No scheduled dates</span>
        @endforelse
    </div>
</details>
