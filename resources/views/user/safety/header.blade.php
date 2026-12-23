@include('shared.forms.task-dialog-assets')
@include('shared.theme.assets')
@include('shared.forms.notice-assets')
@include('shared.forms.section-navigation-assets')
@once
<link rel="stylesheet" href="{{ asset('css/risk-header-actions.css') }}">
<link rel="stylesheet" href="{{ asset('css/risk-forms.css') }}">
<link rel="stylesheet" href="{{ asset('css/cgbod-forms.css') }}">
<link rel="stylesheet" href="{{ asset('css/module-tables.css') }}">
<link rel="stylesheet" href="{{ asset('css/safety-workspace.css') }}?v={{ sha1_file(public_path('css/safety-workspace.css')) }}">
<script defer src="{{ asset('js/safety-workspace.js') }}?v={{ sha1_file(public_path('js/safety-workspace.js')) }}" data-safety-account="{{ auth()->id() }}" data-safety-guard="{{ Auth::guard('admin')->check() ? 'admin' : 'web' }}"></script>
@endonce
@php
    $moduleName = $safetyModule === 'hseobservation' ? 'HSE Observation' : 'Near Miss';
    $isRegister = in_array($safetyPage, ['index', 'openissue', 'closedissue'], true);
    $showSections = $isRegister || $safetyPage === 'analysis';
    $analysisPermission = $safetyModule === 'hseobservation' ? 'hse-analysis-page' : 'nearmiss-analysis-page';
    $canSeeOverview = ($safetyOverview ?? false) || app(\App\Services\ModuleWorkflowAccess::class)->permission($analysisPermission);
@endphp
<header class="rf-page-header safety-header{{ ($safetyOverview ?? false) ? ' record-workflow-header' : '' }}">
    @unless($showSections || ($safetyPublic ?? false))
        @include('shared.forms.back-link', [
            'backLinkUrl' => route($safetyModule.'.index'),
            'backLinkLabel' => $safetyModule === 'hseobservation' ? 'Back to observation register' : 'Back to near miss register',
        ])
    @endunless
    <div class="rf-page-heading">
        <div class="rf-title-group">
            <span class="rf-header-icon" aria-hidden="true">@include('user.audit.shared.icon', ['auditIcon' => $safetyPage === 'analysis' ? 'chart' : ($safetyModule === 'hseobservation' ? 'clipboard' : 'shield')])</span>
            <div>
                @include('shared.forms.module-label', ['moduleName' => $moduleName])
                <h1>{{ $safetyTitle }}</h1>
            </div>
        </div>
        @if($isRegister)
            <div class="rf-header-actions">
                @if($safetyPage === 'openissue' && (request()->filled('queue') || request()->filled('department')))
                    <a class="btn btn-outline-primary risk-header-button" href="{{ route($safetyModule.'.openissue') }}">Show all my work</a>
                @elseif($safetyPage === 'index' && request()->filled('overview_scope'))
                    <a class="btn btn-outline-primary risk-header-button" href="{{ route($safetyModule.'.index') }}">Show all open records</a>
                @endif
                <a class="btn btn-primary risk-header-button" href="{{ route($safetyModule . '.addissue') }}">
                    @include('user.audit.shared.icon', ['auditIcon' => 'plus'])
                    {{ $safetyModule === 'hseobservation' ? 'Add observation' : 'Report near miss' }}
                </a>
            </div>
        @elseif($safetyPage === 'analysis' && ($safetyOverview ?? false))
            <div class="record-workflow-header-actions">
                @include('user.corrective.overview-toolbar')
            </div>
        @endif
    </div>
</header>
@if($isRegister)<p class="alert alert-warning" data-safety-export-notice hidden></p>@endif
@if($isRegister)
    <script src="{{ asset('js/risk-register-ai.js') }}?v={{ filemtime(public_path('js/risk-register-ai.js')) }}" defer></script>
    @include('shared.forms.quick-view-assets')
    <link rel="stylesheet" href="{{ asset('css/risk-register.css') }}?v={{ filemtime(public_path('css/risk-register.css')) }}">
@endif
@if($showSections)
<nav class="register-navigation module-section-navigation" aria-label="{{ $moduleName }} sections">
    @foreach(['analysis' => ['Overview', 'chart'], 'index' => ['Register', 'list'], 'openissue' => ['My open records', 'users'], 'closedissue' => ['Closed records', 'check']] as $page => [$label, $icon])
        @continue($page === 'analysis' && !$canSeeOverview)
        <a href="{{ route($safetyModule . '.' . $page) }}" @if($safetyPage === $page) aria-current="page" @endif>
            @include('user.audit.shared.icon', ['auditIcon' => $icon]) {{ $label }}
        </a>
    @endforeach
</nav>
@else
    @include('shared.forms.submission-errors')
    <script type="application/json" data-safety-errors>{!! json_encode(['messages' => $errors->getMessages(), 'old' => \Illuminate\Support\Arr::except(session()->getOldInput(), ['_token', '_method'])], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
