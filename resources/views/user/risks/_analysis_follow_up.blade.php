@php
    $yearQuery = $openedYear ? ['opened_year' => $openedYear] : [];
    $scope = $openedYear ? 'Created in '.$openedYear : 'All creation years';
    $followUp = [
        'overdue' => ['Overdue actions', 'Prioritise mitigation actions with a past due date.'],
        'not_started' => ['Not started', 'Start outstanding mitigation actions.'],
        'closure' => ['Awaiting closure', 'Review completed mitigation actions for closure.'],
    ];
    $departments = array_filter(array_map(fn ($counts) => $counts['high'], $backlog['workload']['departments']));
    ksort($departments, SORT_NATURAL | SORT_FLAG_CASE);
    arsort($departments);
    $departments = array_slice($departments, 0, 5, true);
    $maximum = max($departments ?: [1]);
    $ratings = array_diff_key($backlogRatingTotals, ['All risks' => true]);
    $totalRisks = max(1, $backlogRatingTotals['All risks']['total']);
@endphp
<div class="record-workflow risk-follow-up">
    <div class="corrective-analysis-overview">
        <div class="corrective-analysis-grid corrective-workload-grid">
            <section class="corrective-analysis-panel" aria-labelledby="risk-follow-up-title">
                <p class="corrective-analysis-eyebrow">Follow-up</p>
                <h2 id="risk-follow-up-title">Where attention is needed</h2>
                <p class="corrective-workload-caption">Mitigation actions on open risks.</p>
                <ul class="corrective-follow-up">
                    @foreach($followUp as $key => [$label, $description])
                        <li><a href="{{ route('mitigations.index', $yearQuery + ['queue' => $key]) }}">
                            <strong class="corrective-follow-up-count @if($key === 'overdue') corrective-analysis-overdue @endif">{{ number_format($backlog['workload']['mitigationQueues'][$key]) }}</strong>
                            <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span><span aria-hidden="true">→</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>

            <section class="corrective-analysis-panel" aria-labelledby="risk-top-departments" data-risk-export-panel>
                <p class="corrective-analysis-eyebrow">Department workload</p>
                <h2 id="risk-top-departments">Open high risks by department</h2>
                <label class="corrective-graph-select d-print-none"><input type="checkbox" data-risk-export> Include in export</label>
                <p class="corrective-workload-caption">Top five departments by open High-rated risk count.</p>
                @if($departments)
                    <ul class="corrective-department-bars" data-export-table="{{ json_encode(['title' => 'Open high risks by department', 'scope' => $scope, 'headers' => ['Department', 'Open high risks'], 'rows' => collect($departments)->map(fn ($count, $name) => [$name, $count])->values()->all()]) }}">
                        @foreach($departments as $name => $count)
                            <li>
                                <div><span>{{ $name }}</span><strong>{{ number_format($count) }}</strong></div>
                                <div class="corrective-department-track" aria-hidden="true"><span style="--bar-width: {{ 100 * $count / $maximum }}%"></span></div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="corrective-workload-caption">No open High-rated risks in this view.</p>
                @endif
            </section>

            <section class="corrective-analysis-panel" aria-labelledby="risk-ratings-overview" data-risk-export-panel>
                <h3 id="risk-ratings-overview">Risks by rating</h3>
                <label class="corrective-graph-select d-print-none"><input type="checkbox" data-risk-export> Include in export</label>
                <p class="corrective-workload-caption">Total risks at each rating level.</p>
                <ul class="corrective-category-bars" data-export-table="{{ json_encode(['title' => 'Risks by rating', 'scope' => $scope, 'headers' => ['Rating', 'Total'], 'rows' => collect($ratings)->map(fn ($counts, $rating) => [$rating, $counts['total']])->values()->all()]) }}">
                    @foreach($ratings as $rating => $counts)
                        <li data-severity="{{ strtolower($rating) }}">
                            <span>{{ $rating }}</span>
                            <div class="corrective-department-track" aria-hidden="true"><span style="--bar-width: {{ 100 * $counts['total'] / $totalRisks }}%"></span></div>
                            <strong>{{ number_format($counts['total']) }} total</strong>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('risk.index', $yearQuery + ['scope' => 'all']) }}">View all risks <span aria-hidden="true">→</span></a>
            </section>

            <section class="corrective-analysis-panel" aria-labelledby="risk-rating-totals" data-risk-export-panel>
                <div class="overview-backlog-heading">
                    <div>
                        <h3 id="risk-rating-totals">Risk totals by rating</h3>
                        <label class="corrective-graph-select d-print-none"><input type="checkbox" data-risk-export> Include in export</label>
                    </div>
                    <form method="get" action="{{ route('risk.analysis') }}#risk-rating-totals" class="corrective-overview-year-filter d-print-none" data-risk-rating-form>
                        @if($openedYear)<input type="hidden" name="opened_year" value="{{ $openedYear }}">@endif
                        <input type="hidden" name="review_period" value="{{ $reviewPeriod }}">
                        <label for="risk-rating-year">Created in</label>
                        <div class="overview-year-controls">
                            <input class="form-control" type="number" id="risk-rating-year" name="rating_year" min="1900" max="9998" placeholder="All years" value="{{ $ratingYear }}">
                            <button class="btn corrective-year-apply" type="submit">Apply</button>
                            <a class="btn corrective-year-reset" href="{{ route('risk.analysis', $yearQuery + ['review_period' => $reviewPeriod]) }}#risk-rating-totals" data-rating-reset>All years</a>
                        </div>
                    </form>
                </div>
                <span class="module-refresh-indicator" data-risk-rating-updating role="status" hidden>Updating…</span>
                <p data-risk-rating-status role="status" hidden></p>
                @include('user.risks._analysis_rating_totals')
            </section>
        </div>
    </div>
</div>
