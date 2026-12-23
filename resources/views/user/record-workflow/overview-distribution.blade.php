@php
    $counts = $chart['series']['Records'];
    $total = array_sum($counts);
    $palette = $distributionPalette ?? ['#596bb0', '#3b9e86', '#e6b04b', '#e85d76', '#8167a4', '#5597ab', '#8e9bb1'];
    $legend = [];
    $stops = [];
    $start = 0;
    foreach ($chart['labels'] as $index => $label) {
        $color = $distributionColors[$label] ?? $palette[$index % count($palette)];
        $share = $total ? 100 * $counts[$index] / $total : 0;
        $end = $start + $share;
        $stops[] = $color.' '.$start.'% '.$end.'%';
        $legend[] = [$label, $counts[$index], $share, $color];
        $start = $end;
    }
@endphp
<section class="corrective-analysis-panel" aria-labelledby="{{ $distributionId }}">
    <h3 id="{{ $distributionId }}">{{ $distributionTitle }}</h3>
    <p class="corrective-workload-caption">Current snapshot</p>
    @if($total)
        <div class="corrective-analysis-distribution corrective-trend-counts">
            <div class="corrective-analysis-ring" style="--stage-chart: conic-gradient({{ implode(', ', $stops) }})">
                <span><strong>{{ number_format($total) }}</strong> {{ $distributionUnit }}</span>
            </div>
            <ul class="corrective-analysis-legend" aria-label="{{ $distributionTitle }} counts and percentages">
                @foreach($legend as [$label, $count, $share, $color])
                    <li style="--stage-color: {{ $color }}">
                        <i aria-hidden="true"></i><span>{{ $label }}</span>
                        <strong>{{ number_format($count) }}</strong><small>{{ round($share) }}%</small>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <p class="corrective-workload-caption">No matching records.</p>
    @endif
</section>
