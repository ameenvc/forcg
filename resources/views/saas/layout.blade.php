<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Platform overview · CGBOD')</title>
    <link rel="icon" href="{{ asset('media/favicons/Setilas_logo.jfif') }}">
    <link rel="preload" href="{{ asset('fonts/inter/CgbodInter-Variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    {{-- OneUI 5.12 (Bootstrap 5.3.8), built for the super-admin only: tools/build-saas-oneui.sh --}}
    <link rel="stylesheet" href="{{ asset('css/saas-oneui.css') }}?v={{ filemtime(public_path('css/saas-oneui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/saas-admin.css') }}?v={{ filemtime(public_path('css/saas-admin.css')) }}">
    <script defer src="{{ asset('js/saas-oneui.app.js') }}?v={{ filemtime(public_path('js/saas-oneui.app.js')) }}"></script>
    <script defer src="{{ asset('js/saas-admin.js') }}?v={{ filemtime(public_path('js/saas-admin.js')) }}"></script>
</head>
@php($loginPage = request()->routeIs('saas.login', 'saas.mfa.*', 'saas.recovery.codes'))
@php($pageLabel = request()->routeIs('saas.cloudflare.*') ? 'Cloudflare DNS' : (request()->routeIs('saas.tenants.show') ? 'Tenant details' : (request()->routeIs('saas.modules.*') ? 'Module defaults' : (request()->routeIs('saas.admins.*') ? 'Administrators' : (request()->routeIs('saas.security.events') ? 'Security events' : 'Overview')))))
@php($overviewPage = request()->routeIs('saas.tenants.index'))
<body class="saas-app {{ $loginPage ? 'saas-auth' : '' }}">
@if($loginPage)
    <div id="page-container">
        <main id="main-container">@yield('content')</main>
    </div>
@else
    @php($me = auth('superadmin')->user())
    <div id="page-container" class="sidebar-o sidebar-dark enable-page-overlay side-scroll page-header-fixed page-header-dark main-content-boxed">
        <nav id="sidebar" aria-label="Platform navigation">
            <div class="content-header saas-side-brand">
                <a class="saas-brand" href="{{ route('saas.tenants.index') }}" aria-label="CGBOD platform overview">
                    <img class="saas-cgbod-logo" src="{{ asset('media/photos/logo_cgbod.png') }}" alt="CGBOD" width="120" height="40">
                </a>
                <button type="button" class="btn btn-sm btn-alt-secondary saas-side-close d-lg-none" data-toggle="layout" data-action="sidebar_close" aria-label="Close navigation"><i class="fa fa-fw fa-xmark" aria-hidden="true"></i></button>
            </div>
            <div class="saas-side-profile">
                <span class="saas-avatar saas-avatar-md">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span>
                <div class="saas-side-profile-text"><strong>{{ $me->name }}</strong><small>{{ ucfirst(str_replace('_', ' ', $me->platform_role)) }}</small></div>
                <span class="saas-side-caption">Super Admin</span>
            </div>
            <div class="js-sidebar-scroll saas-sidebar-scroll">
                <div class="content-side">
                    <ul class="nav-main">
                        <li class="nav-main-heading">Workspace</li>
                        <li class="nav-main-item"><a class="nav-main-link active" data-section-link href="{{ route('saas.tenants.index') }}#overview"><i class="nav-main-link-icon si si-speedometer" aria-hidden="true"></i><span class="nav-main-link-name">Overview</span></a></li>
                        <li class="nav-main-item"><a class="nav-main-link" data-section-link href="{{ route('saas.tenants.index') }}#tenants"><i class="nav-main-link-icon si si-organization" aria-hidden="true"></i><span class="nav-main-link-name">Tenants</span><span class="nav-main-link-badge badge rounded-pill bg-primary">{{ $counts['total'] ?? 0 }}</span></a></li>
