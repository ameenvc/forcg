<li class="nav-main-item" data-sidebar-fixed-last>
    <a class="nav-main-link {{ request()->routeIs('audit.readiness.*') ? 'active' : '' }}" href="{{ route('audit.readiness.index') }}">
        <i class="nav-main-link-icon fa fa-clipboard-check" aria-hidden="true"></i>
        <span class="nav-main-link-name">Audit Readiness</span>
    </a>
</li>
