@php
    $gaugeScore = max(0, min(100, (float) $score));
    $scoreBand = $gaugeScore <= 39 ? 'Poor'
        : ($gaugeScore <= 59 ? 'Below average' : ($gaugeScore <= 74 ? 'Fair' : ($gaugeScore <= 89 ? 'Good' : 'Excellent')));
@endphp
<figure class="vendor-score-gauge">
    <figcaption class="vendor-score-caption">{{ $scoreLabel }}</figcaption>
    <div class="vendor-score-dial" aria-hidden="true" style="--vendor-score-angle: {{ $gaugeScore * 1.8 - 90 }}deg">
        <div class="vendor-score-arc"></div>
        <div class="vendor-score-needle"></div>
    </div>
    <strong class="vendor-score-value">{{ rtrim(rtrim(number_format($gaugeScore, 2, '.', ''), '0'), '.') }}%</strong>
    <span class="vendor-score-band">{{ $scoreBand }}</span>
</figure>
