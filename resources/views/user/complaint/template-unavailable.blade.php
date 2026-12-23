@extends('layouts.backend')

@section('content')
<div class="content">
    <h1>Add customer complaint</h1>
    <div class="alert alert-warning" role="alert">No complaint form template is active. Ask a cgbod administrator to activate a template before adding complaints.</div>
    <a class="btn btn-outline-primary" href="{{ url('/user/complaintmgmt') }}">Back to complaints</a>
</div>
@endsection
