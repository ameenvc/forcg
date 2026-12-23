@php
    [$statusLabel, $statusTone] = ($investigationOnly ?? false)
        ? \App\Helpers\IncidentStageLabel::investigation($incident->investigation_status)
        : \App\Helpers\IncidentStageLabel::forRecord($incident);
@endphp
<span class="status status-{{ $statusTone }}">{{ $statusLabel }}</span>
