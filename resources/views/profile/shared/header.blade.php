@once
<link rel="stylesheet" href="{{ asset('css/profile-settings.css') }}?v={{ filemtime(public_path('css/profile-settings.css')) }}">
<script defer src="{{ asset('js/profile-settings.js') }}?v={{ filemtime(public_path('js/profile-settings.js')) }}"></script>
@endonce
<header class="profile-page-header"><div><span class="profile-eyebrow">YOUR ACCOUNT</span><h1>{{ $profileSection==='profile'?'My profile':'Password & security' }}</h1><p>{{ $profileSection==='profile'?'Your account, employment details and profile photo.':'Manage your password and sign-in verification.' }}</p></div><a class="btn profile-secondary" href="{{ $profileGuard==='user'?url('/user/home'):url('/admin/home') }}">@include('user.audit.shared.icon',['auditIcon'=>'arrow-left']) Back to home</a></header>
<nav class="profile-tabs" aria-label="Account settings"><a href="{{ route($profileGuard === 'user' ? 'user.profile' : 'admin.profile') }}" @if($profileSection==='profile')aria-current="page"@endif>@include('user.audit.shared.icon',['auditIcon'=>'users']) Profile</a><a href="{{ route('profile.passwordAndSecurity',['g'=>$profileGuard]) }}" @if($profileSection==='security')aria-current="page"@endif>@include('user.audit.shared.icon',['auditIcon'=>'lock']) Password &amp; security</a></nav>
@if(session('msg')||session('success'))<div class="alert alert-success" role="status">{{ session('msg')??session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>Check the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
