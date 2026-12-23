@extends('layouts.backend')
@section('content')
<div class="content risk-module-page audit-workspace risk-form-page" data-audit-legacy="notauth">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.internalaudit.notauth'])
<div class="audit-legacy-content">









       <br>
       <br>
        <h2>You are not Authenticated</h2>













</div>
</div>
@endsection