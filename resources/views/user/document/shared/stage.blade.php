@php
    $stageText = trim((string) $stage);
    $stageLabel = $stageText ?: '—';
    $stageTone = 'neutral';
    if (!$stageText || $stageText === '-') { $stageLabel = '—'; $stageTone = 'empty'; }
    elseif (in_array($stageText, ['Change Request Raised', 'Removal Request Raised', 'Pending'])) { $stageLabel = 'Pending'; $stageTone = 'warning'; }
    elseif (in_array($stageText, ['Change Request Reviewed OK', 'Removal Request Reviewed OK', 'Reviewed OK'])) { $stageLabel = 'Reviewed OK'; $stageTone = 'active'; }
    elseif (in_array($stageText, ['Change Request Approved', 'Removal Request Approved', 'Approved'])) { $stageLabel = 'Approved'; $stageTone = 'success'; }
    elseif (strpos($stageText, 'Disapproved') !== false) { $stageLabel = 'Disapproved'; $stageTone = 'danger'; }
    elseif (strpos($stageText, 'Reviewed Not OK') !== false) { $stageLabel = 'Reviewed Not OK'; $stageTone = 'danger'; }
@endphp
@if($stageTone === 'empty')
    <span aria-label="No process stage">—</span>
@else
    @include('shared.tables.stage-badge', ['stageTitle' => $stageText, 'stageMayWrap' => true])
@endif
