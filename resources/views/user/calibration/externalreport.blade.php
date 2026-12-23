@extends('layouts.backend')
@section('record-workflow-module', 'calibration')
@section('record-workflow-title', 'External calibration log')
@section('exportadd')
<a class="btn btn-outline-primary risk-header-button" href="{{ route('operational.detail', ['module'=>'calibration','id'=>$data3->id]) }}">Instrument details</a>
@if($status > 0)
    <a class="btn btn-primary risk-header-button" href="{{ url('/report/print-pdfext') . '?' . http_build_query(['val'=>$data3->id]) }}"><i class="fa fa-download" aria-hidden="true"></i> Download PDF</a>
@endif
@endsection
@section('content')
@include('user.calibration._calibration-log', ['instrument'=>$data3, 'entries'=>$data2, 'customValues'=>$data4, 'external'=>true])
@endsection
