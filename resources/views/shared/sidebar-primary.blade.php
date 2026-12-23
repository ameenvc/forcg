@if(app(\App\Services\HomeNavigation::class)->dashboardAllowed())
    <li class="nav-main-item">
        <a class="nav-main-link {{ request()->routeIs('user.successlogin') ? 'active' : '' }}" href="{{ route('user.successlogin') }}">
            <i class="nav-main-link-icon fa fa-home" aria-hidden="true"></i><span class="nav-main-link-name">Dashboard</span>
        </a>
    </li>
@endif
<li class="nav-main-item">
    <a class="nav-main-link {{ request()->routeIs('user.my-board') ? 'active' : '' }}" href="{{ route('user.my-board') }}">
        <i class="nav-main-link-icon fa fa-clipboard-list" aria-hidden="true"></i><span class="nav-main-link-name">My work</span>
    </a>
</li>
<li class="nav-main-item">
    <a class="nav-main-link {{ request()->routeIs('user.modules', 'adminuser') ? 'active' : '' }}" href="{{ route('user.modules') }}">
        <i class="nav-main-link-icon fa fa-th-large" aria-hidden="true"></i><span class="nav-main-link-name">All modules</span>
    </a>
</li>
<li class="nav-main-item">
    <a class="nav-main-link {{ request()->is('user/viewuserlist') ? 'active' : '' }}" href="{{ url('/user/viewuserlist') }}">
        <i class="nav-main-link-icon fa fa-users" aria-hidden="true"></i><span class="nav-main-link-name">People directory</span>
    </a>
</li>
@if(auth('admin')->check())
    <li class="nav-main-item {{ request()->routeIs('admin.successlogin', 'admin.viewUsers') ? 'open' : '' }}">
        <a class="nav-main-link nav-main-link-submenu" href="{{ route('admin.successlogin') }}" data-toggle="submenu">
            <i class="nav-main-link-icon fa fa-cog" aria-hidden="true"></i><span class="nav-main-link-name">Administration</span>
        </a>
        <ul class="nav-main-submenu">
            <li class="nav-main-item"><a class="nav-main-link {{ request()->routeIs('admin.successlogin') ? 'active' : '' }}" href="{{ route('admin.successlogin') }}"><span class="nav-main-link-name">Admin Dashboard</span></a></li>
            <li class="nav-main-item"><a class="nav-main-link {{ request()->routeIs('admin.viewUsers') ? 'active' : '' }}" href="{{ route('admin.viewUsers') }}"><span class="nav-main-link-name">Manage users</span></a></li>
        </ul>
    </li>
@endif
<li class="nav-main-heading" data-sidebar-modules-heading>Modules</li>
<li class="nav-main-item {{ request()->is('user/score', 'user/score/*') ? 'open' : '' }}" data-sidebar-module="esg_scoring">
    <a class="nav-main-link nav-main-link-submenu" href="{{ route('user.score') }}" data-toggle="submenu">
        <i class="nav-main-link-icon fa fa-star" aria-hidden="true"></i><span class="nav-main-link-name">ESG Management</span>
    </a>
    <ul class="nav-main-submenu">
        <li class="nav-main-item">
            <a class="nav-main-link {{ request()->routeIs('user.score') ? 'active' : '' }}" href="{{ route('user.score') }}"><span class="nav-main-link-name">ESG Scorecard</span></a>
        </li>
        @include('shared.sidebar-module-pages', ['sidebarModule' => 'esg_scoring'])
    </ul>
</li>
