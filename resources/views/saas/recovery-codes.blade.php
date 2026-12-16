@extends('saas.layout')
@section('title', 'Save your recovery codes · CGBOD')
@section('content')
<div class="saas-auth-page"><div class="saas-auth-wrap saas-security-shell"><span class="saas-auth-brand"><img class="saas-cgbod-logo" src="{{ asset('media/photos/logo_cgbod.png') }}" alt="CGBOD" width="120" height="40"></span><div class="saas-auth-card"><span class="saas-eyebrow">PLATFORM SECURITY</span><h1>Save your recovery codes</h1><p>Store these codes in your password manager or another secure location. Each code works once if you lose access to your authenticator.</p><div class="saas-url-preview">@foreach($codes as $code)<code class="d-block mb-2">{{ $code }}</code>@endforeach</div><p class="text-muted mt-3">These codes are shown once. Do not share them with support or store them in a tenant workspace.</p><a class="btn btn-primary" href="{{ route('saas.tenants.index') }}">I have saved my codes</a></div></div></div>
@endsection
