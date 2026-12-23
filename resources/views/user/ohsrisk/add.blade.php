@extends('layouts.multiselect')
@section('assessment-form-page', 'true')
@section('content')
@php($fromChangeRequest = isset($changeRequestAssessment))
<div class="content risk-module-page assessment-entry-workspace">
@include('user.assessment.header', [
    'assessmentModule' => 'Health & Safety Risk',
    'assessmentTitle' => 'Add risk assessment',
    'assessmentBack' => $fromChangeRequest ? route('user.context.changelogreg') : null,
    'assessmentBackLabel' => 'Back to change requests',
    'assessmentContext' => $fromChangeRequest ? 'Change request '.$changeRequestAssessment['reference'] : null,
    'assessmentIcon' => 'clipboard',
])
@include('user.assessment.hazard-picker')
<!-- Page Content -->
    <div class="assessment-entry-workspace-body">
        <!-- Horizontal -->
        <div class="block block-rounded">
            <div class="block-content block-content-full">
                <div class="row">
                    <div class="col-12">
                        <!-- Form Horizontal - Default Style -->
                        <?php $f=0; ?>


                        <form class="mb-5 risk-module-form assessment-entry-form" action="{{ $changeRequestAssessment['action'] ?? url('user/ohsrisk/submit') }}" method="post">
                            @if($fromChangeRequest)
                                <input type="hidden" name="context_id" value="{{ $changeRequestAssessment['id'] }}">
                                <input type="hidden" name="context_crid" value="{{ $changeRequestAssessment['reference'] }}">
                            @endif
                            @include('user.assessment.notices')
                            @include('user.assessment.entry-steps', ['entryEnvironmental' => false])
                            <div class="assessment-entry-activity-grid" data-entry-panel="details" aria-labelledby="assessment-details-title">
                            @include('shared.forms.section-heading', [
                                'number' => '01',
                                'headingId' => 'assessment-details-title',
                                'title' => 'Activity details',
                                'description' => 'Choose where the activity takes place and describe the work being assessed.',
                            ])
                            {{csrf_field()}}

                            <!-- <div class="col-lg-10"> -->

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="department">Department</label>
                                <div class="col-sm-12">
                                @if($fromChangeRequest)
                                    <select class="form-control" id="department" name="department" aria-describedby="assessment-help-department">
                                        <option value="{{ $changeRequestAssessment['department_id'] }}">{{ $changeRequestAssessment['department'] }}</option>
                                    </select>
                                @else
                                    @if($type == 'divisional' || $type == 'subdivisional')
                                    <select class="form-control" id="department" name="department" aria-describedby="assessment-help-department" style="font-size: 13px;" data-placeholder="Choose a Department" onchange="chooseDivision($(this).val())">
                                        @else
                                        <select class="form-control" id="department" name="department" aria-describedby="assessment-help-department" style="font-size: 13px;" data-placeholder="Choose a Department" onchange="chooseLocation($(this).val())">
                                            @endif
                                            <option value="">Choose Department</option>
                                            @if(count($departments)> 0 )
                                            @foreach($departments as $value)
                                            <option value="{{$value->id }}"> {{ $value->departmentname }}</option><br>
                                            @endforeach
                                            @endif
                                        </select>
                                @endif
                                        <small class="assessment-field-hint" id="assessment-help-department">{{ $fromChangeRequest ? 'Department linked to the change request.' : 'Choose the department responsible for the activity.' }}</small>
                                </div>
                            </div>
                            @if($type == 'divisional' || $type == 'subdivisional')
                            <div class="form-group d-none" style="width:49%;" id="division">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="division_select">Division</label>
                                <div class="col-sm-12">
                                    <select class="form-control" id="division_select" name="division_select" style="width: 100%;font-size: 13px;" data-placeholder="Choose Division" onchange="showLocation($(this).val())">
                                        <option value="0">Choose Division</option><br>
                                    </select>
                                </div>
                            </div>
                            @endif
                            @if($type == 'subdivisional')
                            <div class="form-group d-none" style="width:49%;" id="area">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="area_select">Area</label>
                                <div class="col-sm-12">
                                    <select class="form-control" id="area_select" name="area_select" style="width: 100%;font-size: 13px;" data-placeholder="Choose Area">
                                        <option value="0">Choose Area</option><br>
                                    </select>
                                </div>
                            </div>
                            @endif

                            @include('user.assessment.risk-type-options', ['selectedRiskType' => old('type', 'Hazard Based Risk')])
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="team" style="font-size: 13px;">Time</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="date_created" name="date_created" readonly="" value="<?php echo Carbon\Carbon::now()->toDateTimeString()?>" style="font-size: 13px;">
                                </div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="activity" style="font-size: 13px;">Activity</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="activity" name="activity" aria-describedby="assessment-help-activity" placeholder="Enter activity" style="font-size: 13px;">
                                    <small class="assessment-field-hint" id="assessment-help-activity">Describe the work or process being assessed.</small>
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="legal" style="font-size: 13px;">Related Legal Requirement</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="legal" name="legal" aria-describedby="assessment-help-legal" placeholder="Enter Related Legal Requirement" style="font-size: 13px;">
                                    <small class="assessment-field-hint" id="assessment-help-legal">Enter the applicable requirement or reference, if known.</small>
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="location" style="font-size: 13px;">Location</label>
                                <div class="col-sm-12">
                                    @if($fromChangeRequest)
                                        <input type="text" class="form-control" id="location" name="location" aria-describedby="assessment-help-location" placeholder="Enter location" value="{{ old('location') }}" required>
                                    @else
                                        <select class="form-control" id="location" name="location" aria-describedby="assessment-help-location" style="width: 100%;font-size: 13px;" data-placeholder="Choose Location">
                                        <option value="">Choose Location</option><br>
                                        @foreach($locations as $location)
                                        <option value="{{ $location->id }}">{{ $location->name }}</option><br>
                                        @endforeach
                                    </select>
                                    @endif
                                    <small class="assessment-field-hint" id="assessment-help-location">Specify where the activity takes place.</small>
                                </div>

                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="team" style="font-size: 13px;">Risk Assessment Team</label>
                                <div class="col-sm-12">
                                    {{-- <input type="text" class="form-control" id="team" name="team" placeholder="Enter Risk Assessment Team" style="font-size: 13px;"> --}}
                                    @if($fromChangeRequest)
                                        <input type="text" class="form-control" id="team" name="team" aria-describedby="assessment-help-team" placeholder="Enter assessment team" value="{{ old('team') }}" required>
                                    @else
                                        <select data-people-select class="js-select2 form-control" name="team[]" aria-describedby="assessment-help-team" id="team" data-placeholder="Select assessment team" style="font-size: 13px;" multiple required>
                                        @foreach($employees as $e)
                                        <option value="{{$e->id}}">{{$e->emp_name}}</option>
                                        @endforeach
                                    </select>
                                    @endif
                                    <small class="assessment-field-hint" id="assessment-help-team">Select the people who helped assess the activity.</small>

                                </div>
                            </div>

                            @unless($fromChangeRequest)
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="owner" style="font-size: 13px;">Risk Owner</label>
                                <div class="col-sm-12">
                                    <select data-people-select class="js-select2 form-control" name="owner[]" aria-describedby="assessment-help-owner" id="owner" data-placeholder="Select risk owners" style="font-size: 13px;" multiple required>
                                        @foreach($users as $u)
                                        <option value="{{$u->id}}">{{$u->name}}</option>
                                        @endforeach
                                    </select>
                                    <small class="assessment-field-hint" id="assessment-help-owner">Select the people accountable for managing the risks.</small>

                                </div>
                            </div>


                            <br>



                            @endunless
                            <!-- </div> -->

                            </div>
                            <div class="col-lg-15" data-entry-panel="items" aria-labelledby="assessment-items-title">
                                @include('shared.forms.section-heading', [
                                    'number' => '02',
                                    'headingId' => 'assessment-items-title',
                                    'title' => 'Hazards and risks',
                                    'description' => 'Describe the task and who could be harmed, then rate the current risk and expected risk after proposed controls.',
                                ])
                                @include('user.assessment.entry-tools', ['entryEnvironmental' => false])
                                <table class="assessment-form-matrix table table-responsive table-bordered table-striped table-vcenter " id="dynamicTable" style="width:120%;">
                                    <thead style="background-color:#FFFFFF">
                                        <tr>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:13px;">{{ config('assessment_fields.labels.R_NR_EM') }}</th>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:13px;">{{ config('assessment_fields.labels.hazards') }}</th>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:13px;">{{ config('assessment_fields.labels.affect') }}</th>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:13px;">{{ config('assessment_fields.labels.control') }}</th>
                                            <th colspan='2' style="text-transform:capitalize;font-size:13px;"><label>Current risk with existing controls</label></th>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:13px;">{{ config('assessment_fields.labels.additional') }}</th>
                                            <th colspan='2' style="text-transform:capitalize;font-size:13px;"><label>Expected residual risk after proposed controls</label></th>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:13px;">{{ config('assessment_fields.labels.monitor') }}</th>
                                        </tr>
                                        <tr>
                                            <th style="font-size:13px;">{{ config('assessment_fields.labels.OrS') }}</th>
                                            <th style="font-size:13px;">{{ config('assessment_fields.labels.OrL') }}</th>
                                            <th style="font-size:13px;">{{ config('assessment_fields.labels.RS') }}</th>
                                            <th style="font-size:13px;">{{ config('assessment_fields.labels.RL') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><select name="doc[0][R_NR_EM]" class="form-control" style="font-size:13px">
                                                    <option value="Routine">R-Routine</option>
                                                    <option value="Non Routine">NR-Non Routine</option>
                                                    <option value="Emergency">EM-Emergency</option>
                                                </select>
                                            </td>
                                            <td><textarea type="text" rows="3" name="doc[0][hazards]" class="form-control" style="font-size:13px"></textarea></td>
                                            <td><textarea type="text" rows="3" name="doc[0][affect]" class="form-control" style="font-size:13px"></textarea></td>
                                            <td><textarea type="text" rows="3" name="doc[0][control]" class="form-control" style="font-size:13px;width:210px;"></textarea></td>
                                            <td><select name="doc[0][OrS]" class="form-control" style="width:56px;font-size:13px">
                                                    <option value="1">1</option>
                                                    <option value="2">2</option>
                                                    <option value="3">3</option>
                                                    <option value="4">4</option>
                                                </select>
                                            </td>

                                            <td><select name="doc[0][OrL]" class="form-control" style="width:56px;font-size:13px">
                                                    <option value="1">1</option>
                                                    <option value="2">2</option>
                                                    <option value="3">3</option>
                                                    <option value="4">4</option>
                                                </select>
                                            </td>
                                            <td><textarea type="text" rows="3" name="doc[0][additional]" class="form-control" style="font-size:13px"></textarea></td>
                                            <td><select name="doc[0][RS]" class="form-control" style="width:56px;font-size:13px">
                                                    <option value="1">1</option>
                                                    <option value="2">2</option>
                                                    <option value="3">3</option>
                                                    <option value="4">4</option>
                                                </select>
                                            </td>
                                            <td><select name="doc[0][RL]" class="form-control" style="width:56px;font-size:13px">
                                                    <option value="1">1</option>
                                                    <option value="2">2</option>
                                                    <option value="3">3</option>
                                                    <option value="4">4</option>
                                                </select>
                                            </td>
                                            <td><textarea rows="2" name="doc[0][monitor]" class="form-control" style="font-size:13px" ></textarea></td>
                                            <input type="hidden" name="postedby" value="{{Auth::user()->employeeid}}">

                                            <td><button type="button" name="add" id="add" class="btn btn-sm btn-light" data-toggle="tooltip" title="Add more">
                                                    <i class="fa fa-fw fa-plus"></i>
                                                </button>
                                            </td>

                                        </tr>

                                    </tbody>
                                </table>
                                @include('user.assessment.control-review')
                            </div>
@include('user.assessment.entry-review', ['entryEnvironmental' => false])
                            @include('user.assessment.entry-navigation', ['entryModule' => 'ohsrisk', 'entryDraftKey' => $fromChangeRequest ? 'change-request-'.$changeRequestAssessment['id'] : 'new'])
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- END Horizontal -->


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

                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/ohsrisk/folder">
                                        <div class="block-content text-center">
                                            <i class="fa fa-2x fa-clipboard-list text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                                Register
                                            </p>
                                        </div>
                                    </a>

                                </div>
                                <!-- <div class="col-6">

                                        <a class="block block-rounded block-link-shadow bg-body mb-2" href="/user/ohsrisk/masterlist">
                                            <div class="block-content text-center">
                                                <i class="fa fa-2x fa-id-card-alt text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                Master List
                                                </p>
                                            </div>
                                        </a>

                                    </div> -->
                                <div class="col-6">
                                    <!-- Payments -->
                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/ohsrisk/analysis">
                                        <div class="block-content text-center">
                                            <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                                Analysis
                                            </p>
                                        </div>
                                    </a>
                                    <!-- END Payments -->
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- END Apps Modal -->
    </div>
    <!-- END Page Container -->

    <!-- Apps Modal -->



</div>
<script src="{{asset('js/oneui.core.min.js')}}"></script>
<script src="{{asset('js/oneui.app.min.js')}}"></script>
<script src="{{asset('js/plugins/select2/js/select2.full.min.js')}}"></script>
<script>
    // jQuery(function() {
    //     One.helpers(['flatpickr', 'colorpicker', 'maxlength', 'select2', 'masked-inputs', 'rangeslider']);
    // });

</script>

<script type="text/javascript">
    var i = 0;
    let type = "{{ $type }}";
    let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
    $("#add").click(function() {
        ++i;
        $("#dynamicTable").append('<tr><td><select name="doc[' + i + '][R_NR_EM]" class="form-control" style="font-size:12px" ><option value="Routine" >R-Routine</option><option value="Non Routine">NR-Non Routine</option><option value="Emergency">EM-Emergency</option></select></td><td><textarea type="text" rows="3" name="doc[' + i + '][hazards]"  class="form-control" style="font-size:12px"></textarea></td><td><textarea type="text" rows="3" name="doc[' + i + '][affect]"  class="form-control" style="font-size:12px"></textarea></td><td><textarea type="text" rows="3" name="doc[' + i + '][control]"  class="form-control" style="font-size:12px"></textarea></td> <td><select name="doc[' + i + '][OrS]" class="form-control"  style="width:56px;font-size:12px"><option value="1">1</option><option value="2">2</option><option value="3">3</option> <option value="4">4</option></select></td> <td><select name="doc[' + i + '][OrL]" class="form-control"  style="width:56px;font-size:12px" ><option value="1">1</option><option value="2">2</option><option value="3">3</option> <option value="4">4</option></select></td><td><textarea type="text" rows="3" name="doc[' + i + '][additional]"  class="form-control" style="font-size:12px"></textarea></td> <td><select name="doc[' + i + '][RS]" class="form-control"  style="width:56px;font-size:12px" ><option value="1">1</option><option value="2">2</option><option value="3">3</option> <option value="4">4</option></select></td><td><select name="doc[' + i + '][RL]" class="form-control"  style="width:56px;font-size:12px"><option value="1">1</option><option value="2">2</option><option value="3">3</option> <option value="4">4</option></select></td><td><textarea rows="2" name="doc[' + i + '][monitor]"  class="form-control" style="font-size:12px"></textarea></td> <td><button type="button" name="add" id="add" class="btn btn-sm btn-light" data-toggle="tooltip" title="Remove activity"><i class="fa fa-fw remove-tr fa-times"></i></button></td></tr>');
    });
    $(document).on('click', '.remove-tr', function() {
        $(this).parents('tr').remove();
    });

</script>
<script>
    function chooseDivision(id) {
        let the_url = '{{ route("admin.departmentDivisions.getDivisions", ":id") }}';
        the_url = the_url.replace(':id', id);
        let area_url = '{{ route("admin.departmentAreas.getAreas", ":id") }}';
        area_url = area_url.replace(':id', id);

        let option_text = "";
        let area_option_text = "";

        $.ajax({
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN
            }
            , method: 'get'
            , url: the_url
            , success: function(resp) {
                if (resp.data.length) {
                    $('#division').removeClass('d-none');
                    $('#division').css('display', 'inline-block');
                    for (var i = 0; i < resp.data.length; i++) {
                        option_text += `<option value="${resp.data[i].id}">${resp.data[i].name}</option>`
                    }
                    $('#division_select').empty().append(`<option value="0">Choose Division</option>` + option_text);
                } else {
                    $('#division').addClass('d-none');
                }
            }
            , error: function(result) {
                console.log(result);
            }
        });


        if (type == 'subdivisional') {
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN
                }
                , method: 'get'
                , url: area_url
                , success: function(resp) {
                    if (resp.data.length) {
                        $('#area').removeClass('d-none');
                        $('#area').css('display', 'inline-block');
                        for (var i = 0; i < resp.data.length; i++) {
                            area_option_text += `<option value="${resp.data[i].id}">${resp.data[i].name}</option>`
                        }
                        $('#area_select').empty().append(`<option value="0">Choose Sub-Division</option>` + area_option_text);
                    } else {
                        $('#area').addClass('d-none');
                    }
                }
                , error: function(result) {
                    console.log(result);
                }
            });

        }

    }


    function showLocation(id) {
        let the_url = '{{ route("location.division", ":id") }}';
        the_url = the_url.replace(':id', id);
        $.ajax({
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN
            }
            , method: 'get'
            , url: the_url
            , success: function(resp) {
                location_option_text = "";
                for (var i = 0; i < resp.data.length; i++) {
                    location_option_text += `<option value="${resp.data[i].id}">${resp.data[i].name}</option>`
                }
                $('#location').empty().append(`<option value="0">Choose Location</option>` + location_option_text);
            }
            , error: function(result) {
                console.log(result);
            }
        });

    }

    function chooseLocation(id) {
        let the_url = '{{ route("admin.locations.ajaxLocationDepartments", ":id") }}';
        the_url = the_url.replace(':id', id);
        $.ajax({
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN
            }
            , method: 'get'
            , url: the_url
            , success: function(resp) {
                location_option_text = "";
                for (var i = 0; i < resp.data.length; i++) {
                    location_option_text += `<option value="${resp.data[i].id}">${resp.data[i].name}</option>`
                }
                $('#location').empty().append(`<option value="0">Choose Location</option>` + location_option_text);
            }
            , error: function(result) {
                console.log(result);
            }
        });

    }
    if (type == 'divisional') {
        $('#location').on('change', function() {
            let the_url = '{{ route("division.location", ":id") }}';
            the_url = the_url.replace(':id', $('#location').val());
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN
                }
                , method: 'get'
                , url: the_url
                , success: function(resp) {
                    division_option_text = "";
                    division_option_text += `<option value="${resp.data.id}">${resp.data.name}</option>`
                    $('#division_select').empty().append(`<option value="0">Choose Division</option>` + division_option_text);
                }
                , error: function(result) {
                    console.log(result);
                }
            });

        });
    }

</script>



@endsection
