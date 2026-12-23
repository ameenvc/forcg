@extends('layouts.backend')
@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page vendor-analysis-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => 'Vendor analysis', 'vendorEmbeddedHeader' => true])
<div class="admin-home vendor-page-body">
    @include('shared.forms.analysis-toolbar')
    <div class="admin-home-metrics">
        @foreach(['Active vendors' => array_sum($approval), 'Under review' => $approval['Under review'] ?? 0, 'Awaiting approval' => $approval['Awaiting approval'] ?? 0, 'Overdue evaluations' => $evaluation['Overdue'] ?? 0] as $label => $number)
            <div class="admin-home-metric"><span>{{ $label }}</span><strong>{{ number_format($number) }}</strong></div>
        @endforeach
    </div>
    <div class="row">
        @foreach(['Approval stages' => $approval, 'Evaluation status' => $evaluation, 'Vendor types' => $types] as $heading => $values)
            <section class="col-lg-4 mb-3">
                <div class="admin-home-panel h-100">
                    <div class="admin-home-panel-heading"><h2>{{ $heading }}</h2></div>
                    @forelse($values as $label => $number)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between"><span>{{ $label }}</span><strong>{{ number_format($number) }}</strong></div>
                            <meter class="w-100" min="0" max="{{ max(1, array_sum($values)) }}" value="{{ $number }}" aria-label="{{ $label }}"></meter>
                        </div>
                    @empty
                        <p class="mb-0">No active vendors to report.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
</div>
</div>
@endsection
