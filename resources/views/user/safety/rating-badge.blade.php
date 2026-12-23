@php
    $tone = ['high' => 'High', 'moderate' => 'Moderate', 'medium' => 'Moderate', 'low' => 'Low'][strtolower(trim((string) $rating))] ?? 'Neutral';
@endphp
<span class="badge" data-safety-tone="{{ $tone }}">{{ $rating ?: '—' }}</span>
