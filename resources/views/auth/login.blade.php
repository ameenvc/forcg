@extends('layouts.simple')
@section('css_after')
<link rel="stylesheet" href="{{ asset('css/auth-modern.css') }}?v={{ filemtime(public_path('css/auth-modern.css')) }}">
<link rel="stylesheet" href="{{ asset('css/auth-login.css') }}?v={{ filemtime(public_path('css/auth-login.css')) }}">
@endsection
@section('content')
<main class="auth-shell auth-login" id="main-container">
@include('auth.shared.intro')
<section class="auth-main" aria-labelledby="auth-title"><div class="auth-card">
@include('auth.shared.brand')
<p class="auth-eyebrow">YOUR CONNECTED WORKSPACE</p><h1 id="auth-title">Make your next move.</h1><p class="auth-subtitle">Sign in to turn today’s priorities into measurable progress.</p>
@include('auth.shared.messages')
<form action="{{ route('auth.login') }}" method="post" class="auth-form">
@csrf
<div class="auth-field"><label for="login-username">Email address</label><input id="login-username" type="email" name="email" value="{{ old('email') }}" autocomplete="username" placeholder="you@company.com" required maxlength="255" @error('email')aria-invalid="true"@enderror></div>
<div class="auth-field"><div class="auth-label-row"><label for="login-password">Password</label>@if(Route::has('password.request'))<a href="{{ route('password.request') }}">Forgot password?</a>@endif</div><div class="auth-password"><input id="login-password" type="password" name="password" autocomplete="current-password" required placeholder="Enter your password"><button type="button" data-auth-password="login-password" aria-label="Show password" aria-pressed="false">Show</button></div></div>
<button class="auth-submit" type="submit">Sign in <span aria-hidden="true">↗</span></button>
</form>
<p class="auth-switch">New to the workspace? <a href="{{ url('/user/register') }}">Create an account <span aria-hidden="true">↗</span></a></p>
<p class="auth-fineprint">A clearer view. A smarter next move.</p>
</div><footer class="auth-footer"><span class="auth-footer-brand"><span>© {{ now()->year }} {{ config('app.name') }}</span><span class="auth-credit">by <img class="auth-setilas-light" src="{{ asset('media/photos/setilas_logo_2.png') }}" width="502" height="150" alt="Setilas · make things perfect"><img class="auth-setilas-dark" src="{{ asset('media/photos/setilas_log.png') }}" width="134" height="40" alt="Setilas · make things perfect"></span></span><a href="https://cgbod.com/">Contact support <span aria-hidden="true">↗</span></a></footer></section>
</main>
@endsection
@section('js_after')
<script src="{{ asset('js/auth-modern.js') }}?v={{ filemtime(public_path('js/auth-modern.js')) }}" defer></script>
@if(session('resetsuccess')&&session('user_id'))<script>fetch({!! json_encode(route('send.registration.email',['id'=>session('user_id')]),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}).catch(function(){});</script>@endif
@endsection
