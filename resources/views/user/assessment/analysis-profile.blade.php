<section class="assessment-insights-panel assessment-insights-section assessment-analysis-feature">
@if($environmental)
    <h2>Significance by emergency classification</h2>
    <p>See where high-significance impacts coincide with emergency conditions.</p>
    <div class="assessment-analysis-metrics">
        <div><strong>{{ number_format((int) $priority['profile']['drivers']->high_regulatory) }}</strong><span>High significance with regulatory weight 2</span></div>
        <div><strong>{{ number_format((int) $priority['profile']['drivers']->regulatory_weight_two) }}</strong><span>Aspects with regulatory weight 2</span></div>
        <div><strong>{{ number_format((int) $priority['profile']['drivers']->missing_score) }}</strong><span>Aspects missing a positive score</span></div>
    </div>
    <div class="table-responsive">
        <table class="table assessment-analysis-matrix">
            <thead><tr><th scope="col">Classification</th><th scope="col">High</th><th scope="col">Medium</th><th scope="col">No significance</th><th scope="col">Unrated</th></tr></thead>
            <tbody>
                @foreach($priority['profile']['counts'] as $classification => $counts)
                    <tr><th scope="row">{{ $classification }}</th>
                        @foreach(['HS' => 'high_count', 'MS' => 'medium_count', 'NS' => 'low_count', 'unrated' => 'unrated'] as $key => $band)
                            <td><span data-matrix-band="{{ $band }}" class="{{ !empty($counts[$key]) ? 'has-items' : '' }}">{{ $counts[$key] ?? 0 }}</span></td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    @php($paired = $priority['profile']['paired'])
    <h2>Original vs. residual risk</h2>
    <p>Heatmaps count recorded likelihood and severity pairs. Score comparisons use {{ number_format((int) $paired->pairs) }} hazards with both scores recorded.</p>
    <div class="assessment-analysis-metrics">
        <div><strong>{{ number_format((int) $paired->reduced) }}</strong><span>Lower residual score</span></div>
        <div><strong>{{ number_format((int) $paired->unchanged) }}</strong><span>Unchanged score</span></div>
        <div><strong>{{ number_format((int) $paired->increased) }}</strong><span>Higher residual score</span></div>
        <div><strong>{{ $paired->pairs ? number_format($paired->original_mean, 1).' → '.number_format($paired->residual_mean, 1) : '—' }}</strong><span>Average original → residual</span></div>
    </div>
    <div class="assessment-analysis-heatmaps">
        @foreach($priority['profile']['matrices'] as $kind => $cells)
            <div class="table-responsive">
                <table class="table assessment-analysis-matrix">
                    <caption>{{ ucfirst($kind) }} risk · Likelihood ↓ / Severity →</caption>
                    <thead><tr><th scope="col">L × S</th>@foreach(range(1, 4) as $severity)<th scope="col">{{ $severity }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach(range(4, 1) as $likelihood)
                            <tr><th scope="row">{{ $likelihood }}</th>
                                @foreach(range(1, 4) as $severity)
                                    @php($score = $severity * $likelihood)
                                    @php($count = $cells[$likelihood][$severity] ?? 0)
                                    <td><span data-matrix-band="{{ $score < 4 ? 'low_count' : ($score < 8 ? 'medium_count' : 'high_count') }}" class="{{ $count ? 'has-items' : '' }}">{{ $count }}</span></td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
@endif
</section>
