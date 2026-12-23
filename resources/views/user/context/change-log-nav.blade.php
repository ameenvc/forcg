@if(($model->change_log ?? 0) == 1 && app(\App\Services\ContextAccess::class)->viewChanges())
    <li data-sidebar-module="change_log" class="nav-main-item">
        <a class="nav-main-link {{ $onChangeLog ? 'active' : '' }}" href="{{ route('change-log.index') }}">
            <i class="nav-main-link-icon fa fa-clipboard-list" aria-hidden="true"></i>
            <span class="nav-main-link-name">{{ \App\Services\ContextRegister::CHANGE_LOG_NAME }}</span>
        </a>
    </li>
@endif
