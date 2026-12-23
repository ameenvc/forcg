@extends('layouts.backend')
@section('record-workflow-module', 'calibration')
@section('record-workflow-title', 'Import instruments')
@section('exportadd')
<a class="btn btn-outline-primary risk-header-button" href="{{ route('calibration.index') }}">Back to instrument register</a>
@endsection

@section('content')
@include('user.calibration._import-form', ['uploadUrl' => route('calibration.import.store')])
@endsection
