@extends($layout)
@section('content')
<div class="content profile-settings-page" data-profile-settings>
@include('profile.shared.header',['profileSection'=>'profile'])
<div class="profile-layout">
<div class="profile-sidebar">
    @include('profile.shared.account-card',['profileSection'=>'profile'])
    @include('profile.shared.profile-achievements')
</div>
<div class="profile-main">
@include('profile.shared.linkedin-connection')
@if($profileGuard==='user')
<section class="profile-card profile-work-shortcut"><div><h2>My work</h2><p class="profile-field-help">Open your existing work page.</p></div><a class="btn profile-primary" href="{{ url('/user/my-board') }}">My work @include('user.audit.shared.icon',['auditIcon'=>'arrow-right'])</a></section>
@endif
<section class="profile-card"><div class="profile-section-heading">@include('user.audit.shared.icon',['auditIcon'=>'users'])<div><h2>Personal &amp; employment details</h2><p>Details from your account and employee directory.</p></div></div>
<dl class="profile-detail-grid">@foreach(['name'=>'Full name','email'=>'Email address','employee_id'=>'Employee ID','department'=>'Department','position'=>'Designation / position','joining_date'=>'Date joined','role'=>'Account role','account_created'=>'Account created'] as $key=>$label)<div><dt>{{ $label }}</dt><dd>{{ $account[$key] }}</dd></div>@endforeach</dl>
<p class="profile-note">Name, email and employment details are managed by your administrator. Contact them to correct missing or outdated information.</p></section>
<section class="profile-card"><div class="profile-section-heading">@include('user.audit.shared.icon',['auditIcon'=>'clipboard'])<div><h2>Learning &amp; awareness</h2><p>Recent training records linked to your employee ID.</p></div></div>
@forelse($account['learning'] ?? [] as $training)
<div class="profile-learning-row"><div><h3>{{ $training['title'] }}</h3><p class="profile-field-help">{{ $training['period'] }}</p></div><span class="profile-status">{{ $training['type'] }}</span></div>
@empty<p class="profile-note">No training records are linked to your employee ID yet.</p>@endforelse
<p class="profile-field-help">Training categories are shown as recorded. Earned badges require verified completion records.</p>
</section>
@include('profile.shared.permissions')
<section class="profile-card"><div class="profile-section-heading">@include('user.audit.shared.icon',['auditIcon'=>'file'])<div><h2>Profile photo</h2><p>Your photo appears in the top bar and account menu.</p></div></div>
@if($account['can_update_avatar'])<form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" data-profile-photo-form>@csrf<label for="profile_picture">Choose a photo</label><input type="file" class="form-control" id="profile_picture" name="profile_pic" accept=".jpg,.jpeg,.png" data-profile-photo><p class="profile-field-help" data-photo-status>JPG or PNG. Preview the image before saving.</p><div class="profile-actions"><button type="submit" class="btn profile-primary">Save photo</button>@if($account['has_avatar'])<a class="btn profile-secondary profile-remove-photo" href="{{ route('profile.removeAvatar',['g'=>$profileGuard]) }}">Remove photo</a>@endif</div></form>@else<p class="profile-note">Your account has no linked employee profile for photo updates. Contact your administrator.</p>@endif
</section>
</div></div></div>
@endsection
