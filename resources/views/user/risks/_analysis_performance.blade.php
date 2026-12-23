@php
    $mitigation = $performance['mitigation'];
    $reviewQuery = ($openedYear ? ['opened_year' => $openedYear] : []) + (!empty($ratingYear) ? ['rating_year' => $ratingYear] : []);
@endphp
<section class="record-workflow risk-performance" aria-labelledby="risk-performance">
    <div class="corrective-analysis-overview">
        <div class="corrective-analysis-section-heading"><h2 id="risk-performance">Performance</h2></div>
        <div class="corrective-analysis-grid corrective-performance-grid">
            <section class="corrective-analysis-panel" aria-labelledby="risk-review-trend" data-risk-review-trend>
                <div class="corrective-trend-heading">
                    <h3 id="risk-review-trend">Periodic reviews due vs. completed</h3>
                    <nav class="corrective-trend-switch" aria-label="Periodic review trend period">
                        @foreach(['monthly' => 'Monthly', 'yearly' => 'Yearly'] as $period => $label)
                            <a href="{{ route('risk.analysis', $reviewQuery + ['review_period' => $period]) }}#risk-performance" data-review-period="{{ $period }}"
                                @if($reviewPeriod === $period) aria-current="true" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>
                </div>
                <p class="corrective-period-label">Due counts use current schedules and saved review due dates. Older reviews may only appear in Completed.</p>
                <div class="risk-review-legend" aria-hidden="true">
                    <span><i class="risk-review-due"></i>Due</span>
                    <span><i></i>Completed</span>
                </div>
                @foreach($performance['trends'] as $period => $trend)
                    <div data-review-period-panel="{{ $period }}" @if($reviewPeriod !== $period) hidden @endif>
                        <p class="corrective-period-label">{{ $trend['reviewWindow'] }}</p>
                        <div class="risk-review-bars" aria-hidden="true">
                            @foreach($trend['labels'] as $key => $label)
                                <div title="{{ $label }} · {{ $trend['dueReviews'][$key] }} due · {{ $trend['reviews'][$key] }} completed">
                                    <div class="risk-review-bar-track">
                                        <div class="risk-review-bar risk-review-due" style="--review-share: {{ 100 * $trend['dueReviews'][$key] / $trend['maxReviews'] }}%">
                                            <strong>{{ number_format($trend['dueReviews'][$key]) }}</strong>
                                        </div>
                                        <div class="risk-review-bar" style="--review-share: {{ 100 * $trend['reviews'][$key] / $trend['maxReviews'] }}%">
                                            <strong>{{ number_format($trend['reviews'][$key]) }}</strong>
                                        </div>
                                    </div>
                                    <span>{{ $period === 'monthly' ? substr($label, 0, 3) : $label }}</span>
                                </div>
                            @endforeach
                        </div>
                        <details class="corrective-trend-counts">
                            <summary>View period counts</summary>
                            <table class="risk-review-counts">
                                <thead><tr><th scope="col">Period</th><th scope="col">Due</th><th scope="col">Completed</th></tr></thead>
                                <tbody>
                                    @foreach($trend['labels'] as $key => $label)
                                        <tr><th scope="row">{{ $label }}</th><td>{{ number_format($trend['dueReviews'][$key]) }}</td><td>{{ number_format($trend['reviews'][$key]) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </details>
                    </div>
                @endforeach
            </section>

            <section class="corrective-analysis-panel risk-mitigation-performance" aria-labelledby="risk-mitigation-completion">
                <h3 id="risk-mitigation-completion">Mitigation actions completed</h3>
                <p class="corrective-period-label">As of {{ $backlogDate->format('d M Y') }} · All mitigation actions</p>
                @if($mitigation['total'])
                    <div class="corrective-analysis-gauge" style="--on-time: {{ 180 * $mitigation['completed'] / $mitigation['total'] }}deg" aria-hidden="true">
                        <strong class="overview-closure-percent">{{ $mitigation['rate'] }}%</strong>
                    </div>
                    <p class="overview-closure-caption">{{ number_format($mitigation['completed']) }} of {{ number_format($mitigation['total']) }} actions completed ({{ $mitigation['rate'] }}%)</p>
                    <dl class="risk-mitigation-counts">
                        <div><dt>Completed</dt><dd>{{ number_format($mitigation['completed']) }}</dd></div>
                        <div><dt>Still open</dt><dd>{{ number_format($mitigation['remaining']) }}</dd></div>
                    </dl>
                    <p class="corrective-period-label">Completed includes actions marked Completed or Closed.</p>
                @else
                    <p class="overview-closure-caption">No mitigation actions recorded</p>
                @endif
            </section>
        </div>
    </div>
</section>
