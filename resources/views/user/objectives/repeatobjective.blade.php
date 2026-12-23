@extends('layouts.multiselect')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header', ['objectivePageTitle' => 'Repeat objective', 'objectivePageKind' => 'form'])
@php
 $repeatSource=$data->first();$cycleHelper=app(\App\Services\ObjectiveCycleService::class);
 $sourceCycleYear=$repeatSource->objective_cycle_year??$cycleHelper->yearForDate($repeatSource->todate?:$repeatSource->tardate);
 $repeatYear=max($cycleHelper->bounds()['year'],($sourceCycleYear??$cycleHelper->bounds()['year'])+1);
 $repeatBounds=$cycleHelper->bounds($repeatYear);
@endphp

    <!-- Page Content -->
    <div class="content objective-module-page objective-form-page risk-form-page">
        <!-- Horizontal -->
        <div class="block block-rounded">

            <div class="block-content block-content-full">
                <div class="row">

                    <div class="col-lg-12">
                        <!-- Form Horizontal - Default Style -->
                        <form class="mb-5 objective-module-form risk-module-form" id="repeatobjective" enctype="multipart/form-data" action="{{url('/user/objectives/repeatobjectives')}}" onsubmit="return validation()" method="POST">
<p class="objective-method-note">Review the baseline, targets and responsible persons for the new cycle. Historical results remain with the original record.</p>
@include('user.objectives.shared.cycle-fields',['repeatCycle'=>true,'cycleDefaultYear'=>$repeatYear])
<div class="of-section-heading"><span>01</span><h2>Objective &amp; scope</h2></div>
                            {{csrf_field()}}
                            @if(count($errors) >0 )
                            @foreach($errors->all() as $error)
                            <div class='alert alert-warning'>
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
                            @foreach($data as $dat1)
                            <input type="hidden" id="id" name="id" value="{{ $dat1->Oid }}">
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="department">Department</label>
                                    <div class="col-sm-12">
                                        <select class="form-control" id="department" name="department" style="font-size: 13px;">
                                            <option value="{{$dat1->dep->id}}">{{ $dat1->dep ? $dat1->dep->departmentname : '-'}}</option>
                                            @if(count($mn)> 0 )
                                            @foreach($mn as $m)
                                            @if($dat1->dep->id != $m->id)
                                            <option value=" {{$m->id}}" style="font-size: 13px;">{{ $m->departmentname }}</option></br>
                                            @endif
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="objective_type">Objective type</label>
                                    <div class="col-sm-12">
                                        <select class="js-select2 form-control" id="objective_type" name="objective_type[]" style="font-size: 13px;" data-placeholder="Choose Objective Type" multiple>
                                            @if(count($objective_types)> 0 )
                                                @foreach($objective_types as $item)
                                                    <option value="{{$item->id}}" style="font-size: 13px;" {{ in_array($item->id, $dat1->objective_type_id) ? 'selected' : '' }}> {{ $item->name }}</option></br>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>

<div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="objectives" style="font-size: 13px;">Objective name</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="objectives" style="font-size: 13px;" name="objectives" required value="{{$dat1->objectives}}">
                                </div>
                            </div>
                            </div>
                            @include('user.objectives.shared.strategy-field')
<div class="row">
                            @if($type== 'divisional' || $type == 'subdivisional')
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;">Division</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" readonly value="{{$dat1->division ? $dat1->division->name : ''}}">
                                </div>
                            </div>
                            @endif
                            @if($type == 'subdivisional')
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;">Sub-Division</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" readonly value="{{$dat1->area ? $dat1->area->name : ''}}">
                                </div>
                            </div>
                            @endif
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="description" style="font-size: 13px;">Objective description</label>
                                    <div class="col-sm-12">
                                        <textarea type="text" class="form-control" id="description" style="font-size: 13px;" name="description" required>{{$dat1->description}}</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="fromdate" style="font-size: 13px;">From</label>
                                    <div class="col-sm-12">
                                        <input class="form-control" type="Date" name="fromdate" style="font-size: 13px;" required value="{{ old('fromdate',$repeatBounds['start']) }}">
                                    </div>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="todate">To</label>
                                    <div class="col-sm-12">
                                        <input class="form-control" type="Date" style="font-size: 13px;" name="todate" required value="{{ old('todate',$repeatBounds['end']) }}">
                                    </div>
                                </div>
                            </div>
                            <div class="of-section-heading"><span>02</span><h2>Measurement & targets</h2></div>
