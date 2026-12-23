<div class="table-responsive">
    <table class="table table-vcenter risk-module-table mb-0">
        <thead><tr><th scope="col">Vendor</th><th scope="col">Cycle</th><th scope="col">Requested</th><th scope="col">Actions</th></tr></thead>
        <tbody>
            @forelse($cycles as $cycle)
                <tr>
                    <td><a href="{{ route('vendor.detail', $cycle->vendor_id) }}">{{ $cycle->vendor_name }}</a></td>
                    <td>{{ $cycle->id }}</td>
                    <td>{{ \App\Helpers\SafetyDisplay::date($cycle->requested_at) }}</td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('vendor.cycle.review', $cycle->id) }}">Review submissions</a></td>
                </tr>
            @empty
                <tr><td class="text-center text-muted py-4" colspan="4">No evaluations are awaiting your approval.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if($cycles->hasPages())<div class="mt-3">{{ $cycles->links() }}</div>@endif
