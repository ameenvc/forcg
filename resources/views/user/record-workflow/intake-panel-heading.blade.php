@include('shared.forms.section-heading', [
    'number' => $stageNumber,
    'headingId' => 'record-intake-stage-'.$stageNumber,
    'title' => $stageTitle,
    'description' => $stageDescription,
])
