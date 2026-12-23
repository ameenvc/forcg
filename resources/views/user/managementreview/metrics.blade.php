<div class="corrective-analysis-metrics">
    @foreach($metrics as [$label, $count, $icon, $tone])
        <div class="corrective-analysis-metric">
            <span class="corrective-analysis-metric-label"><i class="fa {{ $icon }}" aria-hidden="true"></i>{{ $label }}</span>
            <strong class="{{ $count > 0 ? $tone : '' }}">{{ number_format($count) }}</strong>
        </div>
    @endforeach
</div>
