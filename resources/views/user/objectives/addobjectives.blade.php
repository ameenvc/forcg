@extends('layouts.multiselect')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header', ['objectivePageTitle' => 'Add objective', 'objectivePageKind' => 'form'])

    <!-- Page Content -->
    <div class="content objective-module-page objective-form-page risk-form-page objective-create-page">
        @if(count($errors) >0 )
        @foreach($errors->all() as $error)
        <div class='alert alert-warning'>
        <a class="close" data-dismiss="alert">×</a>
            {{ $error }}
        </div>
        @endforeach
        @endif
        @if(Session::has('msg'))
        <div class="alert alert-primary">
            <a class="close" data-dismiss="alert">×</a>
            {!!Session::get('msg')!!}
        </div>
        @endif
        <!-- Horizontal -->
        <div class="block block-rounded" style="box-shadow: 0 0 15px;background-color: #ffffff;">

            <div class="block-content block-content-full">
                <div class="row">
                    <div class="col-lg-12">
                        <!-- Form Horizontal - Default Style -->
                        <form class="objective-module-form risk-module-form objective-create-form" data-selected-division="{{ old('division_select') }}" data-selected-area="{{ old('area_select') }}" data-default-department="{{ request('department') ?: (Auth::user()->deptid ?? '') }}" data-preserve-values="{{ session()->hasOldInput()?'true':'false' }}" action="{{url('/user/objectives/submit')}}" enctype="multipart/form-data" onsubmit="return validation()" method="POST">
@include('user.objectives.shared.template-tools')
<section class="objective-form-section"><div class="objective-form-section-heading"><span class="objective-section-number" aria-label="Section 1">01</span><div><h2>Define the objective</h2><p>Set a clear outcome, department, and delivery period.</p></div></div>
@include('user.objectives.shared.cycle-fields')
                            {{csrf_field()}}
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="department">Department <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        {{-- @if($type == 'divisional' || $type == 'subdivisional')--}}
                                        <select class="form-control" id="department" name="department" style="font-size: 13px;width:100%;" placeholder="Choose a Department" required>
                                            {{-- @elseif($type == null)--}}
                                            {{-- <select class="form-control" id="department" name="department" style="font-size: 13px;" placeholder="Choose a Department">--}}
                                            {{-- @endif--}}
                                            <option value="none" selected disabled hidden>
                                                Choose a Department
                                            </option>
                                            @if(count($departments)> 0)
                                            @foreach($departments as $value)
                                            <option value="{{$value->id}}" {{ (string)old('department')===(string)$value->id?'selected':'' }} style="font-size: 13px;"> {{ $value->departmentname }}</option></br>
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="objective_type">Objective
                                        type <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <select class="js-select2 form-control" id="objective_type" name="objective_type[]" style="font-size: 13px;width:100%;" data-placeholder="Choose an objective type" required multiple>
                                            @if(count($objective_types)> 0 )
                                                @foreach($objective_types as $item)
                                                    <option value="{{$item->id}}" {{ in_array((string)$item->id,array_map('strval',(array)old('objective_type',[])),true)?'selected':'' }} style="font-size: 13px;"> {{ $item->name }}</option></br>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>

<div class="row">
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="objective name" style="font-size: 13px;">Objective name <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="objectives" style="font-size: 13px;" name="objectives" required placeholder="e.g. Reduce energy use per unit by 10%" value="{{ old('objectives') }}">
                                    </div>
                                </div>
                            </div>
                            @include('user.objectives.shared.strategy-field')
<div class="row">
                                {{-- @if($type == 'divisional' || $type == 'subdivisional')--}}
                                <div class="form-group d-none col-sm-6" id="division">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="division_select">Division</label>
                                    <div class="col-sm-12">
                                        <select disabled class="form-control" id="division_select" name="division_select" style="width: 100%;font-size: 13px;" data-placeholder="Choose Division">
                                            <option value="0" {{ old('nature','0')==='0'?'selected':'' }}>Choose Division</option>
                                            <br>
                                        </select>
                                    </div>
                                </div>
                                {{--@endif--}}
                                {{-- @if($type == 'subdivisional')--}}
                                <div class="form-group d-none col-sm-6" id="area">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="area_select">Sub-Division</label>
                                    <div class="col-sm-12">
                                        <select disabled class="form-control" id="area_select" name="area_select" style="width: 100%;font-size: 13px;" data-placeholder="Choose Sub-Division">
                                            <option value="0" {{ old('nature','0')==='0'?'selected':'' }}>Choose Sub-Division</option>
                                            <br>
                                        </select>
                                    </div>
                                </div>
                                {{--@endif--}}
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="riskdri" style="font-size: 13px;">From<span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <input class="form-control" type="Date" name="fromdate" style="font-size: 13px;" required value="{{ old('fromdate') }}">
                                    </div>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="riskdri">To <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <input class="form-control" type="Date" style="font-size: 13px;" name="todate" required value="{{ old('todate') }}">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="riskdec" style="font-size: 13px;">Objective
                                        description <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <textarea type="text" class="form-control" id="description" style="font-size: 13px;" name="description" required placeholder="Describe the intended outcome, scope, and how success will be demonstrated.">{{ old('description') }}</textarea>
                                    </div>
                                </div>
                            </div>
                            </section><section class="objective-form-section"><div class="objective-form-section-heading"><span class="objective-section-number" aria-label="Section 2">02</span><div><h2>Measure success</h2><p>Use a measurable target and specify whether the result should increase or decrease.</p></div></div>
