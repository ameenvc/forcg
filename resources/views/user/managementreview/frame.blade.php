@include('shared.forms.assets')
@once
<link rel="stylesheet" href="{{ versionedCache('css/risk-register.css') }}">
<link rel="stylesheet" href="{{ versionedCache('css/risk-tables.css') }}">
<script defer src="{{ versionedCache('js/management-review-tables.js') }}"></script>
<link rel="stylesheet" href="{{ versionedCache('css/corrective-analysis.css') }}">
<link rel="stylesheet" href="{{ versionedCache('css/management-review.css') }}">
@endonce
<div class="content risk-module-page management-review record-workflow risk-register">
    <div class="management-review-shell">
        <header class="register-header cgbod-form-header register-header-compact management-review-banner">
            @include('user.record-workflow.register-banner-title', [
                'bannerModule' => 'Management Review',
                'bannerIcon' => $reviewIcon,
                'bannerTitle' => $reviewTitle,
            ])
            <div class="management-review-tools d-print-none">
                @if(isset($reviewBack))
                    <a class="btn btn-sm btn-outline-primary" href="{{ $reviewBack }}"><i class="fa fa-arrow-left mr-1" aria-hidden="true"></i>Back to meetings</a>
                @endif
                @if($reviewSchedule ?? false)
                    <a class="btn btn-sm btn-primary" href="{{ route('management.addmanagementreview') }}"><i class="fa fa-plus mr-1" aria-hidden="true"></i>Schedule meeting</a>
                @endif
            </div>
        </header>
        <nav class="register-navigation management-review-nav d-print-none" aria-label="Management Review">
            @foreach([
                ['management.brief', 'Review brief', 'fa-clipboard-list'],
                ['management.meetings', 'Meetings and minutes', 'fa-calendar-alt'],
                ['management.agenda.reviews', 'My agenda reviews', 'fa-user-check'],
                ['management.actions', 'Action follow-up', 'fa-tasks'],
                ['management.champions', 'CG Champions', 'fa-award'],
                ['management.analysis', 'Analysis', 'fa-chart-bar'],
            ] as [$name, $label, $icon])
                @if(($name !== 'management.analysis' || ($management_analysis_auth ?? false) || ($enable_auth ?? false) || Auth::guard('admin')->check())
                    && ($name !== 'management.champions' || Auth::guard('admin')->check() || Gate::allows('management-review-meeting-controls')))
                    <a href="{{ route($name) }}" @if(request()->routeIs($name)) aria-current="page" @endif><i class="fa {{ $icon }}" aria-hidden="true"></i> {{ $label }}</a>
                @endif
            @endforeach
        </nav>
        <div class="management-review-body">{{ $slot }}</div>
    </div>
</div>
