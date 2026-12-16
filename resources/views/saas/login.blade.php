@extends('saas.layout')
@section('title', 'Sign in · CGBOD platform')
@section('content')
<div class="saas-auth-page">
    <div class="saas-auth-wrap">
        <a class="saas-auth-brand" href="{{ route('saas.login') }}"><img class="saas-cgbod-logo" src="{{ asset('media/photos/logo_cgbod.png') }}" alt="CGBOD" width="120" height="40"></a>
        <div class="saas-auth-card">
            <h1>Sign in</h1><p class="saas-auth-sub">Sign in to manage your CGBOD tenants.</p>
            @include('saas.partials.alerts')
            <form method="post" action="{{ route('saas.login') }}">
                @csrf
                <div class="mb-3"><label class="form-label" for="login-email">Email address</label><input class="form-control @error('email') is-invalid @enderror" id="login-email" name="email" type="email" required autocomplete="username" value="{{ old('email') }}" autofocus></div>
                <div class="mb-3"><label class="form-label" for="login-password">Password</label><div class="input-group saas-password-group"><input class="form-control" id="login-password" name="password" type="password" required autocomplete="current-password"><button type="button" class="btn saas-password-toggle" data-password-toggle="login-password" aria-label="Show password" aria-controls="login-password" aria-pressed="false"><i class="fa fa-eye" aria-hidden="true"></i></button></div></div>
                <button type="submit" class="btn btn-primary w-100 saas-signin">Sign in</button>
            </form>
        </div>
        <p class="saas-auth-note">Looking for your company workspace? Sign in at your organization's tenant address.</p>
        <footer class="saas-auth-footer">© {{ date('Y') }} CGBOD · Platform administrator access</footer>
    </div>
</div>
@endsection
