@extends('admin.nav')
@section('content')
@include('shared.theme.assets')
<link rel="stylesheet" href="{{ asset('css/energy-performance.css') }}?v={{ filemtime(public_path('css/energy-performance.css')) }}">
<div class="content energy-workspace energy-admin-workspace">
<a class="energy-back" href="{{ route('admin.successlogin') }}">← Administration</a>
<header class="energy-header"><div><small>ORGANIZATION ADMINISTRATION</small><h1>Energy administration</h1><p>Organization setup and user permissions</p></div><a class="energy-button" href="{{ route('energy.index') }}">Open user workspace</a></header>
@if(session('success'))<div class="energy-notice" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="energy-notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="energy-card"><h2>Organization and user access</h2><p>Organization module: <strong>{{ $enabled?'Enabled':'Disabled / migration pending' }}</strong>. The super administrator enables Energy Management in organization module controls. User permissions below apply only after organization enablement. Existing Enable all users and organization admins retain broad access; formal decisions still require the assigned independent user.</p><form method="get" class="energy-toolbar"><label>User <select data-people-select name="user_id" required><option value="">Choose user…</option>@foreach($users as $user)<option value="{{ $user->id }}" @if((int)$selected===$user->id)selected @endif>{{ $user->name }} · {{ $user->email }}</option>@endforeach</select></label><button class="energy-button">Load permissions</button></form>
@if($selected)<form method="post" action="{{ route('energy.admin.save') }}">@csrf<input type="hidden" name="user_id" value="{{ $selected }}"><div class="energy-fields">@foreach(\App\Services\EnergyPermissions::all() as $key=>$label)<label><input type="checkbox" name="grants[]" value="{{ $key }}" @if(in_array($key,$grants))checked @endif> {{ $label }}</label>@endforeach</div><p>Organization access expands the record scope; edit, review, approval, analysis and device rights are separate. Reviewers and approvers must be different users from the owner, and cannot decide on their own baseline submission.</p>@include('user.energy.field',['name'=>'reason','label'=>'Reason for permission change','type'=>'textarea'])<button class="energy-button primary">Save permissions</button></form>@endif</section>
</div>
@endsection
