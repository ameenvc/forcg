@extends('layouts.backend')
@section('content')
<div class="content risk-module-page document-workspace" data-document-page="files">
@include('user.document.shared.header',['documentTitle'=>'Document files'])
@include('user.document.shared.library')
</div>
@endsection
