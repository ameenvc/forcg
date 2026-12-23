@php
    $actions = $incident->correctives;
    $closedCount = $actions->filter(function ($action) {
        return strcasecmp(trim((string) $action->status), 'closed') === 0;
    })->count();
    $openCount = $actions->count() - $closedCount;
@endphp
@if($actions->isNotEmpty())
    <a class="incident-register-action-counts" href="{{ route('operational.detail', ['module' => 'incident', 'id' => $incident->id]) }}#corrective-actions">
        <span class="{{ $openCount ? 'incident-register-count-open' : '' }}">{{ $openCount }} open</span>
        <span class="{{ $closedCount ? 'incident-register-count-closed' : '' }}">{{ $closedCount }} closed</span>
    </a>
@else
    <span class="text-muted">No actions</span>
@endif
