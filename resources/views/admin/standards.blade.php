@extends('admin.datatable')
@section('content')
<script defer src="{{ asset('js/standard-frameworks.js') }}?v={{ sha1_file(public_path('js/standard-frameworks.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/document-workspace.css') }}?v={{ sha1_file(public_path('css/document-workspace.css')) }}">
<div class="content document-workspace">
<header class="document-header"><div>
@include('shared.forms.module-label',['moduleName'=>'System administration'])
<h1>Standards Register</h1><p>Manage standard editions and applicability.</p></div>
@if($ready)<div><a class="btn btn-outline-primary" href="#standards-manual">Add manually</a></div>@endif
</header>
@if(session('message'))<div class="alert alert-success" role="status">{{ session('message') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(!$ready)<div class="alert alert-warning">The standards governance migration is required before configuration.</div>@endif
@include('admin.standards.catalogue')
@if($ready)
<section id="standards-manual" class="block block-content"><h2>Add manually</h2><form class="document-module-form" action="{{ route('admin.standards.save') }}" method="post">@csrf
@include('admin.standards.fields',['standard'=>null])
</form></section>@endif
</div>
@endsection
