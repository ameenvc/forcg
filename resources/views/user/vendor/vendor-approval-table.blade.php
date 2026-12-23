<div class="table-responsive">
        <table class="table table-vcenter risk-module-table mb-0">
            <thead>
                <tr>
                    <th scope="col">Vendor ID</th>
                    <th scope="col">Vendor name</th>
                    <th scope="col">Approval stage</th>
                    <th scope="col" class="vendor-approval-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vendors as $vendor)
                    @php($review = $workflow->approvalStatus($vendor) === 'under_review')
                    <tr>
                        <td>VEN{{ $vendor->id }}</td>
                        <td><a href="{{ route('vendor.detail', $vendor->id) }}">{{ $vendor->vendor_name }}</a></td>
                        <td>@include('shared.tables.workflow-status', [
                            'stageMayWrap' => false, 'workflowTone' => $review ? 'warning' : 'neutral',
                            'workflowStatus' => $review ? 'Vendor under review' : 'Awaiting vendor approval',
                        ])</td>
                        <td>
                            <div class="vendor-row-controls">
                                @include('user.vendor.row-approval-action')
                                @include('user.vendor.view-button')
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="text-center text-muted py-4" colspan="4">{{ array_filter($filters) ? 'No vendors match these filters.' : 'No vendors need your review or approval.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($vendors->hasPages())<div class="mt-3">{{ $vendors->links() }}</div>@endif