<div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="baseline">Baseline</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control"
                                            id="baseline" style="font-size: 13px;"
                                            value="{{ old('baseline') }}"
                                            name="baseline" placeholder="Enter Baseline">
                                    </div>
                                </div>

                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="riskname">Target <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <input type="number" class="form-control" id="otarget" style="font-size: 13px;" step="any" required name="otarget" placeholder="Enter Target" value="{{ old('otarget') }}">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="unit">Unit</label>
                                    <div class="col-sm-12">
                                        <select class="form-control" name="unit" style="font-size: 13px;width:100%;" placeholder="Choose Unit" id="unit">
                                            <option value="2" {{ old('unit','2')==='2'?'selected':'' }}>%</option>
                                            <option value="3" {{ old('unit','2')==='3'?'selected':'' }}>No sign</option>
                                            <option value="4" {{ old('unit','2')==='4'?'selected':'' }}>Other</option>
                                        </select>
                                    </div>
                                    <div class="form-group" id="otherunit">
                                        <label class="col-sm-12 col-form-label" for="riskname" style="font-size: 13px;"></label>
                                        <div class="col-sm-12">
                                            <input type="text" id="otherunitid" class="form-control" name="otherunit" style="font-size: 13px;" value="{{ old('otherunit') }}">
                                        </div>
                                    </div>
                                </div>

                                @include('user.objectives.shared.success-direction')
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="hod">Program
                                        Span <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <select class="form-control" style="font-size: 13px;width:100%;" required name="span" id="span" required>
                                            <option value=""> Choose Program Span</option>
                                            <option value="Short" {{ old('span','')==='Short'?'selected':'' }}>Short</option>
                                            <option value="Medium" {{ old('span','')==='Medium'?'selected':'' }}>Medium</option>
                                            <option value="Long" {{ old('span','')==='Long'?'selected':'' }}>Long</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="riskname" style="font-size: 13px;">Target
                                        date <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <input class="form-control" type="Date" name="tardate" required style="font-size: 13px;" value="{{ old('tardate') }}">
                                    </div>
                                </div>
                            </div>
                            </section><section class="objective-form-section"><div class="objective-form-section-heading"><span class="objective-section-number" aria-label="Section 3">03</span><div><h2>Plan and assign</h2><p>Explain the approach, assign accountable people, and choose reviewers.</p></div></div>
<div class="row">
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="riskdec" style="font-size: 13px;">Methodology <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <textarea type="text" class="form-control" id="methodology" required style="font-size: 13px;" name="methodology" placeholder="Explain the activities and evidence used to achieve and measure this objective.">{{ old('methodology') }}</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="riskdec" style="font-size: 13px;">Resources <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <textarea type="text" class="form-control" id="resources" required style="font-size: 13px;" name="resources" placeholder="People, budget, equipment, or systems needed.">{{ old('resources') }}</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="riskgroup" style="font-size: 13px;">Responsibility <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <select data-people-select class="js-select2 form-control" id="responsibility" style="font-size: 13px;width:100%;" name="responsibility[]" data-placeholder="Choose Responsible Persons" required multiple>
                                            <option value="" disabled>Choose Responsibility</option>
                                            @if(count($users)> 0 )
                                            @foreach($users as $value)
                                            <option value="{{$value->email}}" {{ in_array($value->email,(array)old('responsibility',[]),true)?'selected':'' }}> {{ $value->name }}</option>
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="frequency" style="font-size: 13px;">Frequency
                                        of monitoring <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <select class="form-control" name="frequency" id="frequency" style="font-size: 13px;width:100%;" required>
                                            <option value="" disabled selected>Choose Frequency</option>
                                            <option value="Monthly" {{ old('frequency','')==='Monthly'?'selected':'' }}>Monthly</option>
                                            <option value="Quarterly" {{ old('frequency','')==='Quarterly'?'selected':'' }}>Quarterly</option>
                                            <option value="Half yearly" {{ old('frequency','')==='Half yearly'?'selected':'' }}>Half yearly</option>
                                            <option value="Yearly" {{ old('frequency','')==='Yearly'?'selected':'' }}>Yearly</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="reviewer" style="font-size: 13px;">Reviewer <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <select data-people-select class="js-select2 form-control selectm select_reviewer" name="reviewers[]" id="reviewers" style="font-size: 13px;width:100%;" multiple required data-placeholder="Choose Reviewers">
                                            @if(count($users)>0)
                                            @foreach($users as $value)
                                            @if(in_array($value->id,$objective_reviewers))
                                            <option value="{{$value->id}}" {{ in_array((string)$value->id,array_map('strval',(array)old('reviewers',[])),true)?'selected':'' }}> {{ $value->name }}</option>
                                            @endif
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="approver" style="font-size: 13px;">Approver <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <select data-people-select class="js-select2 form-control" id="approver" style="font-size: 13px;width:100%;" name="approver" required>
                                            <option value="" disabled selected>Choose Approver</option>
                                            @if(count($users)> 0 )
                                            @foreach($users as $value)
                                            @if(in_array($value->id,$objective_approvers))
                                            <option value="{{$value->id}}" {{ (string)old('approver')===(string)$value->id?'selected':'' }}> {{ $value->name }}</option>
                                            @endif
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>

                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label for="file" class="col-sm-12 col-form-label" style="font-size:12px;">File</label>
                                    <div class="col-sm-12">
                                        <input class="form-control" style="font-size:12px;" type="file" name="document[]" id="document" multiple>
                                    </div>
                                </div>
                            </div>
                            </section>
