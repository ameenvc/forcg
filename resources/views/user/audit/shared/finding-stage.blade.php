@php
    [$stageLabel, $stageTone] = \App\Helpers\CorrectiveStageLabel::badge(
        $finding->processstage, $finding->status, null, null
    );
@endphp
@include('shared.tables.stage-badge')
