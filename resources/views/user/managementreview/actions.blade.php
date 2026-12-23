@extends('layouts.backend')

@section('content')
@component('user.managementreview.frame', ['reviewTitle' => 'Management Review Action Follow-up', 'reviewIcon' => 'fa-tasks'])
@component('shared.forms.analysis-toolbar', ['analysisToolbarText' => 'As of '.$today->format('d M Y')])
    <form method="get" action="{{ route('management.actions') }}">
        <label for="management-action-source">Source</label>
        <select class="form-control" id="management-action-source" name="source">
            <option value="all" {{ $source === 'all' ? 'selected' : '' }}>All sources</option>
            <option value="meeting" {{ $source === 'meeting' ? 'selected' : '' }}>Meeting follow-up</option>
            <option value="direct" {{ $source === 'direct' ? 'selected' : '' }}>Direct management actions</option>
        </select>
        <label for="management-action-year">Year</label>
        <select class="form-control" id="management-action-year" name="year">
            @foreach($years as $option)
                <option value="{{ $option }}" {{ $year === $option ? 'selected' : '' }}>{{ $option }}</option>
            @endforeach
        </select>
        <label for="management-action-status">View</label>
        <select class="form-control" id="management-action-status" name="status">
            <option value="">All follow-up</option>
            <option value="overdue" {{ $overdueOnly ? 'selected' : '' }}>Overdue only</option>
        </select>
        <label><input type="checkbox" name="carry" value="1" {{ $carry ? 'checked' : '' }}> Include open items and pending effectiveness checks from earlier years</label>
        <button class="btn btn-sm btn-outline-primary" type="submit">Apply</button>
    </form>
@endcomponent
@if(session('management_review_message'))
    <p class="alert alert-success" role="status">{{ session('management_review_message') }}</p>
@endif
<section class="management-review-card">
    <h2><i class="fa fa-tasks" aria-hidden="true"></i>{{ $source === 'direct' ? 'Direct management actions' : ($overdueOnly ? 'Overdue follow-up' : 'Follow-up actions') }} · {{ $year }}</h2>
    @if($source !== 'direct')
        @if($source === 'all')<h3>Meeting and corrective follow-up</h3>@endif
        @if($overdueOnly && !$actions['rows'])
            <p class="management-review-empty">No overdue meeting follow-up matches this view.</p>
        @else
            @include('user.managementreview.brief-actions', ['showActionCounts' => !$overdueOnly])
        @endif
    @endif
    @if($source !== 'meeting')
        @if($source === 'all')<h3 class="mt-3">Direct management follow-up</h3>@endif
        @include('user.managementreview.direct-actions')
    @endif
</section>
@endcomponent
@endsection
