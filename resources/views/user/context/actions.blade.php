@php
    $actions = $access->actions($kind, $record);
    $actionClass = ($actionLayout ?? '') === 'menu' ? 'dropdown-item' : 'btn btn-outline-primary';
@endphp
@forelse($actions as $action)
    @if($action['post'])
        <form method="POST" action="{{ $action['url'] }}" @if($action['confirm']) data-context-confirm="{{ $action['confirm'] }}" @endif>
            @csrf
            <button type="submit" class="{{ $actionClass }}">{{ $action['label'] }}</button>
        </form>
    @else
        <a class="{{ $actionClass }}" href="{{ $action['url'] }}">{{ $action['label'] }}</a>
    @endif
@empty
    <span class="context-action-hint">{{ $kind === 'changes' ? 'Workflow actions are available to assigned users at the relevant stage.' : 'No editing actions are available for this record.' }}</span>
@endforelse
