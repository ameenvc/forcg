@extends('layouts.backend')
@section('content')
@include('shared.theme.assets')
<link rel="stylesheet" href="{{ asset('css/energy-performance.css') }}?v={{ filemtime(public_path('css/energy-performance.css')) }}">
<script defer src="{{ asset('js/energy-performance.js') }}?v={{ filemtime(public_path('js/energy-performance.js')) }}"></script>
<div class="content energy-workspace">
<a class="energy-back" href="{{ route('user.modules') }}">← All modules</a>
<header class="energy-header"><div class="energy-title"><span aria-hidden="true"><i class="fa fa-bolt"></i></span><div><small>ENERGY MANAGEMENT</small><h1>@yield('energy-title','Energy Management')</h1><p>Energy performance indicators · Energy baselines · Monitoring</p></div></div><div class="d-flex flex-wrap align-items-center">@yield('energy-header-actions') @if(!($energyDisabled??false)&&$energyAccess->has('energy-edit'))<a class="energy-button primary" href="{{ route('energy.create') }}">+ Add EnPI</a>@endif</div></header>
@if(!($energyDisabled??false))<nav class="energy-navigation" aria-label="Energy Management"><a href="{{ route('energy.index') }}" @if(request()->routeIs('energy.index','energy.show','energy.edit','energy.create'))aria-current="page"@endif><i class="fa fa-list" aria-hidden="true"></i> EnPI register</a>@if($energyAccess->has('energy-analysis'))<a href="{{ route('energy.analysis') }}" @if(request()->routeIs('energy.analysis'))aria-current="page"@endif><i class="fa fa-chart-line" aria-hidden="true"></i> Analysis</a>@endif @if($energyAccess->has('energy-integrations'))<a href="{{ route('energy.integrations') }}" @if(request()->routeIs('energy.integrations'))aria-current="page"@endif><i class="fa fa-plug" aria-hidden="true"></i> IoT & integrations</a>@endif</nav>@endif
@if(session('success'))<div class="energy-notice" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="energy-notice error" role="alert"><strong>Please check the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('energy-content')
</div>
@endsection
