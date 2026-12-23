@extends('layouts.backend')

@section('content')
<link rel="stylesheet" href="{{ versionedCache('css/record-workflow.css') }}">
<div class="content safety-workspace record-workflow">
    @include('user.safety.header', [
        'safetyModule' => $module, 'safetyPage' => 'analysis',
        'safetyTitle' => $overviewName, 'safetyOverview' => true,
    ])
    <section class="record-analysis-card corrective-overview-surface">
        <p class="d-print-none" role="status" aria-live="polite" data-corrective-tools-status hidden></p>
        @include('exporting.browser-branding')
        <div class="d-none d-print-block"><h2>{{ $overviewName }}</h2><p>{{ $exportScope }}</p></div>
        @include('user.corrective.analysis-overview')
        @include('user.corrective.overview-tools')
        <script defer src="{{ asset('js/pptxgen.bundle.js') }}"></script>
        <script defer src="{{ versionedCache('js/corrective-overview-tools.js') }}"></script>
    </section>
</div>
@endsection
