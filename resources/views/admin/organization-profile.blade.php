@extends('admin.datatable')
@section('content')
<link rel="stylesheet" href="{{ asset('css/risk-forms.css') }}?v={{ filemtime(public_path('css/risk-forms.css')) }}">
<link rel="stylesheet" href="{{ asset('css/document-workspace.css') }}?v={{ sha1_file(public_path('css/document-workspace.css')) }}">
@include('shared.forms.notice-assets')
<div class="content document-workspace document-form-page">
<header class="document-header"><div>
@include('shared.forms.module-label',['moduleName'=>'Organization'])
<h1>Organization profile</h1><p>Set up once and update when your organization changes. Governance Hub reuses this information for future documentation.</p></div></header>
@if(session('message'))<div class="alert alert-success" role="status">{{ session('message') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(!$ready)<div class="alert alert-warning">Run the standards governance migration before saving the profile.</div>
@else
<form class="document-request-form document-module-form" action="{{ route('admin.organization-profile.save') }}" method="post">@csrf
<section class="document-form-section">
@include('shared.forms.section-heading',['number'=>'01','headingId'=>'organization-context','title'=>'Company context and responsibilities','description'=>'Describe your actual organization. Examples below are editable suggestions, not assigned permissions.'])
<div class="document-form-grid">
@foreach(['company_name'=>'Company name','scope'=>'Management-system scope','sites'=>'Sites and locations','processes'=>'Processes and interactions','responsibilities'=>'Who is responsible, and what can they approve?'] as $field=>$label)
<div class="form-group"><label for="profile-{{ $field }}">{{ $label }} <span class="text-danger">*</span></label>
@if($field==='company_name')<input class="form-control" id="profile-{{ $field }}" name="{{ $field }}" maxlength="255" value="{{ old($field,$profile->$field??$brand['name']) }}" required>
@else<textarea class="form-control" id="profile-{{ $field }}" name="{{ $field }}" rows="4" maxlength="{{ $field==='sites'?4000:($field==='scope'?6000:10000) }}" required>{{ old($field,$profile->$field??'') }}</textarea>
@endif
@if(in_array($field,['processes','responsibilities']))
@include('user.document.shared.profile-suggestions',['field'=>$field])
@endif
</div>
@endforeach
</div></section><div class="document-form-actions"><a class="btn document-secondary" href="{{ route('admin.standards') }}">Configure standards</a><button class="btn document-primary" type="submit">Save organization profile</button></div></form>
@endif
</div>
@endsection
