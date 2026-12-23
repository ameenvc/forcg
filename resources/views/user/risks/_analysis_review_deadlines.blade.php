<section class="corrective-analysis-panel" aria-labelledby="risk-review-deadlines">
    <h3 id="risk-review-deadlines">Review deadline exposure</h3>
    <p class="corrective-workload-caption">Active risks and risks awaiting periodic review in the selected creation years. Due soon includes today and the next 30 days.</p>
    @if($reviewDeadlines['available'])
        @foreach($reviewDeadlines['groups'] as $label => $reviews)
            @php($high = count(array_filter(array_column($reviews, 'high'))))
            @include('user.record-workflow.exception-records', ['label' => $label, 'records' => $reviews, 'countNote' => $high.' high risk'])
        @endforeach
    @else
        <p class="corrective-workload-caption">Review schedule data is unavailable.</p>
    @endif
</section>
