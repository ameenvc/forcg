@php
    $assessmentCode = ($environmentalReference ? 'ENV' : 'OHS')
        .($itemReference ? ($environmentalReference ? '-I-' : '-R-') : '-')
        .str_pad((string) $referenceId, 6, '0', STR_PAD_LEFT);
@endphp
@if(isset($referenceUrl))
    <a class="assessment-reference" href="{{ $referenceUrl }}">{{ $assessmentCode }}</a>
@else
    <span class="assessment-reference">{{ $assessmentCode }}</span>
@endif
@if($itemReference && isset($parentReferenceId, $parentReferenceUrl))
    <small class="assessment-parent-reference">
        Assessment <a href="{{ $parentReferenceUrl }}">{{ ($environmentalReference ? 'ENV-' : 'OHS-').str_pad((string) $parentReferenceId, 6, '0', STR_PAD_LEFT) }}</a>
    </small>
@endif
