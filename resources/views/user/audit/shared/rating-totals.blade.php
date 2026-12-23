<p class="corrective-workload-caption">{{ $overview['ratingChart']['note'] }}</p>
<div class="audit-rating-totals" aria-hidden="true">
    <div class="audit-rating-row audit-rating-columns"><span>Rating</span><span>Total</span><span>Open</span><span>Closed</span><span></span></div>
</div>
<ul class="corrective-follow-up audit-rating-totals">
    @foreach($overview['ratingTotals'] as $rating => $ratingCounts)
        @php
            $ratingFilter = $overview['ratingFilters'][$rating] ?? null;
            $ratingQuery = array_merge($findingFilters, ['view' => 'all']);
            unset($ratingQuery['opened_year']);
            if ($overview['ratingOpenedYear']) {
                $ratingQuery['opened_year'] = $overview['ratingOpenedYear'];
            }
            if ($ratingFilter !== null) {
                $ratingQuery['finding_type'] = $ratingFilter;
            }
            $ratingUrl = $rating === 'Total' || $ratingFilter !== null ? route('action.viewlist', $ratingQuery) : null;
        @endphp
        <li data-rating="{{ strtolower($rating) }}">
            @if($ratingUrl)
                <a class="audit-rating-row" href="{{ $ratingUrl }}">
            @else
                <div class="audit-rating-row">
            @endif
                <strong>{{ $rating === 'Total' ? 'All findings' : $rating }}</strong>
                @foreach(['Total', 'Open', 'Closed'] as $status)
                    <span class="corrective-follow-up-count"><span class="sr-only">{{ $status }} </span>{{ number_format($ratingCounts[$status]) }}</span>
                @endforeach
            @if($ratingUrl)
                    <span aria-hidden="true">→</span>
                </a>
            @else
                    <span aria-hidden="true"></span>
                </div>
            @endif
        </li>
    @endforeach
</ul>
@if($overview['ratingTotals']['Total']['Total'] > $overview['ratingTotals']['Total']['Open'] + $overview['ratingTotals']['Total']['Closed'])
    <p class="corrective-workload-caption">Total includes findings with another recorded status.</p>
@endif
