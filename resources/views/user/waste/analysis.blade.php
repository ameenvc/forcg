@extends('layouts.backend')

@section('content')
@include('shared.forms.field-feedback')
<link rel="stylesheet" href="{{ versionedCache('css/risk-pages.css') }}">

@php
    $metrics = [
        ['Transfer requests', $total_transfer_request_count],
        ['Awaiting department approval', $transfer_requests_under_review_count],
        ['Awaiting sales approval', $awaiting_sales_request_approval_count],
        ['Awaiting disposal approval', $awaiting_disposal_request_approval_count],
    ];
    $breakdowns = [
        ['Waste items by type', $waste_types, $data_type, 'No waste items by type to display.'],
        ['Transfer requests by year', $two_years_before, $data_year, 'No transfer requests in these years.'],
    ];
@endphp

<div class="content risk-module-page module-form-workspace module-workflow-page">
    @include('user.waste._workspace-header', ['wasteTitle' => 'Waste analysis', 'wasteSection' => 'analysis'])
    @include('shared.forms.analysis-toolbar')

    <dl class="row" aria-label="Transfer request summary">
        @foreach($metrics as [$label, $count])
            <div class="col-6 col-xl-3 mb-3">
                <div class="analysis-card h-100 mb-0">
                    <dt class="text-muted font-size-sm">{{ $label }}</dt>
                    <dd class="font-size-h3 font-w600 mb-0">{{ number_format($count) }}</dd>
                </div>
            </div>
        @endforeach
    </dl>

    <div class="analysis-overview">
        @foreach($breakdowns as [$title, $labels, $counts, $empty])
            <section class="analysis-card">
                <div class="analysis-card-heading">
                    <h2>{{ $title }}</h2>
                </div>
                @if(array_sum($counts))
                    @php($maxCount = max($counts))
                    <div class="analysis-breakdown">
                        @foreach($labels as $index => $label)
                            <div class="d-block">
                                <div class="d-flex justify-content-between">
                                    <span>{{ $label }}</span>
                                    <strong>{{ number_format($counts[$index]) }}</strong>
                                </div>
                                <progress class="w-100" max="{{ $maxCount }}" value="{{ $counts[$index] }}" aria-label="{{ $label }}"></progress>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted mb-0">{{ $empty }}</p>
                @endif
            </section>
        @endforeach
    </div>
</div>
@endsection
