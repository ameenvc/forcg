@php($illustration = config('assessment_illustrations.'.($environmental ? 'aspect' : 'risk').'.'.($record->standard_visual ?? '')))
@if($illustration)
    <figure class="assessment-hazard-image">
        <span class="assessment-hazard-art assessment-hazard-art-{{ $illustration['image'] }}" role="img" aria-label="{{ $illustration['alt'] }}"></span>
        <figcaption>Illustrative example · {{ $illustration['name'] }}</figcaption>
    </figure>
@else
    <p class="text-muted">No illustration selected.</p>
@endif
