@extends('layouts.multiselect')
@section('record-workflow-module', 'opportunity')
@section('record-workflow-title', 'Add opportunity')
@section('record-workflow-record', 'true')
@section('content')
@include('user.record-workflow.intake-fields-assets')
<style>
    .breadcrumb>li+li:before {
        display: none !important;
    }
    .select2-results__options{
        font-size:12px !important;
    }
    .breadcrumb {
        font-size: 15px;
        padding: 0.75rem 1.25rem;
        background: #F6F7F9;
        border-bottom-right-radius: 0;
        border-bottom-left-radius: 0;
    }
</style>
<div class="content">
    <div class="block block-rounded record-intake-card">
        <div class="block-content block-content-full">
            <div class="row">
                <div class="col-lg-12">
                    <form class="risk-module-form record-intake" data-record-intake data-record-intake-fields data-scope-divisions="{{ route('admin.departmentDivisions.getDivisions', ':id') }}" data-scope-subdivisions="{{ route('admin.departmentDivisions.getAreasOfADivision', ':id') }}" data-record-draft="{{ url('user/module-drafts/opportunity/new') }}" action="{{url('/user/opportunity/submit')}}" enctype="multipart/form-data" method="POST" files="true" onsubmit="return validateChips()">
                        {{csrf_field()}}
                        @include('shared.forms.submission-errors')
                        @if(Session::has('msg'))
                            <div class="alert alert-primary">
                                <a class="close" data-dismiss="alert">×</a>
                                {!!Session::get('msg')!!}
                            </div>
                        @endif
                        <section data-record-stage class="record-intake-panel" aria-labelledby="record-intake-stage-01">
                            @include('user.record-workflow.intake-panel-heading', ['stageNumber' => '01', 'stageTitle' => 'Describe the opportunity', 'stageDescription' => 'Explain what could improve and select the department responsible for it.'])
                        <section class="record-intake-group" data-record-field-group aria-label="Opportunity details">
                            <h3 class="record-intake-subheading">Opportunity details</h3>
                            <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="reportedby">Reported By</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" id="reportedby" name="reportedby" value="{{Auth::user()->name}}" readonly>
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="opportunityname">Opportunity Name<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" id="opportunityname" name="opportunityname" data-record-title value="{{ old('opportunityname') }}" placeholder="Enter Opportunity Name" required>
                                </div>
                            </div>
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="oppdec">Opportunity Description<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <textarea type="text" class="form-control" style="font-size: 13px;" id="oppdec" name="oppdec" placeholder="Explain the improvement and who would benefit" required>{{ old('oppdec') }}</textarea>
                                </div>
                            </div>
                            </div>
                        </section>
                        <section class="record-intake-group" data-record-field-group aria-label="Classification">
                            <h3 class="record-intake-subheading">Classification</h3>
                            <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="ohs">Is this OHS related?<span class="text-danger">*</span></label>
                                <div class="custom-control custom-switch col-sm-12" style="padding-left: 14px !important;">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="ohs" value="1" id="opportunity-ohs-1" data-record-review-label="OHS related" {{ (string) old('ohs') === '1' ? 'checked' : '' }} required>
                                        <label class="form-check-label" for="opportunity-ohs-1" style="font-size: 13px;">Yes</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="ohs" value="2" id="opportunity-ohs-2" data-record-review-label="OHS related" {{ (string) old('ohs') === '2' ? 'checked' : '' }} required>
                                        <label class="form-check-label" for="opportunity-ohs-2" style="font-size: 13px;">No</label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="type">Type<span class="text-danger d-none" id="asterisk">*</span></label>
                                <div class="col-sm-12">
                                    <select data-choice-cards class="form-control" style="font-size: 13px;width:100%;" id="type" name="type[]" data-placeholder="Choose Type" aria-describedby="opportunity-type-help" multiple>
                                        @foreach($opptypes as $type)
                                        <option value="{{$type->id}}" {{ in_array($type->id, (array) old('type', [])) ? 'selected' : '' }}>{{$type->name}}</option>
                                        @endforeach
                                    </select>
                                    <small id="opportunity-type-help" class="record-intake-hint">Choose all applicable types. At least one is required for an occupational health and safety (OHS) opportunity.</small>
                                </div>
                            </div>
                            </div>
                        </section>
                        <section class="record-intake-group" data-record-field-group aria-label="Organizational scope">
                            <h3 class="record-intake-subheading">Organizational scope</h3>
                            <div class="row">
                            <div class="form-group col-sm-4">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="responsible_department">Responsible department<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <select class="form-control js-select2" style="font-size: 13px;width:100%;" id="responsible_department" name="responsible_department" required="true">
                                        <option value="" selected disabled>Choose a Department</option>
                                        @if(count($departments)> 0 )
                                        @foreach($departments as $value)
                                        <option value="{{$value->id}}"> {{ $value->departmentname }}</option></br>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <div class="form-group d-none col-sm-4" id="division">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="division_select">Division <span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <select class="form-control js-select2" id="division_select" name="division" data-previous-value="{{ old('division') }}" required="true" style="font-size: 13px;width:100%;" placeholder="Division">
                                        <option value="">Choose division</option>
                                    </select>

                                </div>
                            </div>
                            <div class="form-group d-none col-sm-4" id="area">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="area_select">Subdivision <span class="text-danger">*</span></label>
                                <div class="col-sm-12" id="action_number" name="action">
                                    <select class="form-control js-select2" id="area_select" name="area" data-previous-value="{{ old('area') }}" required="true" style="font-size: 13px;width:100%;" placeholder="Sub Division">
                                        <option value="">Choose subdivision</option>
                                    </select>
                                </div>
                            </div>
                            </div>
                        </section>

                        </section>
                        <section data-record-stage class="record-intake-panel" aria-labelledby="record-intake-stage-02">
                            @include('user.record-workflow.intake-panel-heading', ['stageNumber' => '02', 'stageTitle' => 'Plan and assign', 'stageDescription' => 'Describe the proposed action and expected benefit, then choose an owner, a due date, and reviewers.'])
                        <section class="record-intake-group" data-record-field-group aria-label="Action plan and ownership">
                            <h3 class="record-intake-subheading">Action plan and ownership</h3>
                            <div class="row">
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="action">Action plan<span class="text-danger">*</span></label>
                                <div class="col-sm-12" name="action">
                                    <textarea type="text" class="form-control" style="font-size: 13px;" id="action" name="action" placeholder="Describe the first action and how you will measure success" required>{{ old('action') }}</textarea>
                                </div>
                            </div>
                            <div class="form-group col-sm-6 mb-0">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="responsible_person">Responsible person<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <div class="form-group" style="color:#666666">
                                        <select data-people-select class="js-select2 form-select w-100" style="font-size: 13px;width:100%;" id="responsible_person" name="responsible_person" required="true">
                                            <option value="" selected disabled>Select Responsible Person</option>
                                            @if(count($users)> 0 )
                                            @foreach($users as $user)
                                            <option value="{{$user->id}}" {{ (string) old('responsible_person') === (string) $user->id ? 'selected' : '' }}> {{ $user->name }}</option></br>
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="date">Target date<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <input type="date" class="form-control" style="font-size: 13px;" id="date" name="targetdate" value="{{ old('targetdate') }}" required data-record-intake-date data-record-review-field>
                                </div>
                            </div>
                            </div>
                        </section>
                        <section class="record-intake-group" data-record-field-group aria-label="Expected impact">
                            <h3 class="record-intake-subheading">Expected impact</h3>
                            <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="likelihood">Likelihood<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <input type="hidden" name="likelihood" id="likelihood" aria-describedby="likelihood-help" value="{{ old('likelihood') }}" data-record-review-field data-record-review-required>
                                    @if(count($hml)> 0 )
                                    @foreach($hml as $value)
                                    @php
                                        $btn_class = '';
                                        if($value->name == 'High'){
                                            $btn_class = 'btn-outline-danger';
                                        }elseif($value->name == 'Moderate'){
                                            $btn_class = 'btn-outline-warning';
                                        }elseif($value->name == 'Low'){
                                            $btn_class = 'btn-outline-success';
                                        }
                                    @endphp
                                    <input type="button" class="btn btn-sm {{$btn_class}} likelihoodbtn" id="{{Str::slug($value->name,'_')}}" style="margin-right:2px;margin-bottom:10px;font-size:12px;" value="{{$value->name}}">
                                    @endforeach
                                    @endif
                                    <small id="likelihood-help" class="record-intake-hint">How likely is the proposed improvement to succeed?</small>
                                    <div id="likelihood-error" class="text-danger" style="display:none;font-size:12px;">Please select a likelihood.</div>
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="benefit">Benefit<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <input type="hidden" name="benefit" id="benefit" aria-describedby="benefit-help" value="{{ old('benefit') }}" data-record-review-field data-record-review-required>
                                    @if(count($hml)> 0 )
                                    @foreach($hml as $value)
                                    @php
                                        $btn_class = '';
                                        if($value->name == 'High'){
                                            $btn_class = 'btn-outline-danger';
                                        }elseif($value->name == 'Moderate'){
                                            $btn_class = 'btn-outline-warning';
                                        }elseif($value->name == 'Low'){
                                            $btn_class = 'btn-outline-success';
                                        }
                                    @endphp
                                    <input type="button" class="btn btn-sm {{$btn_class}} benefitbtn" id="{{Str::slug($value->name.'b','_')}}" style="margin-right:2px;margin-bottom:10px;font-size:12px;" value="{{$value->name}}">
                                    @endforeach
                                    @endif
                                    <small id="benefit-help" class="record-intake-hint">How much improvement would it deliver if successful?</small>
                                    <div id="benefit-error" class="text-danger" style="display:none;font-size:12px;">Please select a benefit.</div>
                                </div>
                            </div>
                            <div class="form-group col-12" data-record-positive-impact>
                                <p class="record-intake-hint mb-1">Multiply Likelihood by Benefit (Low = 1, Moderate = 2, High = 3). Scores of 1–2 are Low, 3–5 are Moderate, and 6–9 are High.</p>
                                <output aria-live="polite">Choose Likelihood and Benefit to see the result.</output>
                            </div>
                            </div>
                        </section>
                        <section class="record-intake-group" data-record-field-group aria-label="Approval and closure">
                            <h3 class="record-intake-subheading">Approval and closure</h3>
                            <div class="row">
                            <div class="form-group col-sm-6 mb-0">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="opportunityapprover_id">Opportunity Approver<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <div class="form-group" style="color:#666666">
                                        <select data-people-select class="js-select2 form-select w-100" style="font-size: 13px;width:100%;" id="opportunityapprover_id" name="opportunityapprover_id" required="true">
                                            <option value="" selected disabled>Select Approver</option>
                                            @forelse($opportunityapprovers as $opportunityapprover)
                                                    <option value="{{$opportunityapprover->id}}" {{ (string) old('opportunityapprover_id') === (string) $opportunityapprover->id ? 'selected' : '' }}> {{ $opportunityapprover->name }}</option></br>
                                                @empty
                                                    <option disabled>No approver configured</option>
                                                @endforelse
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group col-sm-6 mb-0">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="closurereviewer_id">Closure Reviewer<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <div class="form-group" style="color:#666666">
                                        <select data-people-select class="js-select2 form-select w-100" style="font-size: 13px;width:100%;" id="closurereviewer_id" name="closurereviewer_id" required="true">
                                            <option value="" selected disabled>Select Reviewer</option>
                                            @forelse($closurereviewers as $closurereviewer)
                                                    <option value="{{$closurereviewer->id}}" {{ (string) old('closurereviewer_id') === (string) $closurereviewer->id ? 'selected' : '' }}> {{ $closurereviewer->name }}</option></br>
                                                @empty
                                                    <option disabled>No closure reviewer configured</option>
                                                @endforelse
                                        </select>
                                    </div>
                                </div>
                            </div>
                            </div>
                        </section>
                        <section class="record-intake-group" data-record-field-group aria-label="Supporting evidence">
                            <h3 class="record-intake-subheading">Supporting evidence</h3>
                            <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;" for="opp_file">Supporting files</label>
                                <div class="col-sm-12">
                                    <input type="file" class="form-control" style="font-size:13px;" id="opp_file" name="opp_file[]" multiple aria-describedby="record-help-files" data-record-review-empty="No files attached">
                                    <small id="record-help-files" class="record-intake-hint">Optional. Attach files that support this record.</small>
                                    <ul class="record-intake-files" data-record-intake-files hidden aria-label="Selected supporting files"></ul>
                                </div>
                            </div>
                            </div>
                        </section>

                        </section>
                        <section data-record-stage class="record-intake-panel" aria-labelledby="record-intake-stage-03">
                            @include('user.record-workflow.intake-panel-heading', ['stageNumber' => '03', 'stageTitle' => 'Review', 'stageDescription' => 'Check the opportunity, proposed action, and assignments before submitting.'])
                            <div data-record-review></div>
                        </section>
                        <div data-record-submit-area class="text-right">
                            <button type="submit" class="btn btn-primary">Submit opportunity</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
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
                            <a class="block block-rounded block-link-shadow bg-body" href="{{ route('opportunity.oppindex') }}">
                                <div class="block-content text-center">
                                    <i class="far fa-list-alt fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Register
                                    </p>
                                </div>
                            </a>
                        </div>
                        <div class="col-6">
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/{{ route('opportunity.oppaccomplished') }}">
                                <div class="block-content text-center">
                                    <i class="fas fa-check-circle fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Accomplished
                                    </p>
                                </div>
                            </a>
                        </div>

                        <div class="col-6">
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href='{{ route('opportunity.oppanalysis') }}'>
                                <div class="block-content text-center">
                                    <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Analysis
                                    </p>
                                </div>
                            </a>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
