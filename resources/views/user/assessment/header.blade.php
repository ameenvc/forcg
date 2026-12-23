@push('assessment-head')
@include('shared.forms.quick-view-assets')
@include('shared.forms.notice-assets')
@once
<link rel="stylesheet" href="{{ asset('css/risk-forms.css') }}">
<link rel="stylesheet" href="{{ asset('css/risk-header-actions.css') }}">
<link rel="stylesheet" href="{{ asset('css/module-tables.css') }}?v={{ filemtime(public_path('css/module-tables.css')) }}">
<link rel="stylesheet" href="{{ asset('css/assessment-workspace.css') }}?v={{ filemtime(public_path('css/assessment-workspace.css')) }}">
<script defer src="{{ asset('js/assessment-preview.js') }}?v={{ filemtime(public_path('js/assessment-preview.js')) }}"></script>
<script defer src="{{ asset('js/assessment-hazard-picker.js') }}?v={{ filemtime(public_path('js/assessment-hazard-picker.js')) }}"></script>
<script defer src="{{ versionedCache('js/assessment-register-search.js') }}"></script>
@endonce
@endpush
@php
    $assessmentIsAspect = $assessmentModule === 'Environmental Aspects';
    $assessmentBase = $assessmentIsAspect ? 'user/enviaspects' : 'user/ohsrisk';
    $assessmentRegister = url($assessmentBase.($assessmentIsAspect ? '/all' : '/masterlist'));
    if (!isset($assessmentTabs)) {
        $isGrouped = ($assessmentActive ?? '') === 'grouped';
        $assessmentTabs = [
            ['register', 'list', 'Assessments', $isGrouped ? request()->fullUrlWithQuery(['layout' => null]) : $assessmentRegister],
            ['items', 'clipboard', $assessmentIsAspect ? 'All aspects' : 'All risks', $assessmentRegister.'?items=1'],
            ['work', 'clipboard', 'My work', $assessmentRegister.'?work=1'],
            ['departments', 'users', 'Departments', url($assessmentBase.'/folder')],
            ['analysis', 'chart', 'Analysis', url($assessmentBase.'/analysis')],
        ];
        $assessmentUser = Auth::user();
        $showArchive = Gate::allows('delete-all') || Gate::allows($assessmentIsAspect ? 'delete-enviaspect' : 'delete-health')
            || (!$assessmentIsAspect && $assessmentUser && DB::table('hses')->where('email', $assessmentUser->email)->exists());
        if ($showArchive) {
            $assessmentTabs[] = ['archive', 'layers', 'Archive', $assessmentRegister.'?archived=1'];
        }
        $assessmentTabs[] = ['grouped', 'layers', 'Grouped view', $isGrouped ? request()->fullUrl() : $assessmentRegister.'?layout=grouped'];
    }
    $assessmentActive = $assessmentActive ?? (request()->is($assessmentBase.'/analysis') ? 'analysis'
        : (request()->is($assessmentBase.'/folder', $assessmentBase.'/folder/*') ? 'departments' : 'register'));
@endphp
@if($assessmentRecordHeader ?? false)
    @include('user.assessment.record-header')
    @include('shared.forms.submission-errors')
@else
<div class="assessment-heading risk-form-page">
    <header class="rf-page-header">
        @if(!empty($assessmentBack))
            @include('shared.forms.back-link', [
                'backLinkUrl' => $assessmentBack,
                'backLinkLabel' => $assessmentBackLabel ?? 'Back to assessments',
                'backLinkClass' => 'assessment-heading-back',
            ])
        @endif
        <div class="rf-page-heading">
            <div class="rf-title-group">
                <span class="rf-header-icon" aria-hidden="true">
                    @include('user.audit.shared.icon', ['auditIcon' => $assessmentIcon])
                </span>
                <div>
                    @include('shared.forms.module-label', ['moduleName' => $assessmentModule])
                    <h1>{{ $assessmentTitle }}</h1>
                    @if(!empty($assessmentContext))<p>{{ $assessmentContext }}</p>@endif
                </div>
            </div>
            @if(isset($assessmentOverviewExports))
                @include('user.assessment.analysis-export-menu', ['exportFilters' => $assessmentOverviewExports])
            @endif
            @if(!empty($assessmentCreate))
                <div class="assessment-heading-actions">
                    <a class="btn btn-primary risk-header-button" href="{{ $assessmentCreate }}">
                        @include('user.audit.shared.icon', ['auditIcon' => 'plus'])
                        Add {{ $assessmentIsAspect ? 'environmental' : 'risk' }} assessment
                    </a>
                </div>
            @endif
        </div>
        @include('user.assessment.section-navigation')
    </header>
    @include('shared.forms.submission-errors')
</div>
@endif
