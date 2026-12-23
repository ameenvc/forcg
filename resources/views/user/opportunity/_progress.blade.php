@php($percent = ['Not Started-0%' => 0, 'Progress-25%' => 25, 'Partially Completed-50%' => 50, 'Completed-100%' => 100][$actionStatus ?? ''] ?? null)
@if ($percent !== null)
    @include('shared.module-progress', ['percent' => $percent, 'label' => 'Action progress'])
@else
    {{ $actionStatus ?: '—' }}
@endif
