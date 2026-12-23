@if(!empty($evaluationActions[$vendor->id]))
    <a class="btn btn-primary" href="{{ route('vendor.my-evaluations') }}">My evaluations</a>
@endif
@if($workflow->allows($vendor, 'review'))
    <a class="btn btn-primary" href="{{ route('vendor.reviewvendor', $vendor->id) }}">Review vendor</a>
@elseif($workflow->allows($vendor, 'approve'))
    <a class="btn btn-primary" href="{{ route('vendor.approvevendor', $vendor->id) }}">Approve vendor</a>
@elseif(!$vendor->is_deleted && $workflow->approvalStatus($vendor) === 'approved' && $workflow->canRequestEvaluation())
    <a class="btn btn-outline-primary" href="{{ route('vendor.index', ['q' => 'VEN'.$vendor->id]) }}">Select vendor for evaluation</a>
@endif