<div class="row">
                                <div class="col-sm-12 text-right objective-form-actions">
                                    <a class="btn btn-outline-primary" href="{{ url('/user/objectives/folders') }}">Cancel</a>
                                    <button type="reset" class="btn btn-outline-primary">Reset</button>
                                    <button type="submit" class="btn btn-primary" data-toggle="click-ripple"><i class="fa fa-check" aria-hidden="true"></i> Create objective</button>
                                </div>
                            </div>
                        </form>
                        <!-- END Form Horizontal - Default Style -->

                    </div>
                </div>
            </div>
        </div>
        <!-- END Horizontal -->

        <!-- Apps Modal -->
        <!-- Opens from the modal toggle button in the header -->
        <div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps" aria-hidden="true">
            <div class="modal-dialog modal-sm" role="document">
                <div class="modal-content">
                    <div class="block block-rounded block-themed block-transparent mb-0">
                        <div class="block-header bg-primary-dark">
                            <h3 class="block-title">OPTIONS</h3>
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
                                    <a class="block block-rounded block-link-shadow bg-body" href="/user/objectives/listofobjectives/{{Session::get('objdept')}}/{{Session::get('year')}}">
                                        <div class="block-content text-center" style="height:130px">
                                            <i class="far fa-list-alt fa-2x text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                                <br> Register
                                            </p>
                                        </div>
                                    </a>
                                    <!-- END Products -->
                                </div>
                                <div class="col-6">
                                    <!-- Sales -->
                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/objectives/achieved">
                                        <div class="block-content text-center" style="height:130px">

                                            <i class="fas fa-check-circle fa-2x text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                                <br> Achieved<br>
                                            </p>
                                        </div>
                                    </a>

                                </div>
                                <div class="col-6">
                                    <!-- Sales -->
                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/objectives/notachieved">
                                        <div class="block-content text-center" style="height:130px">
                                            <i class="fas fa-times-circle fa-2x text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                                Not Achieved
                                            </p>
                                        </div>
                                    </a>

                                </div>

                                <div class="col-6">
                                    <!-- Sales -->
                                    <br>
                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/objectives/objreport" style="margin-top:-18px">
                                        <div class="block-content text-center" style="height:130px">
                                            <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                                Objective report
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
        <!-- END Apps Modal -->
    </div>
    <!-- END Page Content -->

</div>
@endsection

@section('js_after')
<script>
    $(document).ready(function() {
        $("#otherunit").hide();

    });

</script>
<script>
    $("#unit").change(function() {
        if ($("#unit option:selected").val() == 2) {
            $('#otherunit').hide();
            $('#nature_div').css('width', '33%')
        } else if ($("#unit option:selected").val() == 3) {
            $('#otherunit').hide();
            $('#nature_div').css('width', '33%')
        } else {
            $('#risk_response').show();
            $('#otherunit').show();
            $('#nature_div').css('width', '49%')
        }
    });
</script>
<script>
    function validation() {

        if (document.getElementById('department').value == 'none') {
            alert('Please select a department');
            document.getElementById('department').focus();
            return false;
        } else if (document.getElementById('span').value == 'none') {
            alert('Please select a program span');
            document.getElementById('span').focus();
            return false;
        } else if (document.getElementById('responsibility').value == 'none') {
            alert('Please choose responsibility');
            document.getElementById('responsibility').focus();
            return false;
        } else if (document.getElementById('frequency').value == 'none') {
            alert('Please select a frequency of monitoring');
            document.getElementById('frequency').focus();
            return false;
        }

        // always return false to prevent form from submission.
    }

</script>
<script>
    let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');

</script>
@endsection
