@extends('layouts.multiselect')

@section('content')
    @include('shared.theme.assets')
    @include('shared.forms.quick-view-assets')
    <link rel="stylesheet" href="{{ asset('css/risk-forms.css') }}">
    <link rel="stylesheet" href="{{ asset('css/risk-register.css') }}?v={{ filemtime(public_path('css/risk-register.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/safety-workspace.css') }}?v={{ sha1_file(public_path('css/safety-workspace.css')) }}">
    <article class="content safety-workspace safety-detail-page risk-quick-view">
        <header class="rf-page-header safety-detail-header">
            @include('shared.forms.back-link', [
                'backLinkUrl' => route($safetyModule.'.index'),
                'backLinkLabel' => $safetyModule === 'hseobservation' ? 'Back to observation register' : 'Back to near miss register',
            ])
            <div class="risk-detail-eyebrow">{{ $safetyModule === 'hseobservation' ? 'HSE Observation' : 'Near Miss' }} · {{ $issue->register_reference }}</div>
            <h1>{{ $issue->title ?: $issue->register_reference }}</h1>
        </header>
        @include('user.record-workflow.record-actions', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->safety($issue, $safetyModule)])
        <div class="safety-detail-sections">
            @include('user.safety.detail-sections')
        </div>
    </article>
@endsection
