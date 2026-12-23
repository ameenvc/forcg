@php
    $activeRequest = ($summary['label'] ?? '') === 'Awaiting evaluations';
    $canEvaluate = $workflow->approvalStatus($vendor) === 'approved';
    $showEvaluationReview = $canReviewEvaluation && ($summary['label'] ?? '') === 'Awaiting approval';
    $canEditVendor = $workflow->allows($vendor, 'edit');
    $canSeeScorecard = (auth('admin')->check() || Gate::any(['vendor-all-pages', 'enable-all'])) && \Illuminate\Support\Facades\Schema::hasTable('vendor_procurement_evidence');
@endphp
<div class="vendor-row-controls">
    @include('user.vendor.row-approval-action')
    @if($canEvaluate || $canEditVendor || $canArchive || $canSeeScorecard || $showEvaluationReview)
        <div class="btn-group">
            <button type="button" class="btn register-action-menu" data-toggle="dropdown" data-display="static" aria-haspopup="true" aria-expanded="false"
                    aria-label="Actions for {{ $vendor->vendor_name }}" id="vendor-actions-{{ $vendor->id }}"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button>
            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="vendor-actions-{{ $vendor->id }}">
                @if($showEvaluationReview)
                    <a class="dropdown-item" href="{{ route('vendor.cycle.review', $summary['cycle_id']) }}">Review submissions</a>
                @endif
                @if($canEvaluate)
                    @if($canRequestEvaluation && ($summary['label'] ?? '') !== 'Awaiting approval')
                        <button type="button" class="dropdown-item" data-vendor-request-id="{{ $vendor->id }}"
                                data-vendor-request-name="{{ $vendor->vendor_name }}" data-vendor-assignments="{{ json_encode($summary['assignments'] ?? []) }}" data-vendor-request-mode="{{ $activeRequest ? 'reassign' : 'request' }}">
                            {{ $activeRequest ? 'Manage evaluation request' : ($state['has_approved_evaluation'] ? 'Request re-evaluation' : 'Request initial evaluation') }}
                        </button>
                    @endif
                    <a href="{{ url('/user/vendor/history?val='.$vendor->id) }}" class="dropdown-item">Evaluation history</a>
                @endif
                @if($canSeeScorecard)
                    <a class="dropdown-item" href="{{ route('vendor.procurement.scorecard', $vendor->id) }}">Supplier scorecard</a>
                @endif
                @if($canEditVendor)<a href="{{ url('/user/vendor/editvendor?val='.$vendor->id) }}" class="dropdown-item"><i class="fa fa-edit mr-1" aria-hidden="true"></i> Edit</a>@endif
                @if($canArchive)
                    <form method="post" action="{{ route('vendor.manage-archive', $vendor->id) }}" data-vendor-archive-form>
                        @csrf
                        <input type="hidden" name="operation" value="archive">
                        <input type="hidden" name="reason" value="">
                        <button type="submit" class="dropdown-item text-danger"><i class="fa fa-archive mr-1" aria-hidden="true"></i> Archive</button>
                    </form>
                @endif
            </div>
        </div>
    @endif
    @include('user.vendor.view-button', ['quickView' => true])
</div>
