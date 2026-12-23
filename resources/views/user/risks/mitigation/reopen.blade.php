@extends('layouts.backend')
@section('content')
@include('shared.forms.risk-assets')

    <!-- Page Content -->
    <div class="content risk-form-page risk-form-shell risk-module-page">
@include('shared.forms.risk-page-header', ['formBackUrl' => route('mitigations.index'), 'formBackLabel' => 'Mitigation actions', 'formTitle' => 'Reopen mitigation action', 'formDescription' => 'Review responsibilities and dates before resuming this mitigation action.', 'formRecord' => $risk ?? null])
        <!-- Horizontal -->
        <div class="block block-rounded">

            <div class="block-content block-content-full">
                <div class="row">
                    <div class="col-lg-12">
                        <!-- Form Horizontal - Default Style -->
                        @if(Session::has('errmsg'))
                            <div class="alert alert-danger">
                                <a class="close" data-dismiss="alert">×</a>
                                {!!Session::get('errmsg')!!}
                            </div>
                        @endif
                        @if(Session::has('msg'))
                            <div class="alert alert-success">
                                <a class="close close-org" data-dismiss="alert">×</a>
                                {!!Session::get('msg')!!}
                            </div>
                        @endif
                        <form class="risk-module-form rf-legacy-workflow" action="{{ route('mitigations.update', $mitigation->id) }}"
                              method="POST"
                              enctype="multipart/form-data">
                            @csrf
                            @method('put')
                            <input type="hidden" name="risk_id" value="{{ $riskId }}">
                            <div class="modal-body m-body p-4 risk-action-grid">
                                <!-- Owner -->
                                <div class="form-group risk-action-field">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="owner">Owner <span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                        <select data-people-select class="form-control" id="owner" name="owner" required="true"
                                                style="font-size: 13px;">
                                            <option value="">Choose Owner</option>
                                            @if(isset($actionOwners))
                                                @foreach($actionOwners as $id => $name)
                                                    <option value="{{ $id }}"
                                                            {{ isset($mitigation) && $mitigation->user && $mitigation->user->id == $id ? 'selected' : '' }}>
                                                        {{ $name }}
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                <!-- Department -->
                                <div class="form-group risk-action-field">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="department_id">Department <span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                        <select class="form-control" id="department_id" name="department_id" required="true"
                                                style="font-size: 13px;">
                                            <option value="">Choose Department</option>
                                            @if(isset($departments))
                                                @foreach($departments as $department)
                                                    <option value="{{ $department->id }}"
                                                            {{ isset($mitigation) && $mitigation->department && $mitigation->department->id == $department->id ? 'selected' : '' }}>
                                                        {{ $department->departmentname }}
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                <!-- Action name -->
                                <div class="form-group risk-action-field">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="action_name">Action Name <span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="action_name" style="font-size: 13px;"
                                               readonly
                                               value="{{ isset($mitigation) ? $mitigation->action_name : '' }}"
                                               name="action_name" required>
                                    </div>
                                </div>
                                <!-- Action Description -->
                                <div class="form-group" style="display:inline-block;width:98.5%;">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="action_description">Action Description</label>
                                    <div class="col-sm-12">
                                    <textarea style="font-size: 13px;" readonly
                                      class="form-control" id="action_description"
                                      name="action_description">{{ isset($mitigation) ? $mitigation->action_description : '' }}</textarea>
                                    </div>
                                </div>
                                <!-- Priority Level -->
                                <div class="form-group risk-action-field">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="priority_level">Priority Level <span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                        <select class="form-control" id="priority_level" name="priority_level" required="true"
                                                style="font-size: 13px;">
                                            <option value="">Choose Priority Level</option>
                                            @foreach(config('constants.risk_management.mitigation.priorities') as $value => $name)
                                                <option value="{{ $value }}"
                                                        {{ isset($mitigation) && $mitigation->priority_level == $value ? 'selected' : '' }}>
                                                    {{ $name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <!-- Link other risks -->
                                <div class="form-group " style="display:inline-block;width:49%;">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="link_other_risk">Link other risks</label>
                                    <div class="col-sm-12">
                                        @if(isset($data))
                                            @if(isset($mitigation))
                                                @php
                                                    $linkOtherRisk = json_decode($mitigation->link_other_risk, true);
                                                    $linkOtherRiskIds = [];
                                                    if (is_array($linkOtherRisk)) {
                                                        $linkOtherRiskIds = array_keys($linkOtherRisk);
                                                    }
                                                @endphp
                                            @endif
                                            <select class="form-control js-select2" id="link_other_risk" name="link_other_risk[]"
                                                    style="font-size: 12px;" multiple>
                                                @foreach($deletedRisks as $riskItem)
                                                    <option value="{{ $riskItem->Rid }}"
                                                            {{ isset($mitigation) && in_array($riskItem->Rid, $linkOtherRiskIds) ? 'selected' : '' }}>
                                                        {{ $riskItem->riskname . ' - ' . $riskItem->grp_id }}
                                                    </option>
                                                @endforeach
                                                @foreach($data as $riskItem)
                                                    <option value="{{ $riskItem->Rid }}"
                                                            {{ $riskId == $riskItem->Rid ? 'selected' : '' }}
                                                            {{ isset($mitigation) && in_array($riskItem->Rid, $linkOtherRiskIds) ? 'selected' : '' }}>
                                                        {{ $riskItem->riskname . ' - ' . $riskItem->grp_id }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </div>
                                </div>
                                <!-- Due Date -->
                                <div class="form-group risk-action-field">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="due_date">Due Date <span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                        <input type="date" class="form-control"
                                               required="true"
                                               style="font-size:13px;" id="due_date" name="due_date"
                                               data-week-start="1" data-autoclose="true"
                                               value="{{ isset($mitigation) ? $mitigation->due_date : '' }}"
                                               data-today-highlight="true" data-date-format="dd/mm/yy" placeholder="dd/mm/yy">
                                    </div>
                                </div>
                                <!-- Status -->
                                <div class="form-group risk-action-field">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="process">Status <span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                        <select class="form-control" id="process" name="process" required="true"
                                                style="font-size: 13px;">
                                            <option value="">Choose Status</option>
                                            @foreach(config('constants.risk_management.mitigation.progresses') as $value => $name)
                                                <option value="{{ $value }}">
                                                    {{ $name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <!-- Resources Required -->
                                <div class="form-group risk-action-field">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="resource_required">Resources Required</label>
                                    <div class="col-sm-12">
                                        @foreach(config('constants.risk_management.mitigation.resources') as $value => $name)
                                            <button type="button" class="btn btn-sm btn-outline-primary add_resource_required {{ $loop->first ? 'ml-0' : '' }}"
                                                    data-value="{{ $name }}"
                                                    style="margin-right:4px;margin-left:10px;margin-bottom:10px;">
                                                {{ $name }}
                                            </button>
                                        @endforeach
                                        <input type="text" class="form-control" id="resource_required" name="resource_required"
                                               style="font-size: 13px;"
                                               value="{{ isset($mitigation) ? $mitigation->resource_required : '' }}">
                                    </div>
                                </div>
                                <!-- Cost Estimate -->
                                <div class="form-group risk-action-field">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="cost_estimate">Cost Estimate</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="cost_estimate" style="font-size: 13px;"
                                               value="{{ isset($mitigation) ? $mitigation->cost_estimate : '' }}"
                                               name="cost_estimate">
                                    </div>
                                </div>
                                <!-- Attachments -->
                                <div class="form-group risk-action-field">
                                    <button type="button"
                                            class="btn btn-secondary btn-small"
                                            style="font-size:13px;width: 250px;"
                                            data-toggle="modal"
                                            data-target="#viewModalAttachment{{ $mitigation->id }}">
                                        <strong>View Attachments</strong>
                                    </button>
                                    @include('user.risks.mitigation._mitigation_attachment')
                                </div>

                                <div class="risk-form-actions risk-action-wide">
                                    <a href="{{ route('mitigations.index') }}" class="btn btn-secondary">Cancel</a>
                                    <button type="submit" class="btn btn-primary">Save action</button>
                                </div>
                            </div>
                        </form>
                        <!-- END Form Horizontal - Default Style -->
                    </div>
                </div>
            </div>
        </div>
        <!-- END Horizontal -->

    </div>

@include('shared.forms.risk-navigation-modal')
@endsection
@section('js_after')
<script type="text/javascript">
    $(function () {
        document.querySelectorAll('.risk-module-form select.js-select2').forEach(function(field){
            if(window.riskRefreshChoice)window.riskRefreshChoice(field);
        });

        $('body').on('click', '.add_resource_required', function (e) {
            e.preventDefault();
            const val = $(this).attr('data-value');
            $('#resource_required').val(val);
        });
    });
</script>
    <!-- Page JS Plugins -->
    <script src="{{ asset('js/plugins/select2/js/select2.full.js') }}"></script>
@endsection
@section('css_before')
    <!-- Page JS Plugins CSS -->
    <link rel="stylesheet" href="{{ asset('js/plugins/select2/css/select2.min.css') }}">
@endsection
