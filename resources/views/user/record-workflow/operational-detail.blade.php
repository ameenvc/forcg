@extends('layouts.backend')
@section('record-workflow-module', $module)
@section('record-workflow-title', $title)
@section('exportadd')
<a href="{{ $registerUrl }}" class="btn btn-outline-primary risk-header-button">Back to register</a>
@foreach($links as $label => $url)
<a href="{{ $url }}" class="btn btn-primary risk-header-button">{{ $label }}</a>
@endforeach
@endsection

@section('content')
@if(isset($instrument))
    <div class="record-instrument-detail">
        @include('user.calibration._instrument-profile')
        @if(isset($calibrationHistory))
            @include('user.calibration.instrument-history', ['recordHistory' => $calibrationHistory])
        @endif
    </div>
@elseif(isset($incident))
    @include('user.incident._record-detail')
    @include('user.incident._linked-actions', ['quickActions' => false])
@else
    <section class="record-analysis-card">
        <table class="table">
            <caption class="sr-only">Record details</caption>
            <tbody>
            @foreach($facts as $label => $value)
                <tr><th scope="row">{{ $label }}</th><td>{!! nl2br(e($value ?? '—')) !!}</td></tr>
            @endforeach
            </tbody>
        </table>
    </section>
@endif
@endsection
