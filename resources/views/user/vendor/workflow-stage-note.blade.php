@unless($vendor->is_deleted)
    @switch($workflow->approvalStatus($vendor))
        @case('under_review')
            <p class="alert alert-info">An authorized reviewer who did not add this vendor must review it before it can be approved. Evaluations become available after approval.</p>
            @break
        @case('awaiting_approval')
            <p class="alert alert-info">An authorized approver who did not add or review this vendor must approve it before an evaluation can be requested.</p>
            @break
        @case('changes_requested')
            <p class="alert alert-info">Update the vendor record and save it to submit it for review again.</p>
            @break
    @endswitch
@endunless
