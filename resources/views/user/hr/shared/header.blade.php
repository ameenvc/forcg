@once
@include('shared.forms.risk-assets')
<link rel="stylesheet" href="{{ versionedCache('css/hr-workspace.css') }}">
<script defer src="{{ versionedCache('js/hr-workspace.js') }}"></script>
@endonce
<header class="hr-header">
    <div class="hr-heading">
        <span class="hr-heading-icon"><i class="fa fa-users" aria-hidden="true"></i></span>
        <div><span class="hr-module-label">Human resources</span><h1>{{ $hrTitle }}</h1></div>
        @if(isset($hrAction))<a class="btn btn-primary ml-auto" href="{{ url($hrAction[0]) }}"><i class="fa fa-plus mr-1" aria-hidden="true"></i>{{ $hrAction[1] }}</a>@endif
    </div>
    <nav class="hr-nav" aria-label="Human resources">
        @foreach(['jobs'=>['/user/hrjmgmt','Job descriptions','fa-briefcase'],'training'=>['/user/hrtmgmt','Training schedule','fa-calendar-alt'],'people'=>['/user/employeelist','Employee directory','fa-address-book']] as $section=>$item)
            <a href="{{ url($item[0]) }}" @if($hrSection === $section) class="active" aria-current="page" @endif><i class="fa {{ $item[2] }}" aria-hidden="true"></i> {{ $item[1] }}</a>
        @endforeach
    </nav>
</header>
@if(session('msg'))<div class="alert alert-success mt-3" role="status">{{ session('msg') }}</div>@endif
@if($errors->any())<div class="alert alert-danger mt-3" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
