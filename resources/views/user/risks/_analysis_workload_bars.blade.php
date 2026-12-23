@php
    $max = max(1, max($values));
@endphp
<div class="risk-workload-bars {{ $tone ?? '' }}" aria-hidden="true">
    @foreach($values as $label => $value)
        <div title="{{ $label }} · {{ $value }}">
            <div class="risk-review-bar-track">
                <div class="risk-review-bar risk-workload-bar" style="--review-share: {{ 100 * $value / $max }}%">
                    <strong>{{ number_format($value) }}</strong>
                </div>
            </div>
            <span>{{ $label }}</span>
        </div>
    @endforeach
</div>
