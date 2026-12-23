@if($permissionSection === 'workflow')
    <a class="btn btn-outline-primary" href="{{ route('admin.enable_disable_module', ['ids' => $permissionUser->id]) }}" data-permission-workspace-link>
        <i class="fa fa-th-large" aria-hidden="true"></i> Manage module access
    </a>
@else
    <a class="btn btn-outline-primary" href="{{ url('/admin/manageRoles').'?'.http_build_query(['val' => $permissionUser->id]) }}">
        <i class="fa fa-key" aria-hidden="true"></i> Manage user permissions
    </a>
@endif
