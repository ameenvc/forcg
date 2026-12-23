@php
    $scope = $ratingYear ? 'Created in '.$ratingYear : 'All creation years';
    $query = ['scope' => 'all'] + ($ratingYear ? ['opened_year' => $ratingYear] : []);
    $exportRows = collect($ratingTotals)->map(fn ($counts, $rating) => [$rating, $counts['total'], $counts['open'], $counts['closed']])->values()->all();
@endphp
<div data-risk-rating-result data-export-table="{{ json_encode(['title' => 'Risk totals by rating', 'scope' => $scope, 'headers' => ['Rating', 'Total', 'Open', 'Closed'], 'rows' => $exportRows]) }}">
    <p class="corrective-workload-caption">As of {{ $backlogDate->format('d M Y') }} · {{ $scope }}</p>
    <table class="risk-rating-totals risk-count-table">
        <thead><tr><th scope="col">Rating</th><th scope="col">Total</th><th scope="col">Open</th><th scope="col">Closed</th><th scope="col"><span class="sr-only">Register</span></th></tr></thead>
        <tbody>
            @foreach($ratingTotals as $rating => $counts)
                <tr data-severity="{{ strtolower($rating) }}">
                    <th scope="row">{{ $rating }}</th>
                    @foreach($counts as $count)
                        <td><strong>{{ number_format($count) }}</strong></td>
                    @endforeach
                    <td><a href="{{ route('risk.index', $query + ($rating === 'All risks' ? [] : ['rank' => $rating])) }}" aria-label="View {{ strtolower($rating) }} in the risk register">→</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if($ratingTotals['All risks']['total'] !== $ratingTotals['All risks']['open'] + $ratingTotals['All risks']['closed'])
        <p class="corrective-workload-caption">Total includes risks with an unclassified workflow stage.</p>
    @endif
</div>
