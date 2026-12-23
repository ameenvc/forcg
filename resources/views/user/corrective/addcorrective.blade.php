@extends('layouts.multiselect')
@section('css_multiselect')
<style>
    .width-33 {
        width: 33% !important;
    }

    .width-49 {
        width: 49% !important;
    }

    .swal-modal {
        width: 600px !important;
    }

    .breadcrumb>li+li:before {
        display: none !important;
    }

    .breadcrumb {
        font-size: 15px;
        padding: 0.75rem 1.25rem;
        background: #F6F7F9;
        border-bottom-right-radius: 0;
        border-bottom-left-radius: 0;
    }

    .risk-span-class {
        display: block;
        font-weight: bold;
        height: calc(1.5em + 0.75rem + 2px);
        padding: 0.375rem 0.75rem;
        font-size: 13px;
    }

    .high-rank {
        background: #F8D7D6;
        color: #E93A2D;
    }

    .moderate-rank {
        background: #FDF3D1;
        color: #F5C342;
    }

    .other-rank {
        background: #E5F0DB;
        color: #4EAD5B;
    }

    .border-3 {
        border-width: 3px !important;
    }

    .font-15{
        font-size:12px !important;
    }

</style>
@endsection
@section('record-workflow-module', 'corrective')
@section('record-workflow-title', 'Add corrective action')
@section('record-workflow-record', 'true')
@section('content')
@include('user.record-workflow.intake-fields-assets')
<script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
@include('shared.forms.field-feedback')
<!-- Page Content -->
<div class="content">
    <!-- Horizontal -->
    <div class="block block-rounded record-intake-card">
        <div class="block-content block-content-full">
            <div class="row">
                <div class="col-lg-12">
                    <!-- Form Horizontal - Default Style -->
                    <form class="risk-module-form record-intake" data-record-intake data-record-intake-fields data-scope-divisions="{{ route('admin.departmentDivisions.getDivisions', ':id') }}" data-scope-subdivisions="{{ route('admin.departmentDivisions.getAreasOfADivision', ':id') }}" data-record-draft="{{ url('user/module-drafts/corrective/new') }}" action="{{url('/user/corrective/insert')}}" enctype="multipart/form-data" data-inline-validation novalidate method="POST" files="true">
                        @include('shared.forms.validation-summary')
                        {{-- <form class="mb-5" action="{{url('/user/corrective/insert')}}" enctype="multipart/form-data" method="POST" files="true"> --}}

                        {{csrf_field()}}
                        <input type="hidden" name="posted" value="{{Auth::user()->email}}">
                        <input type="hidden" name="postedby" value="{{Auth::user()->employeeid}}">


                        @include('sweet::alert')


                        @if(Session::has('msg'))
                            <div class="alert alert-success flash-message alert-dismissible">
                                <a class="close" data-dismiss="alert">×</a>
                                {!!Session::get('msg')!!}
                            </div>
                        @endif
                        @include('shared.forms.submission-errors')
                        <section data-record-stage class="record-intake-panel" aria-labelledby="record-intake-stage-01">
                            @include('user.record-workflow.intake-panel-heading', ['stageNumber' => '01', 'stageTitle' => 'Record the issue', 'stageDescription' => 'Identify the issue, where it arose, and attach supporting evidence.'])
                        <section class="record-intake-group" data-record-field-group aria-label="Issue details">
                            <h3 class="record-intake-subheading">Issue details</h3>
                            <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="raised" style="font-size:13px;">Raised by</label>
                                <div class="col-sm-12">
                                    <input type="riskname" class="form-control" id="name" style="font-size:13px;" name="name" value="{{Auth::user()->name}}" readonly="">
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="title" style="font-size:13px;">Title <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="title" aria-describedby="record-help-title" style="font-size:13px;" name="title" placeholder="Enter title.." value="{{ old('title', $vendorFollowUp['title'] ?? '') }}" required>
                                    <small class="record-intake-hint" id="record-help-title">Use a short title that identifies the issue.</small>
                                </div>
                            </div>
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" for="observation" style="font-size:13px;">Observation<span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <textarea type="text" class="form-control" style="font-size:13px;" id="observation" aria-describedby="record-help-observation" name="observation" placeholder="Enter observation" required>{{ old('observation', $vendorFollowUp['observation'] ?? '') }}</textarea>
                                    <small class="record-intake-hint" id="record-help-observation">Describe what happened, where it was found, and the requirement affected.</small>
                                </div>
                            </div>
                            </div>
                        </section>
                        <section class="record-intake-group" data-record-field-group aria-label="Classification">
                            <h3 class="record-intake-subheading">Classification</h3>
                            <div class="row">
                            <div id="category-div" class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="category">Category <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <select class="js-select2 form-control" name="category" id="category" required="true" style="font-size:13px;" placeholder="Choose Category" onchange="showSource($(this).val())">
                                        <option value="" selected disabled>Please select the category name</option></br>
                                        @if(count($categories)>0)
                                        @foreach($categories as $cat)
                                        @if($cat->categoryname != "Internal Audit")
                                        <option value="{{$cat->id}}" {{ intval(old('category', $vendorFollowUp['category'] ?? null)) === $cat->id ? 'selected' : '' }}> {{$cat->categoryname}}</option></br>
                                        @endif
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="type" style="font-size:13px;">Type <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <select data-choice-cards data-configured-type-cards class="form-control" name="type" id="type" data-required-choice required="true" style="font-size:13px;" placeholder="Choose Type">
                                        <option value="" disabled @if(old('type') === null) selected @endif>Choose Type</option>
                                        @if(count($type)>0)
                                        @foreach($type as $typ)
                                        @include('user.corrective._type-option', ['typeOption' => $typ, 'selectedType' => old('type')])
                                        @endforeach
                                        @endif
                                    </select>
                                    @error('type')
                                        <p class="text-danger mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="form-group d-none col-sm-6" id="source_field">
                                <label class="col-sm-12 col-form-label" for="source" style="font-size:13px;">Source</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="source" style="font-size:13px;" name="source" value="{{ old('source') }}">
                                </div>
                            </div>
                            <div class="form-group d-none col-sm-6" id="detection_stage_field">
                                <label class="col-sm-12 col-form-label" for="detectionStage" style="font-size:13px;">{{$detectionStageLabel ? $detectionStageLabel->name : 'Detection Stage'}} <span class="text-danger">{{in_array(Auth::user()->email,$issue_reviewers) ? '*' : '' }}</span></label>
                                <div class="col-sm-12">
                                    <select class="form-control js-select2" name="detectionStage" id="detectionStage" style="font-size:13px;width:100%;" data-placeholder="Select where detected">
                                        <option></option>
                                        @if(count($detectionStages)>0)
                                            @foreach($detectionStages as $stage)
                                            <option value="{{$stage->id}}" style="font-size:13px;">{{$stage->name}}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            </div>
                        </section>
                        <section class="record-intake-group" data-record-field-group aria-label="Correction scope">
                            <h3 class="record-intake-subheading">Correction scope</h3>
                            <div class="row">
                            <div class="form-group col-sm-6" id="department_div">
                                <label class="col-sm-12 col-form-label" for="department" style="font-size:13px;">Correction department<span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <select class="js-select2 form-control" name="department" id="department" data-required-choice style="font-size:13px;" required="true" placeholder="Choose a Department">
                                        <option value="0" selected="" disabled style="font-size:13px;">Choose a Department</option>
                                        @if(count($departments)>0)
                                        @foreach($departments as $dep)
                                        <option value="{{$dep->id}}" style="font-size:13px;" {{ intval(old('department')) === $dep->id ? 'selected' : '' }}> {{$dep->departmentname}}</option></br>
                                        @endforeach
                                        @endif
                                    </select>
                                    <small class="record-intake-hint">Choose the department responsible for correcting the issue. Assign the correction owner in the next step.</small>
                                </div>
                            </div>
                            <div class="form-group d-none col-sm-6" id="division">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="division_select">Division</label>
                                <div class="col-sm-12">
                                    <select class="form-control js-select2" id="division_select" name="division" data-previous-value="{{ old('division') }}" style="width:100%;font-size: 13px;" placeholder="Division">
                                        <option value="">Choose division</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group d-none col-sm-6" id="area">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="area_select">Subdivision</label>
                                <div class="col-sm-12" id="action_number" name="action">
                                    <select class="form-control js-select2" id="area_select" name="area" data-previous-value="{{ old('area') }}" style="width:100%;font-size: 13px;" placeholder="Sub Division">
                                        <option value="">Choose subdivision</option>
                                    </select>
                                </div>
                            </div>
                            </div>
                        </section>
                        <section class="record-intake-group" data-record-field-group aria-label="Previous occurrences">
                            <h3 class="record-intake-subheading">Previous occurrences</h3>
                            <div class="row">
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" id="ncr-question-label" style="font-size:13px;">Has this nonconformity occurred before?</label>
                                <div class="col-sm-12" role="group" aria-labelledby="ncr-question-label">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" id="ncr_yes" name="ncr_question" value="yes" data-record-review-label="Previous occurrence" {{ old('ncr_question') === 'yes' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="ncr_yes" style="font-size:13px;">Yes</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" id="ncr_no" name="ncr_question" value="no" data-record-review-label="Previous occurrence" {{ old('ncr_question') !== 'yes' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="ncr_no" style="font-size:13px;">No</label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group d-none col-sm-6" id="no_of_occurrence_div">
                                <label class="col-sm-12 col-form-label" for="no_of_occurrence" style="font-size:13px;">Previous occurrences</label>
                                <div class="col-sm-12">
                                    <input type="number" min="1" placeholder="Enter Previous occurrences" class="form-control" id="no_of_occurrence" style="font-size:13px;" name="no_of_occurrence" value="{{ old('no_of_occurrence') }}">
                                </div>
                            </div>
                            <div class="form-group d-none col-sm-6" id="previous_ncr_reference_div">
                                <label class="col-sm-12 col-form-label" for="previous_ncr_reference" style="font-size:13px;">Previous NCR reference</label>
                                <div class="col-sm-12">
                                    <select class="form-control" name="previous_ncr_reference" id="previous_ncr_reference" style="font-size:13px;width:100%;">
                                        <option></option>
                                    </select>
                                </div>
                                <div class="col-sm-12 mt-2 d-none" id="otherNcrReferenceDiv">
                                    <input type="text" class="form-control" id="other_ncr" style="font-size:13px;" name="other_ncr" placeholder="Enter Previous NCR reference">
                                </div>
                            </div>
                            </div>
                        </section>
                        <section class="record-intake-group" data-record-field-group aria-label="Impact and evidence">
                            <h3 class="record-intake-subheading">Impact and evidence</h3>
                            <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="financial_loss" style="font-size:13px;">Financial Loss</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="financial_loss" style="font-size:13px;" name="financial_loss" value="{{ old('financial_loss')}}" maxlength="32" aria-describedby="financial_loss-currency" {{!in_array(Auth::user()->email, $issue_reviewers) ? 'readonly' : ''}}>
                                    <small class="record-intake-hint" id="financial_loss-currency">Include the currency, for example SAR 500.</small>
                                    <span id="error_financial_loss" style="color:red; font-size: 12px; margin-left:10px;"></span>
                                </div>

                            </div>
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="potential_cost_savings" style="font-size:13px;">Potential Cost Savings</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="potential_cost_savings" style="font-size:13px;" name="potential_cost_savings" value="{{ old('potential_cost_savings')}}" maxlength="32" aria-describedby="potential_cost_savings-currency" {{!in_array(Auth::user()->email, $issue_reviewers) ? 'readonly' : ''}}>
                                    <small class="record-intake-hint" id="potential_cost_savings-currency">Include the currency, for example SAR 500.</small>
                                    <span id="error_potential_cost_savings" style="color:red; font-size: 12px; margin-left:10px;"></span>
                                </div>
                            </div>
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" for="issue_file" style="font-size:13px;">Supporting files</label>
                                <div class="col-sm-12">
                                    <input type="file" class="form-control" id="issue_file" style="font-size:13px;" name="issue_file[]" multiple aria-describedby="record-help-files" data-record-review-empty="No files attached">
                                    <small id="record-help-files" class="record-intake-hint">Optional. Attach files that support this record.</small>
                                    <ul class="record-intake-files" data-record-intake-files hidden aria-label="Selected supporting files"></ul>
                                </div>
                            </div>
                            </div>
                        </section>

                        </section>
                        <section data-record-stage class="record-intake-panel" aria-labelledby="record-intake-stage-02">
                            @include('user.record-workflow.intake-panel-heading', ['stageNumber' => '02', 'stageTitle' => 'Assign follow-up', 'stageDescription' => 'Set the due date and identify who should handle the correction or investigation.'])
                        <section class="record-intake-group" data-record-field-group aria-label="Correction and ownership">
                            <h3 class="record-intake-subheading">Correction and ownership</h3>
                            <div class="row">
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" for="agreedaction" style="font-size:13px;">Recommended action</label>
                                <div class="col-sm-12">
                                    <textarea type="text" class="form-control" id="agreedaction" aria-describedby="record-help-agreedaction" style="font-size:13px;" name="agreedaction" placeholder="Enter recommended action">{{ old('agreedaction') }}</textarea>
                                    <small class="record-intake-hint" id="record-help-agreedaction">Describe any immediate correction or containment and the next action you recommend.</small>
                                </div>
                            </div>
@if(in_array(Auth::user()->email, $issue_reviewers))
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="responsibility" style="font-size:13px;">Correction owner <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <select data-people-select class="form-control js-select2" name="responsibility[]" id="responsibility" data-required-choice style="font-size:13px;width:100%;" required data-placeholder="Choose responsible people" multiple>
                                        <option value="0" disabled style="font-size:13px;">Choose Responsibility</option>
                                        @if(count($user)> 0 )
                                        @foreach($user as $use)
                                        <option value="{{$use->email}}" style="font-size:13px;" {{ old('responsibility') && in_array($use->email, old('responsibility')) ? 'selected' : '' }}> {{ $use->name }}</option><br>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
@endif
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="date" style="font-size:13px;">Correction due date <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <input type="date" class="form-control" style="font-size:13px;" id="date" data-required-choice aria-describedby="record-help-date" name="correction_target_date" required value="{{ old('correction_target_date')}}" data-record-intake-date data-record-review-field>
                                    <small class="record-intake-hint" id="record-help-date">Choose the target date for completing the correction.</small>
                                </div>
                            </div>
                            </div>
                        </section>
@if(in_array(Auth::user()->email, $issue_reviewers))
                        <section class="record-intake-group" data-record-field-group aria-label="Notifications">
                            <h3 class="record-intake-subheading">Notifications</h3>
                            <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="frequency" style="font-size:13px;">Email reminders</label>
                                <div class="col-sm-12">
                                    <select data-email-reminder-choices class="form-control" id="frequency" name="frequency[]" style="font-size:13px;width:100%;" data-placeholder="Choose reminder intervals" multiple>
                                        <option value="Monthly" style="font-size:13px;" {{ old('frequency') && in_array('Monthly', old('frequency')) ? 'selected' : '' }}>Every month</option><br>
                                        <option value="Weekly" style="font-size:13px;" {{ old('frequency') && in_array('Weekly', old('frequency')) ? 'selected' : '' }}>Every week</option><br>
                                        <option value="2 Days Before" style="font-size:13px;" {{ old('frequency') && in_array('2 Days Before', old('frequency')) ? 'selected' : '' }}>2 days before the due date</option><br>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="example-select2-multiple" style="font-size:13px;">Notification recipients</label>
                                <div class="col-sm-12">
                                    <select data-people-select class="js-select2 form-control" id="example-select2-multiple" name="notification[]" style="font-size:13px;width:100%;" data-placeholder="Choose people" multiple>
                                        @if(count($user)> 0 )
                                        @foreach($user as $use)
                                        <option value="{{$use->email}}" style="font-size:13px;" {{ old('notification') && in_array($use->email, old('notification')) ? 'selected' : '' }}> {{ $use->name }}</option><br>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            </div>
                        </section>
                        <section class="record-intake-group" data-record-field-group aria-label="Investigation">
                            <h3 class="record-intake-subheading">Investigation</h3>
                            <div class="row">
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" for="seperate" style="font-size: 13px;">
                                    <div class="custom-control custom-switch custom-control-success mb-1 mt-2">
                                        Assign a separate team for root cause analysis and corrective action &nbsp;&nbsp;
                                        <input type="checkbox" name="seperate" id="seperate_checkbox" class="custom-control-input" onchange="handleEvent()" {{ old('seperate') ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="seperate_checkbox"></label>
                                    </div>
                                </label>

                            </div>
                            <div class="form-group d-none col-sm-6" id="lead_block">
                                <label class="col-sm-12 col-form-label" for="lead" style="font-size:13px;">Investigation lead <span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <select data-people-select class="js-select2 form-select" name="lead" id="lead" style="font-size:13px;width:100% !important;" data-placeholder="Choose Team leader">
                                        <option></option>
                                        @if(count($user)> 0 )
                                        @foreach($user as $use)
                                        <option value="{{$use->id}}" style="font-size:13px;" {{ intval(old('lead')) === $use->id ? 'selected' : '' }}>{{ $use->name }}</option><br>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <div class="form-group d-none col-sm-6" id="investigation_block">
                                <label class="col-sm-12 col-form-label" for="investigation" style="font-size:13px;">Investigation team</label>
                                <div class="col-sm-12">
                                    <select data-people-select class="js-select2 form-control" name="investigation[]" id="investigation" style="font-size:13px;width:100% !important;" data-placeholder="Choose Investigation Team" multiple>
                                        @if(count($user)> 0 )
                                        @foreach($user as $use)
                                        <option value="{{$use->id}}" style="font-size:13px;" {{ old('investigation') && in_array($use->id, old('investigation')) ? 'selected' : '' }}>{{ $use->name }}</option><br>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <div class="form-group d-none col-sm-6" id="target_date_block">
                                <label class="col-sm-12 col-form-label" for="investigation_date" style="font-size:13px;">Investigation due date <span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <input type="date" class="form-control" style="font-size:13px;" id="investigation_date" name="investigation_date" value="{{ old('investigation_date')}}" data-record-intake-date data-record-review-field>
                                </div>
                            </div>
                            </div>
                        </section>
@endif

                        </section>
                        @include('user.record-workflow.intake-review')
                        <div class="row" data-record-submit-area>
                            <div class="form-group col-sm-12 text-right">
                                <button type="submit" class="btn btn-primary" style="font-size:13px;">Submit corrective action</button>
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
<!-- Apps Modal -->
<!-- Opens from the modal toggle button in the header -->
<div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="block block-rounded block-themed block-transparent mb-0">
                <div class="block-header bg-primary-dark">
                    <h3 class="block-title">Options</h3>
                    <div class="block-options">
                        <button type="button" class="btn-block-option" data-dismiss="modal" aria-label="Close">
                            <i class="si si-close"></i>
                        </button>
                    </div>
                </div>
                <div class="block-content block-content-full">
                    <div class="row gutters-tiny">
                        <div class="col-6">
                            <!-- Products -->
                            <a class="block block-rounded block-link-shadow bg-body" href="/user/corrective/corrissues">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="far fa-list-alt fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Register
                                    </p>
                                </div>
                            </a>
                            <!-- END Products -->
                        </div>
                        <div class="col-6">
                            <!-- Sales -->
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/corrective/closedissue">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="fas fa-check-square fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Closed Issues
                                    </p>
                                </div>
                            </a>
                            <!-- END Sales -->
                        </div>
                        <div class="col-6">
                            <!-- Sales -->
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/corrective/openissue">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="fas fa-clone fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        My Open Issues
                                    </p>
                                </div>
                            </a>
                            <!-- END Sales -->
                        </div>
                        <div class="col-6">

                            <a class="block block-rounded block-link-shadow bg-body mb-0" href='/user/corrective/analysis' style="margin-top:6px">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Analysis
                                    </p>
                                </div>
                            </a>
                            <!-- END Sales -->
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>


</script>
<!-- END Apps Modal -->
@php
    $isReviewer = in_array(Auth::user()->email,$issue_reviewers);
@endphp
<!-- Below include file contains validation logic for financial loss and potential cost saving -->
@include('user.corrective.common.financialLossAndPotentialCostSavingValidation')

<script src="{{ asset( 'js/oneui.core.min.js')}}"></script>
<script src="{{ asset( 'js/oneui.app.min.js')}}"></script>
<script src="{{ asset( 'js/plugins/select2/js/select2.full.min.js')}}"></script>
<script src="{{versionedCache('js/corrective/add_corrective.js')}}"></script>
<script>
    jQuery(function() {
        One.helpers(['flatpickr', 'colorpicker', 'maxlength', 'select2', 'masked-inputs', 'rangeslider']);
    });

</script>
<script>
    $(document).ready(function () {
        setTimeout(function () {
            $('.flash-message').fadeOut('slow', function () {
                $(this).remove();
            });
        }, 5000); // 5000 ms = 5 seconds
    });
</script>
<script type="text/javascript">
    $(document).ready(function() {
        $('#sel_not').select2({});
        $('#sel').select2({});
        $('#page-header-user-dropdown').click(function(event) {
            var dropdownEle = $('div.dropdown-menu[aria-labelledby="page-header-user-dropdown"]');
            dropdownEle.toggleClass('show');
            event.stopPropagation(); // Prevent the event from bubbling up to the body
        });

        // Click event on body to hide the dropdown
        $('body').click(function() {
            var dropdownEle = $('div.dropdown-menu[aria-labelledby="page-header-user-dropdown"]');
            if (dropdownEle.hasClass('show')) {
                dropdownEle.removeClass('show');
            }
        });
    });
</script>
<script>
    let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');


    let categoryLookup = 0;
    $(function () {
        const category = $('#category').val();
        if (category && category !== '0') showSource(category, true);
    });

    function showSource(id, restore = false) {
        const lookup = ++categoryLookup;
        $.ajax({
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            method: 'GET',
            url: window.location.origin + `/user/corrective/get-product-ncr-fields/${id}`,
            success: function(response) {
                if (lookup !== categoryLookup) return;
                $('.productNcrFieldClass').remove();
                if(response.fields_exist){
                    $('#source_field').after(response.fields);
                    const vendorId = @json(old('vendor_name', $vendorFollowUp['vendor'] ?? null));
                    if (vendorId && restore) $('#vendor_name').val(String(vendorId));
                    $('.dropdown-ncr-field').select2();
                }
            }
            , error: function(err) {
                console.log(err);
            }
        });

        let the_url = "{{ route('user.corrective.enableSource', ':id')}}";
        the_url = the_url.replace(':id', id);

        let source_selector = $('#source_field');
        let detection_selector = $('#detection_stage_field');
        source_selector.addClass('d-none');
        detection_selector.addClass('d-none');
        $('#source').val(restore ? @json(old('source', '')) : '');
        $('#detectionStage').val(restore ? @json(old('detectionStage', '')) : '').prop('required', false).trigger('change');
        $.ajax({
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN
            }
            , method: 'get'
            , url: the_url
            , success: function(response) {
                if (lookup !== categoryLookup) return;
                let source_enabled = response.data;
                if (source_enabled) {
                    source_selector.removeClass('d-none');
                } else {
                    source_selector.addClass('d-none');
                }
                if(response.enable_detection_stage){
                    detection_selector.removeClass('d-none')
                    '{{$isReviewer}}'== true ? $('#detectionStage').prop('required',true) : $('#detectionStage').prop('required',false);
                }else{
                    detection_selector.addClass('d-none');
                    $('#detectionStage').prop('required',false)
                }

            }
            , error: function(err) {
                console.log(err);
            }
        });

    }
    $(handleEvent);

    function handleEvent() {
        let yes_checked = $('#seperate_checkbox').is(":checked");
        if (yes_checked) {
            $('#lead_block').removeClass('d-none');
            $('#investigation_block').removeClass('d-none');
            $('#target_date_block').removeClass('d-none');
            $('#investigation_date').prop('required',true);
            $('#lead').prop('required',true);
        } else {
            $('#lead_block').addClass('d-none');
            $('#investigation_block').addClass('d-none');
            $('#target_date_block').addClass('d-none');
            $('#investigation_date').prop('required',false);
            $('#lead').prop('required',false);
        }

    }

</script>
@endsection
