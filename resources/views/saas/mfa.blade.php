@extends('saas.layout')
@section('title', 'Verify your identity · CGBOD')
@section('content')
<div class="saas-auth-page"><div class="saas-auth-wrap saas-security-shell"><a class="saas-auth-brand" href="{{ route('saas.login') }}"><img class="saas-cgbod-logo" src="{{ asset('media/photos/logo_cgbod.png') }}" alt="CGBOD" width="120" height="40"></a>
<div class="saas-auth-card">
<span class="saas-eyebrow">PLATFORM SECURITY</span><h1>{{ $secret ? 'Set up two-factor authentication' : 'Verify your identity' }}</h1>
<p class="text-muted">{{ $admin->email }}</p>@include('saas.partials.alerts')
@if($secret)
@if(!empty($qrSvg))
<p>Open your authenticator app, choose to add an account, and scan this QR code. It creates a time-based account with 6-digit codes.</p>
<div class="saas-mfa-qr">{!! $qrSvg !!}</div>
<details class="saas-mfa-manual"><summary>Can't scan? Enter the key manually</summary>
<dl class="mt-3"><dt>Account</dt><dd>{{ $admin->email }}</dd><dt>Issuer</dt><dd>{{ \App\Tenancy\PlatformMfa::ISSUER }}</dd><dt>Setup key</dt><dd class="saas-url-preview text-break user-select-all">{{ $secret }}</dd></dl>
</details>
@else
<p>Add a new account in your authenticator app using manual entry. Choose a time-based account with 6-digit codes.</p>
<dl><dt>Account</dt><dd>{{ $admin->email }}</dd><dt>Issuer</dt><dd>{{ \App\Tenancy\PlatformMfa::ISSUER }}</dd><dt>Setup key</dt><dd class="saas-url-preview text-break user-select-all">{{ $secret }}</dd></dl>
@endif
<p class="text-muted">Keep this key private. Enter the current code below to finish setup. This setup expires after 10 minutes.</p>
@else<p>Enter a code from your authenticator app, or one of your unused recovery codes.</p>@endif
<form method="post" action="{{ route('saas.mfa.verify') }}">@csrf<div class="mb-3"><label class="form-label" for="mfa-code">{{ $secret ? 'Authenticator code' : 'Authenticator or recovery code' }}</label><input class="form-control" id="mfa-code" name="code" required maxlength="32" autocomplete="one-time-code" autofocus></div><button class="btn btn-primary w-100" type="submit">Verify</button></form>
<form method="post" action="{{ route('saas.logout') }}" class="mt-2">@csrf<button class="btn btn-sm btn-link w-100 saas-auth-link" type="submit">Sign out</button></form>
</div></div></div>
@endsection
