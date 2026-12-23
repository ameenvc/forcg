@extends('layouts.backend')
@section('content')
@include('shared.forms.risk-assets')
<div class="content risk-form-page risk-form-shell risk-module-page">
@include('shared.forms.risk-page-header', ['formBackUrl' => route('mitigations.index'), 'formBackLabel' => 'Mitigation actions', 'formTitle' => 'Review mitigation closure', 'formRecord' => $mitigation->risk])
@if($errors->any())<div class="alert alert-warning" role="alert"><strong>Check the closure review.</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="block block-rounded">
<div class="rf-detail-grid">
<section class="rf-detail-card rf-detail-wide">
<h2><i class="fa fa-tasks" aria-hidden="true"></i> {{ $mitigation->action_id }} · {{ $mitigation->action_name }}</h2>
<p>{{ strip_tags($mitigation->action_description ?? '') }}</p>
<dl><dt>Owner</dt><dd>{{ optional($mitigation->user)->name ?: 'Not assigned' }}</dd><dt>Department</dt><dd>{{ optional($mitigation->department)->departmentname ?: 'Not assigned' }}</dd><dt>Priority</dt><dd>{{ ucfirst($mitigation->priority_level) }}</dd><dt>Due date</dt><dd>{{ $mitigation->due_date ? date('d M Y', strtotime($mitigation->due_date)) : 'Not recorded' }}</dd><dt>Required resources</dt><dd>{{ $mitigation->resource_required ?: 'Not recorded' }}</dd><dt>Cost estimate</dt><dd>{{ $mitigation->cost_estimate ?? 'Not recorded' }}</dd></dl>
</section>
<section class="rf-detail-card rf-detail-wide">
<h2><i class="fa fa-paperclip" aria-hidden="true"></i> Implementation evidence</h2>
<div class="rf-detail-links">@forelse($mitigation->attachments as $attachment)<a href="{{ asset('storage/mitigation/' . rawurlencode($attachment->attachment)) }}"><i class="fa fa-download" aria-hidden="true"></i> {{ $attachment->attachment }}</a>@empty<p>No attachments provided. Verify the implementation evidence before closing.</p>@endforelse</div>
</section>
<section class="rf-detail-card rf-detail-wide risk-module-form">
<h2><i class="fa fa-check-circle" aria-hidden="true"></i> Review decision</h2>
<p>Close the action after reviewing its effect on each linked risk, or return it for further implementation.</p>
<div class="rf-decision-options">
<label><input type="radio" name="closure_review_action" id="closure_review_action_close" value="1"> Implementation complete — review risk reduction</label>
<label><input type="radio" name="closure_review_action" id="closure_review_action_not_fully_implement" value="2"> Further implementation required</label>
</div>
<div class="risk-form-actions"><a href="{{ route('mitigations.index') }}" class="btn btn-secondary">Cancel</a><button type="button" class="btn btn-primary btn-update" data-id="{{ $mitigation->id }}">Continue review <i class="fa fa-arrow-right" aria-hidden="true"></i></button></div>
</section>
</div>
</div>
@include('user.risks.mitigation._close_mitigation_form', ['risk' => $mitigation->risk])
@include('user.risks.mitigation._not_fully_implemented_form')
</div>

@include('shared.forms.risk-navigation-modal')
@endsection
@section('js_after')
<script type="text/javascript">
    $(function () {
        @if($errors->has('likelihoods') || $errors->has('impacts') || $errors->has('closure_review_notes'))
        $('#modal-close-mitigating-{{ $mitigation->id }}').modal('show');
        @endif
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        $('body').on('click', '.btn-update', function () {
            const action = $('input[name=closure_review_action]:checked').val();
            const mitigationId = $(this).attr('data-id');
            if (action === '1') {
                $(`#modal-close-mitigating-${mitigationId}`).modal('show');
            } else if (action === '2') {
                $(`#not-fully-implemented-${mitigationId}`).modal('show');
            } else {
                alert("Please choose action to update");
            }
        }).on('click', '.btn-update-not-fully-implemented-mitigation', function (e) {
            e.preventDefault();
            const url = $(this).attr('data-route');
            const progress = $('#target_process').val();
            const redirectPage = $(this).attr('data-redirect-route');
            const updateButton = $(this);

            if (progress) {
                $.ajax({
                    url,
                    type: 'POST',
                    data: {
                        progress,
                        is_send_mail: true
                    },
                    beforeSend: function () {
                        updateButton.html('<i class="fa fa-spinner fa-spin"></i> Update');
                    },
                    success: function (data) {
                        window.location.href = redirectPage;
                        updateButton.html('Update');
                    },
                    error: function () {
                        alert('Handle error');
                        updateButton.html('Update');
                    }
                })
            } else {
                alert('Please choose process for updating.')
            }
        }).on('click', '.add_resource_required', function (e) {
            e.preventDefault();
            const val = $(this).attr('data-value');
            $('#resource_required').val(val);
        });
    });
</script>
@endsection
