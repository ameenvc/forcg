@php
    $progress = max(0, min(100, (int) $mitigation->progress));
    $isClosed = $mitigation->status === config('constants.risk_management.mitigation.closed');
    $progressLabel = $isClosed ? 'Closed' : ($progress === 100 ? 'Completed' : ($progress === 0 ? 'Not started' : 'In progress'));
    $progressFilter = $isClosed ? 'Closed' : ($progress === 100 ? 'Completed - 100%' : ($progress === 0 ? 'Not started - 0%' : 'In progress - 25%|50%|75%'));
@endphp
@include('shared.module-progress', [
    'percent' => $progress,
    'caption' => $progressLabel,
    'completed' => $isClosed,
    'label' => 'Mitigation progress',
    'filterText' => $progressFilter,
])
