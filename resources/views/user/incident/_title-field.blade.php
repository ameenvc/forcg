@php
    $incidentTitleValue = isset($incident) ? ($incident->title ?? \App\Services\IncidentTitles::fromReport($incident)) : '';
@endphp
<label class="col-sm-12 col-form-label" for="incident-title">
    Incident title @unless($readOnly ?? false)<span class="text-danger">*</span>@endunless
</label>
<div class="col-sm-12 mb-3">
    <input type="text" id="incident-title" class="form-control" maxlength="120"
           value="{{ ($readOnly ?? false) ? $incidentTitleValue : old('title', $incidentTitleValue) }}"
           @if($readOnly ?? false) readonly @else name="title" required placeholder="Enter a brief title for the incident" @endif>
    @unless($readOnly ?? false)
        @error('title')<div class="text-danger mt-1">{{ $message }}</div>@enderror
    @endunless
</div>
