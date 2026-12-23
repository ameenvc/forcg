@extends('layouts.backend')
@section('content')
@once
<link rel="stylesheet" href="{{ asset('css/risk-tables.css') }}?v={{ filemtime(public_path('css/risk-tables.css')) }}">
@endonce

@include('shared.forms.assets')
<link rel="stylesheet" href="{{ asset('css/risk-register.css') }}?v={{ filemtime(public_path('css/risk-register.css')) }}">
<link rel="stylesheet" href="{{ asset('css/risk-pages.css') }}?v={{ filemtime(public_path('css/risk-pages.css')) }}">
<script src="{{ asset('js/risk-analysis-export.js') }}?v={{ filemtime(public_path('js/risk-analysis-export.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/risk-analysis-export.css') }}?v={{ filemtime(public_path('css/risk-analysis-export.css')) }}">
<script src="{{ versionedCache('js/plugins/chart.js/Chart.min.js') }}" defer></script>
<script src="{{ versionedCache('js/overview-bar-values.js') }}" defer></script>
<script defer src="{{ versionedCache('js/department-pareto.js') }}"></script>
<script src="{{ asset('js/risk-analysis.js') }}?v={{ filemtime(public_path('js/risk-analysis.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/risk-analysis-dashboard.css') }}?v={{ filemtime(public_path('css/risk-analysis-dashboard.css')) }}">
<link rel="stylesheet" href="{{ versionedCache('css/corrective-analysis.css') }}">
@php
    $counts = $analysisData['totals'];
@endphp
<div class="content cgbod-form risk-register risk-analysis risk-module-page" id="risk-analysis" data-pptx-library="{{ asset('js/pptxgen.bundle.js') }}?v=4.0.1" data-analysis="{{ json_encode($analysisData) }}">
    <div class="risk-analysis-shell">
    @include('user.risks.register-header', ['registerPage' => 'analysis', 'registerTitle' => 'Risk Overview', 'registerDescription' => 'Compare risk ratings across departments and identify areas that need attention.'])
    <span class="analysis-export-status" id="analysis-export-status" role="status" aria-live="polite" hidden></span>
    <div class="risk-analysis-canvas">
    @include('user.risks._analysis_backlog')
    @include('user.risks._analysis_performance')
    @include('user.risks._analysis_workload')
    @include('user.risks._analysis_follow_up')
</div>
</div>
</div>
@endsection
