@once
<link rel="stylesheet" href="{{ asset('css/vendor-workspace.css') }}?v={{ filemtime(public_path('css/vendor-workspace.css')) }}">
<link rel="stylesheet" href="{{ asset('css/risk-register.css') }}?v={{ filemtime(public_path('css/risk-register.css')) }}">
<link rel="stylesheet" href="{{ asset('css/risk-header-actions.css') }}?v={{ filemtime(public_path('css/risk-header-actions.css')) }}">
<script defer src="{{ asset('js/vendor-row-menus.js') }}?v={{ filemtime(public_path('js/vendor-row-menus.js')) }}"></script>
@endonce
@include('shared.forms.section-navigation-assets')
@if(empty($vendorRegister))
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">
@endif
@if(empty($vendorRegister) && empty($vendorEmbeddedHeader))
<div class="content cgbod-form risk-register vendor-standalone-header">
@endif
<header class="register-header cgbod-form-header risk-page-banner register-header-compact">
    @include('user.record-workflow.register-banner-title', [
        'bannerModule' => 'Vendor management',
        'bannerIcon' => 'fa-truck',
        'bannerTitle' => $vendorTitle,
    ])
    @if(!empty($vendorRegister))
        <div class="d-flex flex-wrap align-items-center">
            @can('vendor-create-records')
                <a href="{{ route('vendor.register-import') }}" class="btn btn-outline-primary risk-header-button mr-2">
                    <i class="fa fa-file-import" aria-hidden="true"></i> Import vendors
                </a>
            <a href="{{ url('/user/vendor/addvendor') }}" class="btn btn-primary register-add risk-header-button">
                <i class="fa fa-plus" aria-hidden="true"></i> Add vendor
            </a>
            @endcan
        </div>
    @endif
</header>
@php
    $pendingVendorList = !empty($vendorRegister) && request('approval', 'approved') !== 'approved';
    $assignedEvaluationsPage = request()->routeIs('vendor.my-evaluations', 'vendor.cycle.show');
    $vendorApprovalsPage = request()->routeIs('vendor.approvals', 'vendor.reviewvendor', 'vendor.approvevendor');
    $evaluationApprovalsPage = request()->routeIs('vendor.cycle.approval-queue', 'vendor.cycle.review');
    $evaluationWorkspace = $assignedEvaluationsPage || $vendorApprovalsPage || $evaluationApprovalsPage;
@endphp
<nav class="register-navigation module-section-navigation" aria-label="Vendor module pages" data-module-navigation="vendor">
    <a href="{{ route('vendor.index') }}" @if(!empty($vendorRegister) && !$pendingVendorList) aria-current="page" @endif>@include('user.audit.shared.icon', ['auditIcon' => 'list']) Approved vendors</a>
    <a href="{{ route('vendor.index', ['approval' => 'pending']) }}" @if($pendingVendorList) aria-current="page" @endif>@include('user.audit.shared.icon', ['auditIcon' => 'check']) Vendors awaiting approval</a>
    <a href="{{ route('vendor.my-evaluations') }}" @if($evaluationWorkspace) aria-current="page" @endif>@include('user.audit.shared.icon', ['auditIcon' => 'clipboard']) My evaluations</a>
    @if(auth('admin')->check() || Gate::any(['vendor-analysis-page', 'enable-all']))
        <a href="{{ route('vendor.analysis') }}" @if(request()->routeIs('vendor.analysis')) aria-current="page" @endif>@include('user.audit.shared.icon', ['auditIcon' => 'chart']) Analysis</a>
    @endif
    @if(auth('admin')->check() && \Illuminate\Support\Facades\Schema::hasTable('vendor_procurement_evidence'))
        <a href="{{ route('vendor.procurement.import') }}" @if(request()->routeIs('vendor.procurement.import')) aria-current="page" @endif>Procurement data</a>
    @endif
    @if(\App\Http\Controllers\VendorAutomationController::canView() && \Illuminate\Support\Facades\Schema::hasTable('vendor_automation_alerts'))
        <a href="{{ route('vendor.automation.index') }}" @if(request()->routeIs('vendor.automation.index')) aria-current="page" @endif>Automation</a>
    @endif
</nav>
@if(empty($vendorRegister) && empty($vendorEmbeddedHeader))
</div>
@endif
