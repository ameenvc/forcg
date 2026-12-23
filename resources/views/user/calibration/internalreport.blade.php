@extends('layouts.backend')
@section('record-workflow-module', 'calibration')
@section('record-workflow-title', 'Internal calibration reports')
@section('exportadd')
<a class="btn btn-outline-primary risk-header-button" href="{{ route('operational.detail', ['module' => 'calibration', 'id' => $instrument->id]) }}">
    <i class="fa fa-arrow-left" aria-hidden="true"></i> Instrument details
</a>
@endsection

@section('content')
<section class="record-analysis-card">
    <h2>{{ $instrument->Instrument_no }}</h2>
    @if($instrument->Instrument_desc)
        <p>{{ $instrument->Instrument_desc }}</p>
    @endif
    <div class="table-responsive">
        <table class="table table-vcenter record-register-table">
            <caption class="sr-only">Internal calibration reports for {{ $instrument->Instrument_no }}</caption>
            <thead>
                <tr><th scope="col">Report number</th><th scope="col">Calibration date</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
                @forelse($reports as $report)
                    <tr>
                        <td><span class="module-record-reference">{{ $report->Report_no }}</span></td>
                        <td>{{ \App\Helpers\Calibration\CalibrationDate::display($report->calibration_date) }}</td>
                        <td>
                            <a class="btn btn-sm btn-outline-primary" href="{{ url('/user/calibration/disprep') . '?' . http_build_query(['val' => $report->Instrument_no, 'repno' => $report->Report_no, 'instrument_id' => $instrument->id]) }}">
                                View report
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3">No internal calibration reports are available for this instrument.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
