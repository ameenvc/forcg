@extends('layouts.backend')
@section('content')
@include('shared.home.assets')
<div class="content module-directory" data-module-directory>
<header class="home-directory-header"><div><span class="home-eyebrow">YOUR WORKSPACE</span><h1>All modules</h1><p>Find the tools available to you. Pin up to 6 modules for quick access.</p></div><nav aria-label="Workspace">@if(app(\App\Services\HomeNavigation::class)->dashboardAllowed())<a href="{{ url('/user/home') }}"><i class="fa fa-chart-line" aria-hidden="true"></i> Dashboard</a>@endif<a href="{{ route('user.my-board') }}"><i class="fa fa-tasks" aria-hidden="true"></i> My work</a></nav></header>
<section class="home-directory-panel">
<div class="home-directory-toolbar"><div class="home-module-tabs" role="group" aria-label="Module views"><button type="button" data-module-view="all" aria-pressed="true">All modules <span>{{ count($modules) }}</span></button><button type="button" data-module-view="pinned" aria-pressed="false">Pinned <span data-pinned-count>0</span></button><button type="button" data-module-view="recent" aria-pressed="false">Recently used</button></div><label class="home-module-search"><i class="fa fa-search" aria-hidden="true"></i><input type="search" data-module-search placeholder="Search modules…" aria-label="Search modules"></label></div>
<div class="home-module-categories" role="group" aria-label="Module category"><button type="button" data-module-category="" aria-pressed="true">All categories</button>@foreach(['Governance & compliance','Quality','HSE & sustainability','People & culture','Operations'] as $category)@if(in_array($category,array_column($modules,'category')))<button type="button" data-module-category="{{ $category }}" aria-pressed="false">{{ $category }}</button>@endif @endforeach</div>
<p class="home-directory-status" data-directory-status role="status" aria-live="polite">{{ count($modules) }} available modules</p>
<div class="home-module-grid" data-module-grid>
@foreach($modules as $module)
<article class="home-module-card" data-module-card="{{ $module['key'] }}" data-category="{{ $module['category'] }}" data-search="{{ mb_strtolower($module['name'].' '.$module['description']) }}"><a href="{{ $module['url'] }}" data-module-open="{{ $module['key'] }}"><span class="home-module-icon"><i class="fa {{ $module['icon'] }}" aria-hidden="true"></i></span><span><strong>{{ $module['name'] }}</strong><small>{{ $module['description'] }}</small><span class="home-module-area">{{ $module['category'] }}</span></span></a><button type="button" data-module-pin="{{ $module['key'] }}" aria-pressed="false" aria-label="Pin {{ $module['name'] }}" title="Pin {{ $module['name'] }}"><i class="far fa-star" aria-hidden="true"></i></button></article>
@endforeach
</div>
<div class="home-modules-empty" data-module-empty hidden><i class="fa fa-search" aria-hidden="true"></i><h2 data-module-empty-title>No matching modules</h2><p data-module-empty-text>Try another search or category.</p><button type="button" data-module-reset>Reset filters</button></div>
<p class="home-preference-note">Pin up to 6 modules. Pins and recently used modules are saved on this browser for your account.</p>
</section></div>
@endsection
