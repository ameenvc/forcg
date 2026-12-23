@if(Auth::guard('admin')->check())<li class="nav-main-item" data-sidebar-fixed-last><a class="nav-main-link {{ request()->routeIs('energy.admin*') ? 'active' : '' }}" title="Energy Management access controls" aria-label="Energy Management access controls" href="{{ route('energy.admin') }}"><i class="nav-main-link-icon fa fa-user-shield" aria-hidden="true"></i><span class="nav-main-link-name">Energy access controls</span></a></li>@endif

@if(Auth::guard('admin')->check())
@once
<style>#sidebar [data-sidebar-fixed-last] .nav-main-link-name{min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}#sidebar [data-sidebar-fixed-last] .nav-main-link-icon{flex-shrink:0}</style>
<script defer src="{{ asset('js/sidebar-fixed-links.js') }}?v={{ sha1_file(public_path('js/sidebar-fixed-links.js')) }}"></script>
@endonce
@endif
