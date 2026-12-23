@extends('layouts.backend')

@section('content')
<div class="content cgbod-form risk-register risk-module-page vendor-page">
    @include('user.vendor.workspace-header', ['vendorTitle' => 'Vendor automation', 'vendorEmbeddedHeader' => true])
    <div class="vendor-page-body admin-home">
        <section class="admin-home-panel mb-3">
            <h2 class="h5">Open alerts</h2>
            <p>Scheduled checks {{ config('vendor_automation.enabled') ? 'enabled' : 'disabled' }} · Automatic cycle starts {{ config('vendor_automation.enabled') && config('vendor_automation.auto_start') ? 'enabled' : 'disabled' }}</p>
            <div class="table-responsive">
                <table class="table risk-module-table">
                    <thead><tr><th scope="col">Category</th><th scope="col">Vendor</th><th scope="col">Review needed</th></tr></thead>
                    <tbody>
                        @forelse($alerts as $alert)
                            <tr><td>{{ $alert->kind }}</td><td>
                                @if($alert->vendor_id)
                                    <a href="{{ route('vendor.procurement.scorecard', $alert->vendor_id) }}">{{ $alert->vendor_name }} · VEN{{ $alert->vendor_id }}</a>
                                @else
                                    Procurement feed
                                @endif
                            </td><td>{{ $alert->message }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted">No open automation alerts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $alerts->links() }}
        </section>
        <section class="admin-home-panel">
            <h2 class="h5">Recent live feed runs</h2>
            <div class="table-responsive">
                <table class="table risk-module-table">
                    <thead><tr><th scope="col">Run time</th><th scope="col">Status</th><th scope="col">Rows</th><th scope="col">Details</th></tr></thead>
                    <tbody>
                        @forelse($feed as $run)
                            <tr><td>{{ $run->created_at }}</td><td>{{ ucfirst($run->state) }}</td><td>{{ $run->row_count }}</td><td>{{ $run->detail ?: '—' }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">No live feed runs recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection
