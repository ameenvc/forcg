@php
    $rawDate = trim((string) $value);
    $date = null;
    foreach (['Y-m-d H:i:s', 'Y-m-d', 'd/m/Y', 'd-m-Y', 'd-m-Y h:i:s A', 'd/m/Y h:i:s A'] as $format) {
        $parsed = \DateTimeImmutable::createFromFormat('!' . $format, $rawDate);
        if ($parsed && $parsed->format($format) === $rawDate) {
            $date = $parsed;
            break;
        }
    }
@endphp
@if($asCell ?? false)<td data-order="{{ $date ? $date->getTimestamp() : '' }}">@endif
@if($date)
    <time datetime="{{ $date->format('c') }}" title="{{ $rawDate }}">{{ $date->format('d M Y') }}</time>
@elseif($rawDate !== '' && $rawDate !== '-')
    {{ $rawDate }}
@else
    <span class="incident-action-empty">—</span>
@endif
@if($asCell ?? false)</td>@endif
