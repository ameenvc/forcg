@if($correctiveType)
    @php($colors = $correctiveType->chipColors())
    <span class="server-rating" data-corrective-type
          style="--record-badge-bg: {{ $colors['background'] }}; --record-badge-ink: {{ $colors['text'] }};">{{ $correctiveType->name }}</span>
@else
    —
@endif
