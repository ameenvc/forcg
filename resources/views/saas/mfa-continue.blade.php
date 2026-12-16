@extends('saas.layout')
@section('title', 'Continuing · CGBOD')
@section('content')
<div class="saas-auth-page"><div class="saas-auth-wrap saas-security-shell"><a class="saas-auth-brand" href="{{ route('saas.login') }}"><img class="saas-cgbod-logo" src="{{ asset('media/photos/logo_cgbod.png') }}" alt="CGBOD" width="120" height="40"></a>
<div class="saas-auth-card">
<span class="saas-eyebrow">PLATFORM SECURITY</span><h1>Identity verified</h1>
<p class="text-muted">Completing your action now. If nothing happens in a moment, press Continue. Press it only once.</p>
<form id="saas-resume" method="post" action="{{ $pending['action'] }}">@csrf
@if($pending['method'] !== 'POST')<input type="hidden" name="_method" value="{{ $pending['method'] }}">@endif
@foreach($pending['fields'] as $field)<input type="hidden" name="{{ $field[0] }}" value="{{ $field[1] }}">
@endforeach
<button class="btn btn-primary w-100" id="saas-resume-button" type="submit">Continue</button></form>
</div></div></div>
<script>(function () { var f = document.getElementById('saas-resume'); f.addEventListener('submit', function () { document.getElementById('saas-resume-button').disabled = true; }); window.setTimeout(function () { f.submit(); }, 50); })();</script>
@endsection
