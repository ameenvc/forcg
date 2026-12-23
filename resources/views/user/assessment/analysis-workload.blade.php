@php
    $ratings = array_slice($priority['ratingRows'], 1);
    $total = $priority['ratingRows']['item_count'][2];
    $colors = ['high_count' => '#de5971', 'medium_count' => '#dca541', 'low_count' => '#399985', 'unrated' => '#8796ad'];
    $offset = 0;
    $segments = [];
    foreach ($ratings as $key => $rating) {
        if ($total && $rating[2]) {
            $end = $offset + (100 * $rating[2] / $total);
            $segments[] = $colors[$key].' '.$offset.'% '.$end.'%';
            $offset = $end;
        }
    }
    $queues = [
        'overdue' => ['Overdue actions', 'Follow-ups with a past due date.'],
        'unsubmitted' => ['Awaiting submission', 'Follow-ups whose evidence has yet to be submitted.'],
        'verification' => ['Awaiting verification', 'Submitted follow-ups awaiting verification.'],
    ];
@endphp
<section class="record-workflow" aria-labelledby="assessment-current-workload">
    <div class="corrective-analysis-overview">
        <div class="corrective-analysis-section-heading">
            <h2 id="assessment-current-workload">Current workload</h2>
        </div>
        <div class="corrective-analysis-grid assessment-volume-grid assessment-workload-grid">
            <section class="corrective-analysis-panel" aria-labelledby="assessment-distribution-title">
                <h3 id="assessment-distribution-title">{{ $environmental ? 'Significance distribution' : 'Rating distribution' }}</h3>
                <p class="corrective-period-label">{{ isset($drilldown['opened_year']) ? 'Created in '.$drilldown['opened_year'] : 'All creation years' }}</p>
                <div class="assessment-rating-distribution">
                    <div class="assessment-rating-donut" style="--assessment-rating-fill: {{ $segments ? 'conic-gradient('.implode(', ', $segments).')' : 'var(--corrective-track)' }}" aria-hidden="true">
                        <div><strong>{{ number_format($total) }}</strong><small>{{ $environmental ? 'active aspects' : 'active risks' }}</small></div>
                    </div>
                    <table class="risk-count-table assessment-rating-legend" aria-label="{{ $environmental ? 'Active aspects by significance' : 'Active risks by rating' }}">
                        <thead class="sr-only"><tr><th scope="col">Rating</th><th scope="col">Count</th><th scope="col">Share</th></tr></thead>
                        <tbody>
                            @foreach($ratings as $key => [$label, $all, $active])
                                <tr>
                                    <th scope="row"><i style="background: {{ $colors[$key] }}" aria-hidden="true"></i>{{ $label }}</th>
                                    <td>{{ number_format($active) }}</td>
                                    <td>{{ $total ? round($active * 100 / $total) : 0 }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="corrective-period-label">{{ $total ? round($ratings['high_count'][2] * 100 / $total) : 0 }}% of {{ $environmental ? 'aspects' : 'risks' }} in this view are rated High.</p>
            </section>
            <section class="corrective-analysis-panel corrective-my-work" aria-labelledby="assessment-follow-up-title">
                <h3 id="assessment-follow-up-title">Where attention is needed</h3>
                <p class="corrective-period-label">Follow-up actions on active assessments.</p>
                <ul class="corrective-follow-up">
                    @foreach($queues as $queue => [$label, $description])
                        <li><a href="{{ $register.'?'.http_build_query($drilldown + ['attention' => $queue]) }}">
                            <strong class="corrective-follow-up-count @if($queue === 'overdue') corrective-analysis-overdue @endif">{{ number_format($priority['backlog']['followupCounts'][$queue]) }}</strong>
                            <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span><span aria-hidden="true">→</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>
            @include('user.assessment.analysis-monthly-workload')
        </div>
    </div>
</section>
