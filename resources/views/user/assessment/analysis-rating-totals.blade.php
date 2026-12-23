@php
    $showArchived = $priority['showArchivedRatings'];
    $ratingFilters = ['high_count' => 'high', 'medium_count' => 'medium', 'low_count' => 'low'];
    $yearScope = isset($drilldown['opened_year']) ? 'Created in '.$drilldown['opened_year'] : 'All creation years';
@endphp
<section class="corrective-analysis-panel" aria-labelledby="assessment-rating-totals">
    <h3 id="assessment-rating-totals">{{ $environmental ? 'Aspect totals by significance' : 'Risk totals by rating' }}</h3>
    <p class="corrective-workload-caption">As of {{ today()->format('d M Y') }} · {{ $yearScope }}</p>
    <table class="risk-rating-totals risk-count-table">
        <thead><tr>
            <th scope="col">{{ $environmental ? 'Significance' : 'Rating' }}</th>
            <th scope="col">Total</th>
            @if($showArchived)<th scope="col">Active</th><th scope="col">Archived</th>@endif
            <th scope="col"><span class="sr-only">Active register</span></th>
        </tr></thead>
        <tbody>
            @foreach($priority['ratingRows'] as $field => [$label, $total, $active, $archived])
                @php($rating = $ratingFilters[$field] ?? null)
                <tr data-severity="{{ ['medium' => 'moderate'][$rating] ?? $rating }}">
                    <th scope="row">{{ $label }}</th>
                    <td><strong>{{ number_format($total) }}</strong></td>
                    @if($showArchived)
                        <td><strong>{{ number_format($active) }}</strong></td>
                        <td><strong>{{ number_format($archived) }}</strong></td>
                    @endif
                    <td>
                        @if($field === 'item_count' || $rating)
                            <a href="{{ $register.'?'.http_build_query($drilldown + ['items' => 1] + ($rating ? ['rating' => $rating] : [])) }}"
                                aria-label="View active {{ strtolower($label) }} in the register">→</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
