@extends($layout)
@section('content')
<div class="content profile-settings-page" data-profile-settings data-mfa-url="{{ route('2fa.userEnableDisable2FA.post') }}" data-mfa-enforced="{{ $account['mfa_enforced']?'true':'false' }}" data-authenticator-ready="{{ $account['authenticator_configured']?'true':'false' }}">
@include('profile.shared.header',['profileSection'=>'security'])
<div class="profile-layout">
@include('profile.shared.account-card',['profileSection'=>'security'])
<div class="profile-main">
<section class="profile-card"><div class="profile-section-heading">@include('user.audit.shared.icon',['auditIcon'=>'lock'])<div><h2>Change password</h2><p>Use your current password to choose a new one.</p></div></div>
<form action="{{ route('profile.changePassword') }}" method="post" data-profile-password-form>@csrf
@foreach(['current-password'=>['Current password','current-password'],'new-password'=>['New password','new-password'],'new-password_confirmation'=>['Confirm new password','new-password']] as $name=>$field)
<div class="profile-form-field"><label for="{{ $name }}">{{ $field[0] }} <span aria-hidden="true">*</span></label><div class="profile-password-input"><input type="password" id="{{ $name }}" name="{{ $name }}" autocomplete="{{ $field[1] }}" class="form-control" required @if($name!=='current-password')minlength="6"@endif @if($name==='new-password')aria-describedby="profile-password-help"@endif><button type="button" class="profile-password-toggle" data-password-toggle="{{ $name }}" aria-controls="{{ $name }}" aria-label="Show {{ strtolower($field[0]) }}" aria-pressed="false">Show</button></div></div>
@endforeach
<p id="profile-password-help" class="profile-field-help">At least 6 characters. Choose a unique password that you do not use elsewhere.</p>
<div class="profile-actions"><button type="submit" class="btn profile-primary">Change password</button></div></form>
</section>
<section class="profile-card"><div class="profile-section-heading">@include('user.audit.shared.icon',['auditIcon'=>'clipboard'])<div><h2>Two-factor authentication</h2><p>Add a one-time verification code when signing in.</p></div></div>
@if($account['mfa_available'])
<div class="profile-security-row"><div><h3>Multi-factor authentication</h3><p id="profile-mfa-help">{{ $account['mfa_enforced']?'Required by your administrator. Complete authenticator setup to use it.':'Manage one-time code verification for your account.' }}</p></div><div class="profile-security-controls"><span class="profile-status" data-mfa-state data-state="{{ $account['mfa_enabled']&&$account['authenticator_configured']?'enabled':'pending' }}">{{ $account['mfa_enabled']?($account['authenticator_configured']?'Enabled':'Setup required'):'Disabled' }}</span><div class="custom-control custom-switch"><input id="enable_2fa" type="checkbox" class="custom-control-input" data-profile-mfa @if($account['mfa_enabled'])checked @endif @if($account['mfa_enforced'])disabled @endif aria-describedby="profile-mfa-help"><label class="custom-control-label" for="enable_2fa"><span class="sr-only">Enable multi-factor authentication</span></label></div></div></div>
<div class="profile-security-row"><div><h3>Authenticator app</h3><p>{{ $account['authenticator_configured']?'An authenticator is configured for this account.':'Set up Google Authenticator, Microsoft Authenticator or another TOTP app.' }}</p></div><button type="button" class="btn profile-secondary btn-setup" data-toggle="modal" data-target="#modal-google-auth">{{ $account['authenticator_configured']?'Reconfigure':'Set up' }}</button></div>
@else<p class="profile-note">MFA settings are not configured for this application. Contact your administrator.</p>@endif
<p class="profile-feedback" data-profile-security-status role="status" aria-live="polite"></p>
</section>
<section class="profile-card"><div class="profile-section-heading">@include('user.audit.shared.icon',['auditIcon'=>'file'])<div><h2>Sign-in information</h2><p>Your recorded account details.</p></div></div><dl class="profile-detail-grid"><div><dt>Sign-in email</dt><dd>{{ $account['email'] }}</dd></div><div><dt>Email verification</dt><dd>{{ $account['email_verified']?'Verified':'Not recorded as verified' }}</dd></div><div><dt>Authenticator</dt><dd>{{ $account['authenticator_configured']?'Configured':'Not configured' }}</dd></div><div><dt>MFA policy</dt><dd>{{ $account['mfa_enforced']?'Required by administrator':($account['mfa_available']?'Managed by you':'Not configured') }}</dd></div></dl></section>
</div></div></div>
@if($account['mfa_available'])
<script src="{{ asset('js/jquery.min.js') }}"></script>
@include('auth.google2FA.authenticator_app_modal')
@endif
@endsection
