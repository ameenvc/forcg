@if($recordType)
    @php($typeColors = $recordType->observationColors())
    <span class="{{ $typeBadgeClass ?? 'badge-class' }} {{ $recordType->observationChipClass() }}" style="background-color: {{ $typeColors['background'] }}; color: {{ $typeColors['text'] }}; {{ $typeBadgeStyle ?? '' }}">{{ $recordType->name }}</span>
@else
    <span>—</span>
@endif
