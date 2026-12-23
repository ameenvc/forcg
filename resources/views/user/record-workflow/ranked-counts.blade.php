<section class="corrective-analysis-panel" aria-labelledby="{{ $rankedTitleId }}">
    <h3 id="{{ $rankedTitleId }}">{{ $chart['title'] }}</h3>
    @if($chart['note'])
        <p class="corrective-workload-caption">{{ $chart['note'] }}</p>
    @endif
    @php($counts = $chart['series']['Records'])
    @if($counts)
        <ul class="corrective-department-bars">
            @foreach(array_slice($chart['labels'], 0, 5) as $index => $label)
                <li>
                    <div><span>{{ $label }}</span><strong>{{ number_format($counts[$index]) }}</strong></div>
                    <div class="corrective-department-track" aria-hidden="true">
                        <span style="--bar-width: {{ 100 * $counts[$index] / max($counts) }}%"></span>
                    </div>
                </li>
            @endforeach
        </ul>
        @if(count($counts) > 5)
            <details class="corrective-trend-counts">
                <summary>View all counts</summary>
                @include('user.record-workflow.operational-chart-counts', ['categoryLabel' => 'Category'])
            </details>
        @endif
    @else
        <p class="corrective-workload-caption">No matching records.</p>
    @endif
</section>
