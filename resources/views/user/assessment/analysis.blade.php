@extends('layouts.backend')
@push('assessment-head')
<link rel="stylesheet" href="{{ asset('css/risk-analysis-dashboard.css') }}?v={{ filemtime(public_path('css/risk-analysis-dashboard.css')) }}">
<link rel="stylesheet" href="{{ versionedCache('css/corrective-analysis.css') }}">
@endpush
@section('content')
@php
    $module = $environmental ? 'Environmental Aspects' : 'Health & Safety Risk';
    $title = $environmental ? 'Environmental Aspects Overview' : 'Health & Safety Risk Overview';
    $register = $environmental ? route('enviaspects.all') : route('ohsrisk.register');
    $highLabel = $environmental ? 'High significance' : 'High residual risk';
    $totals = $priority['totals'];
    $drilldown = array_filter($priority['filters'], function ($value) { return $value !== null && $value !== ''; });
@endphp
<div id="assessment-analysis" class="content assessment-results risk-module-page assessment-analysis-overview">
    <div class="assessment-connected-panel">
    @include('user.assessment.header', ['assessmentModule' => $module, 'assessmentTitle' => $title, 'assessmentIcon' => 'chart', 'assessmentActive' => 'analysis', 'assessmentOverviewExports' => $drilldown])
    <div class="assessment-insights">
        @include('user.assessment.analysis-backlog')
        @include('user.assessment.analysis-priority-items')

        <div class="record-workflow">
            <div class="corrective-analysis-overview">
                <div class="corrective-analysis-grid assessment-volume-grid" id="assessment-overview-ratings">
                    @include('user.assessment.analysis-department-pareto')
                    @include('user.assessment.analysis-rating-totals')
                </div>
            </div>
        </div>

        @include('user.assessment.analysis-workload')
        @include('user.assessment.analysis-review-trends')
        @include('user.assessment.analysis-profile')
    </div>
    </div>
</div>
@endsection
