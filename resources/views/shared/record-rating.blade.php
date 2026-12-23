@php
    $ratingLabel = trim((string) $rating);
    $ratingTone = ['high' => 'high', 'moderate' => 'moderate', 'medium' => 'moderate', 'low' => 'low'][strtolower($ratingLabel)] ?? 'unassessed';
@endphp
@if($ratingLabel !== '' && $ratingLabel !== '-')
    <span class="server-rating server-rating-{{ $ratingTone }}">{{ $ratingLabel }}</span>
@else
    —
@endif