<div class="row">
                                @include('user.objectives.shared.success-direction',['directionRecord'=>$dat1,'newMeasurementCycle'=>true])
                            <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="baseline">Baseline</label>
                                    <div class="col-sm-12">
                                        <input type="text" step="any" class="form-control" id="baseline"
                                            style="font-size: 13px;" name="baseline" value="{{$dat1->baseline}}">
                                    </div>
                                </div>

                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="otarget">Target</label>
                                    <div class="col-sm-12">
                                        <input type="number" step="any" class="form-control" id="otarget" style="font-size: 13px;" required name="otarget" value="{{$dat1->otarget}}">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="hod">Unit</label>
                                    <div class="col-sm-12">
                                        <select class="form-control" name="unit" style="font-size: 13px;width:100%;" id="hod_method">
                                            <option value="{{$dat1->unit}}"> {{ $dat1->unit}}</option><br>
                                            @if($dat1->unit != "%")
                                            <option value="2">%</option>
                                            @endif
                                            @if($dat1->unit != "No sign")
                                            <option value="3">No sign</option>
                                            @endif
                                            @if($dat1->unit != "Other")
                                            <option value="4">Other</option>
                                            @endif

                                        </select>
                                    </div>

                                    <div class="col-sm-12 form-group" id="otherunit" name="otherunit">
                                        <input type="text" class="form-control" name="otherunit" style="font-size: 13px;">
                                    </div>

                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="hod">Program span</label>
                                    <div class="col-sm-12">
                                        <select class="form-control" style="font-size: 13px;width:100%;" required name="span" id="span">
                                            <option value="{{$dat1->span}}"> {{ $dat1->span}}</option><br>
                                            @if($dat1->span != "Short")
                                            <option value="Short">Short</option>
                                            @endif
                                            @if($dat1->span != "Medium")
                                            <option value="Medium">Medium</option>
                                            @endif
                                            @if($dat1->span != "Long")
                                            <option value="Long">Long</option>
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="tardate" style="font-size: 13px;">Target date</label>
                                    <div class="col-sm-12">
                                        <input class="form-control" type="Date" name="tardate" required style="font-size: 13px;" value="{{ old('tardate',$repeatBounds['end']) }}">
                                    </div>
                                </div>
                            </div>
                            <div class="of-section-heading"><span>03</span><h2>Delivery & accountability</h2></div>
