@extends('layouts.multiselect')
@section('content')
<link rel="stylesheet" href="{{ asset('css/risk-tables.css') }}?v={{ filemtime(public_path('css/risk-tables.css')) }}">
<div class="content risk-module-page audit-workspace audit-catalog audit-findings-page">
@include('user.audit.shared.header',['auditTitle'=>($personal?'My open NCRs':(($filters['view']??'')==='closed'?'Closed audit findings':'Audit findings & actions')),'auditTab'=>'findings','auditShowSchedule'=>false,'auditPrimaryUrl'=>$canAdd?url('/user/actionsystem/addissue'):null,'auditPrimaryLabel'=>'Add finding'])
@include('user.audit.findings-panel')
<template id="audit-findings-local" data-today="{{ now()->toDateString() }}" data-source="{{ $listUrl.'?'.http_build_query(collect($filters)->only(['opened_year','closed_year'])->all()) }}"></template></div>
<script defer src="{{ asset('js/audit-findings-local.js') }}?v={{ filemtime(public_path('js/audit-findings-local.js')) }}"></script>
<script defer src="{{ asset('js/audit-findings-filters.js') }}?v={{ filemtime(public_path('js/audit-findings-filters.js')) }}"></script>
@endsection
