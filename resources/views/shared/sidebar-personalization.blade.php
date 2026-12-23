@once
@if(Auth::user() instanceof \App\User || Auth::guard('admin')->check())
@php
 $sidebarPreferences=app(\App\Services\SidebarPreferences::class)->read();
 $sidebarRoutesReady=\Illuminate\Support\Facades\Route::has('sidebar.preferences')&&\Illuminate\Support\Facades\Route::has('sidebar.visit');
 if(!$sidebarRoutesReady)$sidebarPreferences['persistent']=false;
 $availableSidebarModules=array_column(app(\App\Services\HomeNavigation::class)->catalog(),'key');
 $sidebarConfig=$sidebarPreferences+['available'=>$availableSidebarModules]+['keys'=>app(\App\Services\SidebarPreferences::class)->keys(),'scope'=>app(\App\Services\HomeNavigation::class)->preferenceScope(),'saveUrl'=>$sidebarRoutesReady?route('sidebar.preferences'):null,'visitUrl'=>$sidebarRoutesReady?route('sidebar.visit'):null];
@endphp
<script type="application/json" id="sidebar-personalization-context">@json($sidebarConfig)</script>
<link rel="stylesheet" href="{{ asset('css/sidebar-personalization.css') }}?v={{ sha1_file(public_path('css/sidebar-personalization.css')) }}">
<script defer src="{{ asset('js/sidebar-personalization.js') }}?v={{ sha1_file(public_path('js/sidebar-personalization.js')) }}"></script>
@endif
@endonce
