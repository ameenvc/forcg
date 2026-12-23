@php
    $tone = [
        'high' => 'high', 'hs' => 'high',
        'medium' => 'medium', 'moderate' => 'medium', 'ms' => 'medium',
        'low' => 'low', 'ns' => 'low',
    ][strtolower((string) $rating)] ?? 'neutral';
@endphp
<span class="assessment-rating assessment-rating-{{ $tone }}">{{ $ratingLabels[$rating] ?? $rating ?? '—' }}</span>