<div class="row">
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="methodology" style="font-size: 13px;">Methodology</label>
                                    <div class="col-sm-12">
                                        <textarea type="text" class="form-control" id="methodology" required style="font-size: 13px;" name="methodology">{{$dat1->methodology}}</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="resources" style="font-size: 13px;">Resources</label>
                                    <div class="col-sm-12">
                                        <textarea type="text" class="form-control" id="resources" required style="font-size: 13px;" name="resources">{{$dat1->resources}}</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="responsibility" style="font-size: 13px;">Responsibility</label>
                                    <div class="col-sm-12">
                                        <select data-people-select class="js-select2 form-control" id="responsibility" style="font-size: 13px;width:100%;" name="responsibility[]" data-placeholder="Choose Responsible Persons" multiple required>
                                            @if(count($users)> 0 )
                                            @foreach($users as $value)
                                            <option value="{{$value->email}}" style="font-size:13px;" {{ in_array((string)$value->id, explode(',', $dat1->responsibility)) || in_array($value->name, explode(',', $dat1->responsibility)) || in_array($value->email, explode(',', $dat1->responsibility)) ? 'selected' : ''}}> {{$value->name}}</option>
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="frequency" style="font-size: 13px;">Frequency
                                        of monitoring <span style="color:red">*</span></label>
                                    <div class="col-sm-12">
                                        <select class="form-control" name="frequency" id="frequency" style="font-size: 13px;" required>
                                            <option value="">Choose Frequency</option>
                                            <option value="Monthly" {{ $dat1->frequency == 'Monthly' ? 'selected' : '' }}>Monthly</option>
                                            <option value="Quarterly" {{ $dat1->frequency == 'Quarterly' ? 'selected' : '' }}>Quarterly</option>
                                            <option value="Half yearly" {{ $dat1->frequency == 'Half yearly' ? 'selected' : '' }}>Half yearly</option>
                                            <option value="Yearly" {{ $dat1->frequency == 'Yearly' ? 'selected' : '' }}>Yearly</option>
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
                                                <option value="{{$value->id}}" {{ in_array($value->id, explode(',',$dat1->reviewers)) ? 'selected' : '' }}> {{$value->name}}</option>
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
                                            <option value="{{$value->id}}" {{$dat1->approver==$value->id ? 'selected':''}}> {{ $value->name }}</option>
                                            @endif
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>

                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label for="file" class="col-sm-12 col-form-label" style="font-size:13px;">File</label>
                                    <div class="col-sm-12">
                                        <input class="form-control" style="font-size:13px;" type="file" name="document[]" id="document" multiple>
                                    </div>
                                </div>
                                <div class="form-group col-sm-6" style="margin:auto 0;">
                                    <div class="col-sm-12">
                                        <a data-toggle="modal"  data-target="#viewModal"  data-id="{{ $dat1->Oid }}" class="btn btn-secondary btn-small" style="font-size:13px;width: 150px;color:#fff;"><strong>View Attachments</strong></a>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="text-right col-sm-12 form-group">
                                    <button for="reset" type="reset" class="btn btn-outline-primary" style="font-size:13px;">Reset</button>
                                    <a class="btn btn-outline-primary" href="{{ url('/user/objectives/folders') }}">Cancel</a>
                                <button type="submit" class="btn btn-primary" style="font-size:13px;" data-toggle="click-ripple" onclick="return confirm('Do you want to proceed?')">Create repeated objective</button>
                                </div>
                            </div>
                        </form>
                        <!-- END Form Horizontal - Default Style -->

                    </div>
                </div>
            </div>
        </div>
        @endforeach
        <!-- END Horizontal -->
        @include('user.objectives.shared.attachments',['attachmentRecord'=>$dat1,'attachmentModalId'=>'viewModal','allowAttachmentRemoval'=>true])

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

</body>

</html>
</div>
@endsection

@section('js_after')
<script>
    $(document).ready(function() {
        $("#otherunit").hide();

    });

</script>
<script>
    $(document).ready(function () {
        var removedFilenames = [];
        $('.remove-attachment').on('click', function () {
            var filename = $(this).data('filename');
            $(this).closest('tr').remove();
            removedFilenames.push(filename);
        });
        $('#repeatobjective').on('submit', function () {
            $('<input />').attr('type', 'hidden')
                .attr('name', 'removedFilenames')
                .attr('value', JSON.stringify(removedFilenames))
                .appendTo($(this));
            return true;
        });
    });
</script>
<script>
    $("#hod_method").change(function() {
        if ($("#hod_method option:selected").val() == 2) {
            $('#otherunit').hide();
        } else if ($("#hod_method option:selected").val() == 3) {
            $('#otherunit').hide();
        } else {
            //$('#risk_response').show();
            $('#otherunit').show();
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
@endsection