<script src="{{ asset('js/opportunity/addopportunity_script.js')}}"></script>
<script>
    let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');

    $('input[name="ohs"]').on('change', function() {
        if ($(this).val() == 1) {
            $('#type').attr('required', true);
            $('#asterisk').removeClass('d-none');
        } else {
            $('#type').attr('required', false);
            $('#asterisk').addClass('d-none');
        }
    });
    $('input[name="ohs"]:checked').trigger('change');
    function validateChips() {
        if (!$('#likelihood').val()) {
            $('#likelihood-error').show();
            document.getElementById('likelihood').dispatchEvent(new Event('record-intake-reveal', {bubbles: true}));
            return false;
        }
        if (!$('#benefit').val()) {
            $('#benefit-error').show();
            document.getElementById('benefit').dispatchEvent(new Event('record-intake-reveal', {bubbles: true}));
            return false;
        }
        return true;
    }
    $('.likelihoodbtn').click(function(){
        var dval = $(this).val();
        $('#likelihood').val(dval);
        document.getElementById("likelihood").dispatchEvent(new Event("change", {bubbles: true}));
        $('#likelihood-error').hide();
        if(dval=="High"){
            $('#high').addClass('btn-alt-danger').css('background-color','#f4cccc').css('border','none');
            $('#moderate').removeClass('btn-alt-warning').css('background-color','').css('border','');
            $('#low').removeClass('btn-alt-success').css('background-color','').css('border','');
        }else if(dval=="Moderate"){
            $('#moderate').addClass('btn-alt-warning').css('background-color','#fce5cd').css('border','none');
            $('#high').removeClass('btn-alt-danger').css('background-color','').css('border','');
            $('#low').removeClass('btn-alt-success').css('background-color','').css('border','');
        }else if(dval=="Low"){
            $('#low').addClass('btn-alt-success').css('background-color','#b6d7a8').css('border','none');
            $('#high').removeClass('btn-alt-danger').css('background-color','').css('border','');
            $('#moderate').removeClass('btn-alt-warning').css('background-color','').css('border','');
        }
    });
    $('.benefitbtn').click(function(){
        var dval = $(this).val();
        $('#benefit').val(dval);
        document.getElementById("benefit").dispatchEvent(new Event("change", {bubbles: true}));
        $('#benefit-error').hide();
        if(dval=="High"){
            $('#highb').addClass('btn-alt-danger').css('background-color','#f4cccc').css('border','none');
            $('#moderateb').removeClass('btn-alt-warning').css('background-color','').css('border','');
            $('#lowb').removeClass('btn-alt-success').css('background-color','').css('border','');
        }else if(dval=="Moderate"){
            $('#moderateb').addClass('btn-alt-warning').css('background-color','#fce5cd').css('border','none');
            $('#highb').removeClass('btn-alt-danger').css('background-color','').css('border','');
            $('#lowb').removeClass('btn-alt-success').css('background-color','').css('border','');
        }else if(dval=="Low"){
            $('#lowb').addClass('btn-alt-success').css('background-color','#b6d7a8').css('border','none');
            $('#highb').removeClass('btn-alt-danger').css('background-color','').css('border','');
            $('#moderateb').removeClass('btn-alt-warning').css('background-color','').css('border','');
        }
    });
</script>
@endsection
