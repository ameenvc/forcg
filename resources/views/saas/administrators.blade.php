@extends('saas.layout')
@section('title', 'Administrators · CGBOD')
@section('content')
<div class="saas-administrators-page">
<section class="block block-rounded">
    <div class="saas-block-head"><h2 class="block-title">Team access <span class="saas-count">{{ $admins->total() }}</span></h2><span class="saas-muted-note">Role and status changes require a new sign-in.</span></div>
    <div class="table-responsive"><table class="saas-responsive-table saas-admin-table table mb-0"><thead><tr><th scope="col">Administrator</th><th scope="col">MFA</th><th scope="col">Access</th>@if($canDeleteAdmins)<th scope="col" class="saas-admin-delete-col"><span class="visually-hidden">Delete</span></th>@endif</tr></thead><tbody>
    @foreach($admins as $admin)
        <tr class="{{ $admin->platform_enabled ? '' : 'saas-row-off' }}"><td data-label="Administrator"><strong>{{ $admin->name }}</strong>@if($admin->id === auth('superadmin')->id())<span class="saas-you">You</span>@endif<small class="d-block">{{ $admin->email }}</small></td>
            <td data-label="MFA" class="saas-nowrap"><span class="saas-dot saas-dot-{{ $admin->mfa_confirmed_at ? 'green' : 'amber' }}" aria-hidden="true"></span>{{ $admin->mfa_confirmed_at ? 'Enrolled' : 'Enrollment required' }}</td>
            <td data-label="Access"><form method="post" action="{{ route('saas.admins.update', $admin->id) }}" class="saas-admin-access">@csrf @method('PATCH')
                <div class="saas-admin-field"><label class="visually-hidden" for="admin-role-{{ $admin->id }}">Role for {{ $admin->email }}</label><select id="admin-role-{{ $admin->id }}" class="form-select form-select-sm" name="role" aria-label="Role for {{ $admin->email }}">@foreach($roles as $role)<option value="{{ $role }}" {{ $admin->platform_role === $role ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $role)) }}</option>@endforeach</select></div>
                <fieldset class="saas-admin-status"><legend class="visually-hidden">Account status for {{ $admin->email }}</legend><div class="saas-admin-radios"><div class="form-check form-check-inline"><input class="form-check-input" type="radio" id="admin-enabled-{{ $admin->id }}" name="enabled" value="1" {{ $admin->platform_enabled ? 'checked' : '' }}><label class="form-check-label" for="admin-enabled-{{ $admin->id }}">Enabled</label></div><div class="form-check form-check-inline"><input class="form-check-input" type="radio" id="admin-disabled-{{ $admin->id }}" name="enabled" value="0" {{ !$admin->platform_enabled ? 'checked' : '' }}><label class="form-check-label" for="admin-disabled-{{ $admin->id }}">Disabled</label></div></div></fieldset>
                <button class="btn btn-sm btn-alt-primary saas-admin-save" type="submit" aria-label="Save access for {{ $admin->email }}">Save access</button>
            </form></td>
            @if($canDeleteAdmins)<td data-label="Delete" class="saas-admin-delete-col">@if($admin->id !== auth('superadmin')->id())<button class="btn btn-sm saas-btn-quiet-danger" type="button" data-bs-toggle="modal" data-bs-target="#deleteAdmin{{ $admin->id }}" aria-label="Delete {{ $admin->email }}">Delete</button>@endif</td>@endif
        </tr>
    @endforeach
    </tbody></table></div>
    @if($admins->hasPages())<div class="saas-table-footer">{{ $admins->links() }}</div>@endif
</section>
<section class="block block-rounded saas-admin-add">
    <div class="saas-block-head"><h2 class="block-title">Add administrator</h2><span class="saas-muted-note">Share the initial password securely. MFA enrollment is required at first sign-in.</span></div>
    <form class="saas-block-body" method="post" action="{{ route('saas.admins.store') }}">@csrf
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="admin-name">Name</label><input class="form-control" id="admin-name" name="name" required maxlength="150" value="{{ old('name') }}"></div>
            <div class="col-md-5"><label class="form-label" for="admin-email">Email</label><input class="form-control" id="admin-email" name="email" type="email" required value="{{ old('email') }}"></div>
            <div class="col-md-3"><label class="form-label" for="admin-role">Role</label><select class="form-select" id="admin-role" name="role">@foreach($roles as $role)<option value="{{ $role }}" {{ old('role', 'read_only') === $role ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $role)) }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="admin-password">Initial password <span class="saas-label-hint">12+ characters</span></label><input class="form-control" id="admin-password" type="password" name="password" required minlength="12" maxlength="128" autocomplete="new-password"></div>
            <div class="col-md-5"><label class="form-label" for="admin-confirm">Confirm initial password</label><input class="form-control" id="admin-confirm" type="password" name="password_confirmation" required minlength="12" maxlength="128" autocomplete="new-password"></div>
            <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit">Create administrator</button></div>
        </div>
    </form>
</section>
@if($canDeleteAdmins)@foreach($admins as $admin)@if($admin->id !== auth('superadmin')->id())@include('saas.partials.delete-administrator')@endif @endforeach @endif
</div>
@endsection
@section('hero')
<div class="saas-page-heading"><h1>Administrators</h1></div>
@endsection
