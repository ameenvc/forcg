@extends('layouts.simple')
@section('css_after')
<link rel="stylesheet" href="{{ asset('css/auth-modern.css') }}?v={{ filemtime(public_path('css/auth-modern.css')) }}">
@endsection
@section('content')
@php $departments=\App\Departments::where('is_active',true)->orderBy('departmentname')->get(); @endphp
<main class="auth-shell auth-register" id="main-container">
@include('auth.shared.intro')
<section class="auth-main" aria-labelledby="auth-title"><div class="auth-card">
@include('auth.shared.brand')
<p class="auth-eyebrow">GREAT WORK STARTS WITH CONNECTION</p><h1 id="auth-title">Create your account.</h1><p class="auth-subtitle">Join your team. Bring your expertise. Move work forward.</p>
@include('auth.shared.messages')
<form action="{{ route('register') }}" method="post" enctype="multipart/form-data" class="auth-form auth-form-grid" data-auth-register>
@csrf
@foreach(['name'=>['Full name','text','name','Your full name'],'email'=>['Work email','email','email','you@company.com'],'employeeid'=>['Employee ID','text','off','Your employee ID']] as $key=>$field)
<div class="auth-field"><label for="signup-{{ $key }}">{{ $field[0] }}</label><input id="signup-{{ $key }}" type="{{ $field[1] }}" name="{{ $key }}" value="{{ old($key) }}" autocomplete="{{ $field[2] }}" placeholder="{{ $field[3] }}" maxlength="255" required @error($key)aria-invalid="true"@enderror></div>
@endforeach
<div class="auth-field"><label for="dept">Department <span class="auth-optional">optional</span></label><select name="dept" id="dept"><option value="0">Select your department</option>@foreach($departments as $department)<option value="{{ $department->id }}" @if((string)old('dept')===(string)$department->id)selected @endif>{{ $department->departmentname }}</option>@endforeach</select></div>
<div class="auth-field"><label for="signup-password">Password</label><div class="auth-password"><input id="signup-password" type="password" name="password" autocomplete="new-password" minlength="6" pattern="(?=.*[a-zA-Z])(?=.*[0-9]).{6,}" title="Use at least 6 characters, including a letter and a number." required aria-describedby="auth-password-help"><button type="button" data-auth-password="signup-password" aria-label="Show password" aria-pressed="false">Show</button></div></div>
<div class="auth-field"><label for="signup-password-confirm">Confirm password</label><div class="auth-password"><input id="signup-password-confirm" type="password" name="password_confirmation" autocomplete="new-password" minlength="6" required><button type="button" data-auth-password="signup-password-confirm" aria-label="Show confirm password" aria-pressed="false">Show</button></div></div>
<p class="auth-field-help auth-full" id="auth-password-help">Use at least 6 characters, including a letter and a number.</p>
<div class="auth-field auth-full"><label for="profile_pic">Profile photo <span class="auth-optional">optional</span></label><input id="profile_pic" name="profile_pic" type="file" accept=".jpg,.jpeg,.png,.bmp,.tif,.tiff" aria-describedby="auth-photo-help"><p class="auth-field-help" id="auth-photo-help">JPG, PNG, BMP or TIFF · up to 4 MB. You can add this later.</p></div>
<button class="auth-submit auth-full" type="submit">Create account <span aria-hidden="true">↗</span></button>
</form>
<p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in <span aria-hidden="true">↗</span></a></p>
</div><footer class="auth-footer"><span class="auth-footer-brand"><span>© {{ now()->year }} {{ config('app.name') }}</span><span class="auth-credit">by <img class="auth-setilas-light" src="{{ asset('media/photos/setilas_logo_2.png') }}" width="502" height="150" alt="Setilas · make things perfect"><img class="auth-setilas-dark" src="{{ asset('media/photos/setilas_log.png') }}" width="134" height="40" alt="Setilas · make things perfect"></span></span><a href="https://cgbod.com/">Contact support <span aria-hidden="true">↗</span></a></footer></section>
</main>
@endsection
@section('js_after')<script src="{{ asset('js/auth-modern.js') }}?v={{ filemtime(public_path('js/auth-modern.js')) }}" defer></script>@endsection
