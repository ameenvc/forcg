@extends('layouts.backend')
@section('record-workflow-module', 'calibration')
@section('record-workflow-title', 'Internal calibration report')
@section('exportadd')
@php
    $instrumentId = request('instrument_id') ?: $data2->first()->instrument_id;
@endphp
<a class="btn btn-outline-primary risk-header-button" href="{{ url('/user/calibration/intrep') . '?' . http_build_query(['val'=>$instrumentId]) }}">All reports</a>
<a class="btn btn-primary risk-header-button" href="{{ url('/report/print-pdf1') . '?' . http_build_query(['val'=>request('val'), 'repno'=>request('repno'), 'instrument_id'=>$instrumentId]) }}"><i class="fa fa-download" aria-hidden="true"></i> Download PDF</a>
@endsection
@section('content')
@php
    $report = $data2->first();
    $rules = \App\Helpers\Calibration\CalibrationFormConfigurationHelper::fieldsForRecord($report->calibration_field_rules);
    $facts = [
        'Instrument number' => $report->Instrument_no,
        'Instrument description' => $report->Instrument_desc,
        'Report number' => $report->Report_no,
        'Calibration date' => \App\Helpers\Calibration\CalibrationDate::display($report->Dateofcal),
        'Status' => $report->Status,
        'Acceptable error' => $report->Acc_error,
        'Reference instrument' => $report->M_instru,
        'Reference certificate number' => $report->Certificate_no,
        'Calibrated by' => $report->Calibrated_by,
        'Verified by' => $report->Verified_by,
        'Adjustment made' => $report->Adj_made,
    ];
    if ($rules['Calib_procedure']['enable_field']) $facts[$rules['Calib_procedure']['field_display_label']] = $report->Calib_procedure;
@endphp
<div class="record-instrument-detail">
    <section class="record-analysis-card">
        <h2>Report overview</h2>
        @include('user.calibration._report-facts', ['customValues'=>$data4])
    </section>
    <section class="record-analysis-card">
        <h2>Measurement results</h2>
        <div class="table-responsive">
            <table class="table record-register-table">
                <thead><tr><th scope="col">Test point</th><th scope="col">Reference reading</th><th scope="col">Instrument reading</th><th scope="col">Error</th><th scope="col">Remarks</th></tr></thead>
                <tbody>
                    @foreach($data2 as $reading)
                        <tr><th scope="row">{{ $loop->iteration }}</th><td>{{ $reading->M_reading ?? '—' }}</td><td>{{ $reading->Instrument_reading ?? '—' }}</td><td>{{ $reading->Error ?? '—' }}</td><td>{{ $reading->Remarks ?? '—' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@include('user.calibration._apply-field-order', ['fieldOrder'=>$defaultFieldIndex])
@endsection
