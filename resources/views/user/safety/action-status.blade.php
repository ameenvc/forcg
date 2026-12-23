@php
    $progressByStatus = [
        'Not Started-0%' => 0,
        'Progress-10%' => 10,
        'Progress-25%' => 25,
        'Partially Completed-50%' => 50,
        'Completed-100%' => 100,
    ];
    $progressByStage = [
        'Awaiting actions' => 0,
        'Action Reviewed, Not OK' => 10,
        'Action Reviewed, OK' => 25,
        'Actions Completed' => 100,
    ];
    $progress = $progressByStatus[$issue->impl_status] ?? (
        ($useStageFallback ?? false) ? ($progressByStage[$issue->processstage] ?? null) : 0
    );
@endphp
@include('shared.module-progress', ['percent' => $progress, 'label' => 'Action progress', 'empty' => 'Not recorded'])
