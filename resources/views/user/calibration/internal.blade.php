@extends('layouts.multiselect')
@section('record-workflow-module', 'calibration')
@section('record-workflow-title', 'Record internal calibration')
@section('exportadd')
<a class="btn btn-outline-primary risk-header-button" href="{{ route('operational.detail', ['module'=>'calibration', 'id'=>$data[0]->id]) }}">
    <i class="fa fa-arrow-left" aria-hidden="true"></i> Instrument details
</a>
@endsection
@section('content')
@php
    $instrument = $data[0];
    $readings = old('doc', [[]]);
    $readings = is_array($readings) && $readings ? $readings : [[]];
    $reportNumber = ((int) ($id[0]->id ?? 0) + 1) . date('my');
@endphp
<div class="content">
    <form id="internal-calibration-form" class="record-workflow-form risk-module-form" action="{{ url('user/calibration/addInternalReport') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="instrid" value="{{ $instrument->id }}">
        <input type="hidden" name="Instrument_no" value="{{ $instrument->Instrument_no }}">
        @if($errors->any())
            <div class="alert alert-warning" role="alert">
                <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @if(session('msg'))<div class="alert alert-success" role="status">{{ session('msg') }}</div>@endif

        <section class="record-intake-group">
            @include('user.record-workflow.form-section', ['heading'=>'Instrument and reference', 'description'=>'Confirm the instrument and record the reference equipment used for this calibration.'])
            <dl class="record-calibration-facts">
                <div><dt>Instrument number</dt><dd>{{ $instrument->Instrument_no }}</dd></div>
                <div><dt>Description</dt><dd>{{ $instrument->Instrument_desc ?: '—' }}</dd></div>
                <div><dt>Next calibration due</dt><dd>{{ $instrument->Duedate ?: '—' }}</dd></div>
                <div><dt>Calibration procedure</dt><dd>{{ $instrument->Calib_procedure ?: '—' }}</dd></div>
            </dl>
            <div class="row">
                <div class="form-group col-md-4">
                    <label for="ins_accerror">Acceptable error <span class="text-danger">*</span></label>
                    <input class="form-control" id="ins_accerror" name="ins_accerror" value="{{ old('ins_accerror') }}" required>
                </div>
                <div class="form-group col-md-4">
                    <label for="ins_master">Reference instrument <span class="text-danger">*</span></label>
                    <input class="form-control" id="ins_master" name="ins_master" value="{{ old('ins_master') }}" required>
                </div>
                <div class="form-group col-md-4">
                    <label for="ins_certificateno">Reference certificate number <span class="text-danger">*</span></label>
                    <input class="form-control" id="ins_certificateno" name="ins_certificateno" value="{{ old('ins_certificateno') }}" required>
                </div>
            </div>
        </section>

        <section class="record-intake-group">
            @include('user.record-workflow.form-section', ['heading'=>'Measurement results', 'description'=>'Add one row per test point. Error is calculated as the reference reading minus the instrument reading.'])
            <div class="form-group record-calibration-precision">
                <label for="decimal">Decimal places</label>
                <select class="form-control" id="decimal" name="decimal">
                    @foreach(range(0, 4) as $places)<option value="{{ $places }}" {{ (string) old('decimal', '3') === (string) $places ? 'selected' : '' }}>{{ $places }}</option>@endforeach
                </select>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter record-register-table record-calibration-readings">
                    <caption class="sr-only">Calibration test points</caption>
                    <thead><tr><th scope="col">Test point</th><th scope="col">Reference reading</th><th scope="col">Instrument reading</th><th scope="col">Error</th><th scope="col">Actions</th></tr></thead>
                    <tbody id="calibration-readings">
                        @foreach(array_values($readings) as $index => $reading)
                            @include('user.calibration._reading-row', ['index'=>$index, 'reading'=>is_array($reading) ? $reading : []])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button class="btn btn-outline-primary mb-3" id="calibration-add-reading" type="button"><i class="fa fa-plus" aria-hidden="true"></i> Add test point</button>
            <template id="calibration-reading-template">
                @include('user.calibration._reading-row', ['index'=>0, 'reading'=>[]])
            </template>
        </section>

        <section class="record-intake-group">
            @include('user.record-workflow.form-section', ['heading'=>'Date and sign-off', 'description'=>'Enter the calibration date, select the verifier, and record any adjustments or remarks.'])
            <div class="row">
                <div class="form-group col-md-3"><label for="ins_report">Report number</label><input id="ins_report" name="ins_report" class="form-control" value="{{ $reportNumber }}" readonly></div>
                <div class="form-group col-md-3"><label for="ins_calby">Calibrated by</label><input id="ins_calby" name="ins_calby" class="form-control" value="{{ Auth::user()->name }}" readonly></div>
                <div class="form-group col-md-3">
                    <label for="ins_verby">Verified by <span class="text-danger">*</span></label>
                    <select id="ins_verby" class="js-select2 form-control" name="ins_verby[]" multiple required>
                        @foreach($verifiers as $verifier)
                            <option value="{{ $verifier->email }}" {{ in_array($verifier->email, (array) old('ins_verby', []), true) ? 'selected' : '' }}>{{ $verifier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3"><label for="ins_date">Calibration date <span class="text-danger">*</span></label><input type="date" data-date-display="d-M-Y" id="ins_date" name="ins_date" class="form-control" value="{{ old('ins_date') }}" required></div>
                <div class="form-group col-md-6"><label for="ins_adj">Adjustment made <span class="text-danger">*</span></label><textarea id="ins_adj" name="ins_adj" class="form-control" rows="3" required placeholder="Describe the adjustment, or enter None">{{ old('ins_adj') }}</textarea></div>
                <div class="form-group col-md-6"><label for="ins_remarks">Remarks</label><textarea id="ins_remarks" name="ins_remarks" class="form-control" rows="3">{{ old('ins_remarks') }}</textarea></div>
            </div>
            @if(!empty($internalCustomFields))
                <div class="row sortable-field">{!! $internalCustomFields !!}</div>
            @endif
        </section>

        <div class="record-intake-actions">
            <a class="btn btn-outline-secondary" href="{{ route('operational.detail', ['module'=>'calibration','id'=>$instrument->id]) }}">Cancel</a>
            <button type="submit" class="btn btn-primary">Save calibration</button>
        </div>
    </form>
</div>
@include('user.calibration._apply-field-order', ['fieldOrder'=>$defaultFieldIndex, 'fieldSelector'=>'.form-group'])
<script defer src="{{ asset('js/internal-calibration.js') }}?v={{ filemtime(public_path('js/internal-calibration.js')) }}"></script>
@endsection
