@extends('saas.layout')
@section('title', 'Administrators · CGBOD')
@section('content')
<div class="saas-administrators-page">
<div class="row">
<div class="col-xl-8">
    <div class="saas-section-title"><h2>Team access <span class="saas-count">{{ $admins->total() }}</span></h2><p>Each card controls one administrator's role and account status.</p></div>
    <div class="row saas-admin-grid">
    @foreach($admins as $admin)
        <div class="col-md-6">
            <div class="block block-rounded saas-admin-card {{ $admin->platform_enabled ? '' : 'saas-admin-card-off' }}">
                <div class="block-content block-content-full saas-admin-card-head">
                    <span class="saas-avatar saas-avatar-lg">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
                    <div class="saas-admin-card-id"><strong>{{ $admin->name }}</strong><small>{{ $admin->email }}</small></div>
                    <span class="saas-mfa-badge {{ $admin->mfa_confirmed_at ? 'saas-mfa-on' : 'saas-mfa-off' }}"><i class="{{ $admin->mfa_confirmed_at ? 'si si-check' : 'si si-exclamation' }}" aria-hidden="true"></i><span class="visually-hidden">MFA: </span>{{ $admin->mfa_confirmed_at ? 'Enrolled' : 'Enrollment required' }}</span>
                </div>
                <form method="post" action="{{ route('saas.admins.update', $admin->id) }}" class="saas-admin-access block-content block-content-full">@csrf @method('PATCH')
                    <div class="saas-admin-field"><label class="form-label" for="admin-role-{{ $admin->id }}">Role</label><select id="admin-role-{{ $admin->id }}" class="form-select" name="role" aria-label="Role for {{ $admin->email }}">@foreach($roles as $role)<option value="{{ $role }}" {{ $admin->platform_role === $role ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $role)) }}</option>@endforeach</select></div>
                    <fieldset class="saas-admin-status"><legend class="form-label">Account status<span class="visually-hidden"> for {{ $admin->email }}</span></legend><div class="saas-admin-radios"><div class="form-check"><input class="form-check-input" type="radio" id="admin-enabled-{{ $admin->id }}" name="enabled" value="1" {{ $admin->platform_enabled ? 'checked' : '' }}><label class="form-check-label" for="admin-enabled-{{ $admin->id }}">Enabled</label></div><div class="form-check"><input class="form-check-input" type="radio" id="admin-disabled-{{ $admin->id }}" name="enabled" value="0" {{ !$admin->platform_enabled ? 'checked' : '' }}><label class="form-check-label" for="admin-disabled-{{ $admin->id }}">Disabled</label></div></div></fieldset>
                    <div class="saas-admin-card-actions"><button class="btn btn-primary saas-admin-save" type="submit" aria-label="Save access for {{ $admin->email }}">Save access</button>@if($canDeleteAdmins)@if($admin->id !== auth('superadmin')->id())<button class="btn btn-alt-danger" type="button" data-bs-toggle="modal" data-bs-target="#deleteAdmin{{ $admin->id }}" aria-label="Delete {{ $admin->email }}"><i class="si si-trash me-1" aria-hidden="true"></i>Delete</button>@else<span class="saas-you">Your account</span>@endif @endif</div>
                </form>
            </div>
        </div>
    @endforeach
    </div>
    <div class="saas-admin-pages">{{ $admins->links() }}</div>
</div>
<div class="col-xl-4">
    <div class="block block-rounded saas-admin-add"><div class="block-header block-header-default"><h2 class="block-title"><i class="si si-user-follow me-2" aria-hidden="true"></i>Add administrator</h2></div><div class="block-content block-content-full"><form method="post" action="{{ route('saas.admins.store') }}">@csrf
        <div class="mb-3"><label class="form-label" for="admin-name">Name</label><input class="form-control" id="admin-name" name="name" required maxlength="150" value="{{ old('name') }}"></div>
        <div class="mb-3"><label class="form-label" for="admin-email">Email</label><input class="form-control" id="admin-email" name="email" type="email" required value="{{ old('email') }}"></div>
        <div class="mb-3"><label class="form-label" for="admin-role">Role</label><select class="form-select" id="admin-role" name="role">@foreach($roles as $role)<option value="{{ $role }}" {{ old('role', 'read_only') === $role ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $role)) }}</option>@endforeach</select></div>
        <div class="mb-3"><label class="form-label" for="admin-password">Initial password</label><input class="form-control" id="admin-password" type="password" name="password" required minlength="12" maxlength="128" autocomplete="new-password"></div>
        <div class="mb-3"><label class="form-label" for="admin-confirm">Confirm initial password</label><input class="form-control" id="admin-confirm" type="password" name="password_confirmation" required minlength="12" maxlength="128" autocomplete="new-password"></div>
        <p class="saas-admin-add-note"><i class="si si-lock me-1" aria-hidden="true"></i>Share the initial password securely. The administrator must enroll in MFA when signing in.</p>
        <button class="btn btn-primary w-100" type="submit">Create administrator</button>
    </form></div></div>
</div>
</div>
@if($canDeleteAdmins)@foreach($admins as $admin)@if($admin->id !== auth('superadmin')->id())@include('saas.partials.delete-administrator')@endif @endforeach @endif
</div>
@endsection
@section('hero')
<div class="saas-page-heading"><div><span class="saas-eyebrow">PLATFORM SECURITY</span><h1>Administrators</h1><p>Assign only the access each team member needs. Role changes and disabling accounts require a new sign-in.</p></div></div>
@endsection
