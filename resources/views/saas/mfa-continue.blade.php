@extends('saas.layout')
@section('title', 'Continuing · CGBOD')
@section('content')
<div class="saas-security-shell"><a href="{{ route('saas.login') }}"><img class="saas-cgbod-logo mb-4" src="{{ asset('media/photos/logo_cgbod.png') }}" alt="CGBOD" width="120" height="40"></a>
<div class="block block-rounded"><div class="block-content p-4">
<span class="saas-eyebrow">PLATFORM SECURITY</span><h1 class="h3">Identity verified</h1>
<p class="text-muted">Completing your action now. If nothing happens in a moment, press Continue. Press it only once.</p>
<form id="saas-resume" method="post" action="{{ $pending['action'] }}">@csrf
@if($pending['method'] !== 'POST')<input type="hidden" name="_method" value="{{ $pending['method'] }}">@endif
@foreach($pending['fields'] as $field)<input type="hidden" name="{{ $field[0] }}" value="{{ $field[1] }}">
@endforeach
<button class="btn btn-primary btn-block" id="saas-resume-button" type="submit">Continue</button></form>
</div></div></div>
<script>(function () { var f = document.getElementById('saas-resume'); f.addEventListener('submit', function () { document.getElementById('saas-resume-button').disabled = true; }); window.setTimeout(function () { f.submit(); }, 50); })();</script>
@endsection
