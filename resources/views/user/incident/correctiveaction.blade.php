@extends('pages.datatables')
@section('record-workflow-module', 'incident')
@section('record-workflow-title', 'Incident corrective actions')
@section('record-workflow-register', 'true')
@section('content')
@include('user.incident._corrective-register', ['closedRegister' => false])
@endsection
