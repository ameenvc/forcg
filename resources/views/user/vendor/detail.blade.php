@extends('layouts.backend')

@section('content')
<link rel="stylesheet" href="{{ asset('css/vendor-workspace.css') }}?v={{ filemtime(public_path('css/vendor-workspace.css')) }}">
<link rel="stylesheet" href="{{ asset('css/admin-home.css') }}?v={{ filemtime(public_path('css/admin-home.css')) }}">
<div class="content risk-module-page admin-home">
    <header class="admin-home-header">
        <div>
            @include('shared.forms.back-link', [
                'backLinkUrl' => route($vendor->is_deleted ? 'vendor.archived' : 'vendor.index', !$vendor->is_deleted && $workflow->approvalStatus($vendor) !== 'approved' ? ['approval' => 'pending'] : []),
                'backLinkLabel' => $vendor->is_deleted ? 'Back to archived vendors' : 'Back to vendor register',
            ])
            <p class="admin-home-eyebrow">Vendor Management · VEN{{ $vendor->id }}</p>
            <h1>{{ $vendor->vendor_name }}</h1>
            <p>@include('shared.tables.workflow-status', [
                'stageMayWrap' => false, 'workflowStatus' => $vendor->is_deleted ? 'Archived' : $state['status'],
                'workflowTone' => $vendor->is_deleted ? 'neutral' : $state['tone'],
            ])</p>
        </div>
        <div class="admin-user-tools">
            @include('user.vendor.workflow-next-action')
            @if($workflow->allows($vendor, 'edit'))<a class="btn btn-outline-primary" href="{{ url('/user/vendor/editvendor') }}?val={{ $vendor->id }}">Edit vendor</a>@endif
            @if(!$vendor->is_deleted && (auth('admin')->check() || Gate::any(['vendor-all-pages', 'enable-all'])) && \Illuminate\Support\Facades\Schema::hasTable('vendor_procurement_evidence'))
                <a class="btn btn-outline-primary" href="{{ route('vendor.procurement.scorecard', $vendor->id) }}">Supplier scorecard</a>
            @endif
        </div>
    </header>

    @include('user.vendor.workflow-stage-note')

    @if(session('msg'))<p class="alert alert-success" role="status">{{ session('msg') }}</p>@endif
    @if(auth('admin')->check() && !$vendor->is_deleted && \Illuminate\Support\Facades\Schema::hasColumn('vendor', 'vendor_account_number'))
        <section class="admin-home-panel mb-3">
            <div class="admin-home-panel-heading"><h2>Verified vendor identity</h2></div>
            @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
            <form data-vendor-fields method="post" action="{{ route('vendor.external-identity', $vendor->id) }}">
                @csrf
                <div class="form-row align-items-end">
                    <label class="col-md-4">Vendor account number<input name="vendor_account_number" class="form-control" value="{{ old('vendor_account_number', $vendor->vendor_account_number) }}" maxlength="80" required></label>
                    <label class="col-md-4">Legal entity<input name="vendor_legal_entity" class="form-control" value="{{ old('vendor_legal_entity', $vendor->vendor_legal_entity) }}" maxlength="80" required></label>
                    <div class="col-md-auto mb-2"><button class="btn btn-outline-primary">Save identity</button></div>
                </div>
            </form>
        </section>
    @endif
    @if($vendor->prior_approval_reference || $vendor->trial_order_reference)
        <section class="admin-home-panel mb-3">
            <h2 class="h5">Intake evidence</h2>
            @if($vendor->prior_approval_reference)<p class="mb-2">Previous approval · {{ $vendor->prior_approval_reference }}</p>@endif
            @if($vendor->trial_order_reference)<p class="mb-0">Trial order · {{ $vendor->trial_order_reference }}</p>@endif
        </section>
    @endif
    <div class="admin-home-grid mb-3">
        <section class="admin-home-panel">
            <div class="admin-home-panel-heading"><h2>Company information</h2></div>
            <dl class="mb-0">
                @foreach(['Vendor type' => ucfirst(str_replace('_', ' ', $vendor->vendor_type ?? '')),
                    'Vendor group' => $vendor->vendor_group,
                    'Scope of supply' => $vendor->scope, 'Email address' => $vendor->email,
                    'Contact person' => $vendor->contact_name, 'Contact details' => $vendor->contact, 'Location' => $vendor->location,
                    'Country' => $vendor->country->country_name ?? null,
                    'Standards' => $vendor->standards->pluck('name')->implode(', ')] as $label => $value)
                    <dt>{{ $label }}</dt><dd style="white-space: pre-wrap">{{ filled($value) ? $value : '—' }}</dd>
                @endforeach
            </dl>
        </section>
        <section class="admin-home-panel">
            <div class="admin-home-panel-heading"><h2>Approval and responsibility</h2></div>
            <dl class="mb-0">
                @foreach(['Reviewed by' => $vendor->reviewedByUser->name ?? $vendor->reviewed_by,
                    'Approved by' => $vendor->approvedByUser->name ?? $vendor->approved_by,
                    'Approval date' => \App\Helpers\SafetyDisplay::date($vendor->approved_date),
                    'Next re-evaluation due' => \App\Helpers\SafetyDisplay::date($state['next_due']),
                    'End user' => $vendor->endUser->name ?? null,
                    'System and compliance' => $vendor->systemAndCompliance->name ?? null,
                    'Supply chain representative' => $vendor->supplyChainRepresentative->name ?? null] as $label => $value)
                    <dt>{{ $label }}</dt><dd>{{ filled($value) ? $value : '—' }}</dd>
                @endforeach
            </dl>
        </section>
    </div>

    @include('user.vendor.linked-correctives')

    @if($cycles->isNotEmpty())
        @include('user.vendor.evaluation-requests')
    @endif

    @include('user.vendor.completed-evaluations', ['showHistoryLink' => true])

    <section class="admin-home-panel">
        <div class="admin-home-panel-heading"><h2>Workflow activity</h2></div>
        @forelse($activity as $event)
            <p class="mb-2"><strong>{{ $event->name }}</strong> · {{ \App\Helpers\SafetyDisplay::date($event->date) }} {{ $event->time }}<br>{{ $event->activity }}</p>
        @empty
            <p class="mb-0">No workflow activity recorded here.</p>
        @endforelse
    </section>
</div>
@endsection
