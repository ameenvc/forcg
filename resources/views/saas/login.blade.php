@extends('saas.layout')
@section('title', 'Sign in · CGBOD platform')
@section('content')
<div class="saas-auth-page saas-login-layout">
    <div class="saas-auth-bg" aria-hidden="true"><div class="saas-orbit saas-orbit-one"></div><div class="saas-orbit saas-orbit-two"></div></div>
    <div class="saas-auth-wrap">
        <a class="saas-auth-brand" href="{{ route('saas.login') }}"><img class="saas-cgbod-logo" src="{{ asset('media/photos/logo_cgbod.png') }}" alt="CGBOD" width="120" height="40"></a>
        <div class="block block-rounded saas-auth-card">
            <div class="block-header saas-auth-card-head"><span><i class="si si-shield me-2" aria-hidden="true"></i>Platform administrator access</span><span class="saas-online-dot" aria-hidden="true"></span></div>
            <div class="block-content block-content-full saas-login-form">
            <div class="saas-login-symbol"><i class="si si-login" aria-hidden="true"></i></div>
            <span class="saas-eyebrow text-primary">WELCOME TO CGBOD</span>
            <h1>Welcome back.</h1><p class="text-muted mb-4">Sign in to manage your CGBOD tenants.</p>
            @include('saas.partials.alerts')
            <form method="post" action="{{ route('saas.login') }}">
                @csrf
                <div class="mb-3"><label class="form-label" for="login-email">Email address</label><div class="input-group"><span class="input-group-text"><i class="si si-envelope" aria-hidden="true"></i></span><input class="form-control form-control-lg @error('email') is-invalid @enderror" id="login-email" name="email" type="email" required autocomplete="username" value="{{ old('email') }}" placeholder="you@company.com" autofocus></div></div>
                <div class="mb-4"><label class="form-label" for="login-password">Password</label><div class="input-group"><span class="input-group-text"><i class="si si-lock" aria-hidden="true"></i></span><input class="form-control form-control-lg" id="login-password" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password"><button type="button" class="btn btn-light saas-password-toggle" data-password-toggle="login-password" aria-label="Show password" aria-controls="login-password" aria-pressed="false"><i class="fa fa-eye" aria-hidden="true"></i></button></div></div>
                <button type="submit" class="btn btn-primary btn-lg w-100 saas-signin">Sign in <i class="fa fa-arrow-right ms-2" aria-hidden="true"></i></button>
            </form>
            <div class="saas-login-note"><i class="si si-info" aria-hidden="true"></i><p>Looking for your company workspace?<br>Sign in using your organization's tenant address.</p></div>
            </div>
        </div>
        <div class="saas-login-chips" aria-label="CGBOD platform">
            <div class="saas-login-feature"><span><i class="si si-organization" aria-hidden="true"></i></span><div><strong>A workspace for every team</strong><small>Bring organizations together under one platform.</small></div></div>
            <div class="saas-login-feature"><span><i class="si si-lock" aria-hidden="true"></i></span><div><strong>Separate by design</strong><small>Dedicated company databases and workspace access.</small></div></div>
            <div class="saas-login-feature"><span><i class="si si-control-play" aria-hidden="true"></i></span><div><strong>Stay in control</strong><small>Manage each tenant through its entire lifecycle.</small></div></div>
        </div>
        <footer class="saas-login-footer"><span>© {{ date('Y') }} CGBOD · One platform. Every organization.</span><span class="saas-powered-by"><span>Powered by</span><img src="{{ asset('images/setilas.png') }}" alt="Setilas" width="110" height="33"></span></footer>
    </div>
</div>
@endsection
