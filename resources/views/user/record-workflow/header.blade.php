@include('shared.forms.section-navigation-assets')

@php
    $operationalModule = config('record_workflow.modules.'.$recordModule);
    $complaints = $recordModule === 'complaint';
    $opportunities = $recordModule === 'opportunity';
    $moduleTitle = $operationalModule[0] ?? ($opportunities ? 'Opportunity Management' : ($complaints ? 'Customer Complaint Handling' : 'Corrective Action'));
    $opportunityRegister = $opportunities && View::hasSection('record-workflow-register');
    $showOperationalTools = $operationalModule && View::hasSection('record-workflow-register');
    $riskStyleRegister = $opportunityRegister || $showOperationalTools || View::hasSection('record-workflow-analysis');
    $moduleIcon = $operationalModule[1] ?? ($opportunities ? 'fa-lightbulb' : ($complaints ? 'fa-comments' : 'fa-clipboard-check'));
@endphp
@if($riskStyleRegister)
    <link rel="stylesheet" href="{{ versionedCache('css/risk-register.css') }}">
@endif
<header class="{{ $riskStyleRegister ? 'opportunity-register-header' : 'rf-page-header' }} record-workflow-header{{ $operationalModule ? ' operational-workflow-header' : '' }}">
    @if($riskStyleRegister)
        <div class="register-header cgbod-form cgbod-form-header risk-page-banner register-header-compact">
            @include('user.record-workflow.register-banner-title', [
                'bannerModule' => $moduleTitle,
                'bannerIcon' => $moduleIcon,
                'bannerTitle' => trim(View::yieldContent('record-workflow-title')),
            ])
            @yield('exportadd')
        </div>
    @else
        <div class="rf-page-heading">
            <div class="rf-title-group">
                <span class="rf-header-icon" aria-hidden="true"><i class="fa {{ $moduleIcon }}"></i></span>
                <div>
                    @include('shared.forms.module-label', ['moduleName' => $moduleTitle])
                    <h1>@yield('record-workflow-title')</h1>
                </div>
            </div>
            @hasSection('exportadd')
                <div class="record-workflow-header-actions">@yield('exportadd')</div>
            @endif
        </div>
    @endif
    <nav class="register-navigation module-section-navigation record-workflow-navigation" aria-label="{{ $moduleTitle }}" data-module-navigation="{{ $recordModule }}">
        @if($operationalModule)
        @foreach($operationalModule[2] as [$path, $label, $icon])
            @if($icon === 'list' && View::hasSection('record-workflow-register-navigation'))
                @yield('record-workflow-register-navigation')
            @else
                <a href="{{ url($path) }}" @if(request()->is($path, $path.'/*')) aria-current="page" @endif>
                    @include('user.audit.shared.icon', ['auditIcon' => $icon]) {{ $label }}
                </a>
            @endif
        @endforeach
    @else
        @include('user.record-workflow.navigation-links')
    @endif
        @if($opportunityRegister)
            <button type="button" data-toggle="modal" data-target="#opportunity-register-guide" aria-haspopup="dialog">
                <i class="fa fa-info-circle mr-1" aria-hidden="true"></i> Learn module
            </button>
        @elseif($showOperationalTools)
            <button type="button" data-toggle="modal" data-target="#operational-register-guide" aria-haspopup="dialog">
                <i class="fa fa-info-circle mr-1" aria-hidden="true"></i> Learn module
            </button>
        @endif
    </nav>
    @yield('record-workflow-subnavigation')
</header>
@if($opportunityRegister)
    @include('user.opportunity._register-guide')
@endif
@if($showOperationalTools)
    @include('user.record-workflow.operational-register-tools')
@endif
@if($showOperationalTools || View::hasSection('record-workflow-ai'))
    @include('user.record-workflow.register-ai')
@endif
<div class="record-workflow-notices" data-record-workflow-notices></div>
