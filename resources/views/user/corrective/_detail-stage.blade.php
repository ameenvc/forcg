@php
    [$stageLabel, $stageTone] = \App\Helpers\CorrectiveStageLabel::badge(
        $corrective->processstage, $corrective->status, $corrective->closed, $corrective->correction_target_date
    );
@endphp
@include('shared.tables.stage-badge')
