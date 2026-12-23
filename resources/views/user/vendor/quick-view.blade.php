<section class="rq-section">
    <h3>Evaluation overview</h3>
    <dl class="rq-facts">
        <div><dt>Vendor ID</dt><dd>VEN{{ $vendor->id }}</dd></div>
        <div><dt>Status</dt><dd>@include('shared.tables.workflow-status', ['stageMayWrap' => false, 'workflowStatus' => $state['status'], 'workflowTone' => $state['tone']])</dd></div>
        <div><dt>Evaluation type</dt><dd>{{ $state['evaluation_type'] ?? '—' }}</dd></div>
        <div><dt>Next re-evaluation due</dt><dd>{{ \App\Helpers\SafetyDisplay::date($state['next_due']) }}</dd></div>
        @if($request = $state['request'])
            <div><dt>Roles submitted</dt><dd>{{ $request['submitted'] }}/{{ $request['required'] }}</dd></div>
            <div><dt>Cycle due date</dt><dd>{{ \App\Helpers\SafetyDisplay::date($request['due']) }}</dd></div>
        @endif
    </dl>
</section>
<section class="rq-section">
    <h3>Evaluator assignments</h3>
    <dl class="rq-facts">
        @foreach(['End user' => $vendor->endUser->name ?? null,
            'System and compliance' => $vendor->systemAndCompliance->name ?? null,
            'Supply chain representative' => $vendor->supplyChainRepresentative->name ?? null] as $label => $name)
            <div><dt>{{ $label }}</dt><dd>@if($name)<span class="rq-person">{{ $name }}</span>@else Not assigned @endif</dd></div>
        @endforeach
    </dl>
</section>
@include('user.vendor.workflow-stage-note')
<template data-vendor-context-actions>
    @if($workflow->allows($vendor, 'review'))
        <a class="btn rq-button btn-outline-primary" href="{{ route('vendor.reviewvendor', $vendor->id) }}">Review vendor</a>
    @elseif($workflow->allows($vendor, 'approve'))
        <a class="btn rq-button btn-outline-primary" href="{{ route('vendor.approvevendor', $vendor->id) }}">Approve vendor</a>
    @elseif(($request['label'] ?? '') === 'Awaiting approval' && (auth('admin')->check() || Gate::allows('approve-vendor')) && \Illuminate\Support\Facades\Schema::hasTable('vendor_cycle_decisions'))
        <a class="btn rq-button btn-outline-primary" href="{{ route('vendor.cycle.review', $request['cycle_id']) }}">Review submissions</a>
    @endif
</template>