@if($me->canPlatform('tenants.create'))                        <li class="nav-main-item">@if(request()->routeIs('saas.tenants.index'))<button type="button" class="nav-main-link saas-nav-button" data-bs-toggle="modal" data-bs-target="#createTenantModal"><i class="nav-main-link-icon si si-plus" aria-hidden="true"></i><span class="nav-main-link-name">Register a tenant</span></button>@else<a class="nav-main-link" href="{{ route('saas.tenants.index') }}#register"><i class="nav-main-link-icon si si-plus" aria-hidden="true"></i><span class="nav-main-link-name">Register a tenant</span></a>@endif</li>@endif
                        <li class="nav-main-heading">Platform</li>
                        @if($me->canPlatform('admins.manage'))
                        <li class="nav-main-item"><a class="nav-main-link {{ request()->routeIs('saas.admins.*') ? 'active' : '' }}" href="{{ route('saas.admins.index') }}"><i class="nav-main-link-icon si si-people" aria-hidden="true"></i><span class="nav-main-link-name">Administrators</span></a></li>
                        <li class="nav-main-item"><a class="nav-main-link {{ request()->routeIs('saas.security.events') ? 'active' : '' }}" href="{{ route('saas.security.events') }}"><i class="nav-main-link-icon si si-shield" aria-hidden="true"></i><span class="nav-main-link-name">Security events</span></a></li>
                        @endif
                        @if($me->canPlatform('modules.defaults'))<li class="nav-main-item"><a class="nav-main-link {{ request()->routeIs('saas.modules.*') ? 'active' : '' }}" href="{{ route('saas.modules.index') }}"><i class="nav-main-link-icon si si-grid" aria-hidden="true"></i><span class="nav-main-link-name">Module defaults</span></a></li>@endif
                        @if($me->canPlatform('dns.read'))<li class="nav-main-item"><a class="nav-main-link {{ request()->routeIs('saas.cloudflare.*') ? 'active' : '' }}" href="{{ route('saas.cloudflare.index') }}"><i class="nav-main-link-icon si si-globe" aria-hidden="true"></i><span class="nav-main-link-name">Cloudflare DNS</span></a></li>@endif
                        <li class="nav-main-item"><a class="nav-main-link" data-section-link href="{{ route('saas.tenants.index') }}#activity"><i class="nav-main-link-icon si si-clock" aria-hidden="true"></i><span class="nav-main-link-name">Activity log</span></a></li>
                    </ul>
                </div>
            </div>
            <div class="saas-side-footer"><span class="saas-online-dot" aria-hidden="true"></span><span>Control Center</span><span class="badge ms-auto">SaaS</span></div>
        </nav>
        <header id="page-header">
            <div class="content-header">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-alt-secondary" data-toggle="layout" data-action="sidebar_toggle" aria-label="Toggle navigation"><i class="fa fa-fw fa-bars" aria-hidden="true"></i></button>
                    <form class="d-none d-md-inline-block saas-header-search" method="get" action="{{ route('saas.tenants.index') }}#tenants" role="search">
                        <div class="input-group input-group-sm"><label class="visually-hidden" for="page-header-search">Search tenants</label><input type="search" class="form-control form-control-alt" id="page-header-search" name="search" placeholder="Search tenants…" value="{{ request()->routeIs('saas.tenants.index') ? request('search') : '' }}"><span class="input-group-text border-0"><i class="fa fa-fw fa-magnifying-glass" aria-hidden="true"></i></span></div>
                    </form>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="saas-environment d-none d-lg-inline-flex"><span class="saas-online-dot" aria-hidden="true"></span>{{ request()->getHost() }}</span>
                    @if($me->canPlatform('tenants.create') && !$overviewPage)<a class="btn btn-sm btn-primary d-none d-sm-inline-flex align-items-center" href="{{ route('saas.tenants.index') }}#register"><i class="fa fa-plus me-2" aria-hidden="true"></i>New tenant</a>@endif
                    <div class="dropdown d-inline-block">
                        <button type="button" class="btn btn-sm btn-alt-secondary saas-account-toggle d-flex align-items-center" id="accountMenu" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Account menu for {{ $me->name }}">
                            <span class="saas-avatar saas-avatar-sm">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span><span class="d-none d-sm-inline-block ms-2">{{ $me->name }}</span><i class="fa fa-fw fa-angle-down d-none d-sm-inline-block ms-1" aria-hidden="true"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-md dropdown-menu-end p-0 border-0" aria-labelledby="accountMenu">
                            <div class="p-3 text-center saas-account-head rounded-top"><span class="saas-avatar saas-avatar-lg">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span><p class="mt-2 mb-0 fw-semibold">{{ $me->name }}</p><p class="mb-0 fs-sm saas-account-email">{{ $me->email }}</p><span class="badge mt-2">{{ ucfirst(str_replace('_', ' ', $me->platform_role)) }}</span></div>
                            <div class="p-2"><form method="post" action="{{ route('saas.logout') }}">@csrf<button type="submit" class="dropdown-item d-flex align-items-center justify-content-between"><span class="fs-sm fw-medium">Sign out</span><i class="si si-logout" aria-hidden="true"></i></button></form></div>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <main id="main-container">
            <div class="saas-hero {{ $overviewPage ? 'saas-hero-overlap' : '' }}">
                <div class="content content-full">
                    <nav aria-label="Breadcrumb"><ol class="breadcrumb breadcrumb-alt saas-breadcrumb"><li class="breadcrumb-item">Platform</li><li class="breadcrumb-item" aria-current="page">{{ $pageLabel }}</li></ol></nav>
                    @yield('hero')
                </div>
            </div>
            <div class="content saas-content {{ $overviewPage ? 'saas-content-overlap' : '' }}">
                @include('saas.partials.alerts')
                @yield('content')
            </div>
        </main>
        <footer id="page-footer"><div class="content py-3"><div class="row fs-sm align-items-center"><div class="col-sm-6 text-center text-sm-start text-muted">© {{ date('Y') }} <strong>CGBOD</strong>. All rights reserved.</div><div class="col-sm-6 text-center text-sm-end"><span class="saas-powered-by"><span>Powered by</span><img src="{{ asset('images/setilas.png') }}" alt="Setilas" width="110" height="33"></span></div></div></div></footer>
    </div>
@endif
<div id="saas-feedback" class="saas-feedback" role="status" aria-live="polite" hidden></div>
</body>
</html>
