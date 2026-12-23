@php($colors = $typeOption->chipColors())
<option value="{{ $typeOption->order }}" data-type-text="{{ $colors['text'] }}" data-type-background="{{ $colors['background'] }}"
    {{ (string) $selectedType === (string) $typeOption->order ? 'selected' : '' }}>{{ $typeOption->name }}</option>
