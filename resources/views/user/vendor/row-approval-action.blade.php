@if($workflow->allows($vendor, 'review'))
    <a class="btn btn-sm btn-outline-primary vendor-row-workflow" href="{{ route('vendor.reviewvendor', $vendor->id) }}" aria-label="Review vendor {{ $vendor->vendor_name }}">Review</a>
@elseif($workflow->allows($vendor, 'approve'))
    <a class="btn btn-sm btn-outline-primary vendor-row-workflow" href="{{ route('vendor.approvevendor', $vendor->id) }}" aria-label="Open approval for {{ $vendor->vendor_name }}">Approve</a>
@endif
