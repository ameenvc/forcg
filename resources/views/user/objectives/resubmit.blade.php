@extends('layouts.multiselect')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header', ['objectivePageTitle' => 'Resubmit objective', 'objectivePageKind' => 'form'])

<!-- Page Content -->
<div class="content objective-module-page objective-form-page risk-form-page">
    <!-- Horizontal -->
    <div class="block block-rounded">

        <div class="block-content block-content-full">
            <div class="row">
                <div class="col-lg-12">
                    <!-- Form Horizontal - Default Style -->
                    <form class="mb-5 objective-module-form risk-module-form" id="resubmitbjective" enctype="multipart/form-data" action="{{url('/user/objectives/resubmit/'. $type)}}" method="POST">
<div class="of-section-heading"><span>01</span><h2>Objective &amp; scope</h2></div>
                        {{csrf_field()}}<input type="hidden" name="department" value="{{ $data->department }}">
                        @if(count($errors) >0 )
                        @foreach($errors->all() as $error)
                        <div class='alert alert-warning'>
                            {{ $error }}
                        </div>
                        @endforeach
                        @endif
                        @if(Session::has('msg'))
                        <div class="alert alert-info">
                            <a class="close" data-dismiss="alert">×</a>
                            {!!Session::get('msg')!!}
                        </div>
                        @endif
                        @if($data)
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="objid" style="font-size: 13px;">Objective ID</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="objid" style="font-size: 13px;" readonly value="{{ $data->objective_id }}">
                                </div>
                            </div>

                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="department" style="font-size: 13px;">Department</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="department" style="font-size: 13px;" name="department_label" readonly value="{{$data->dep ? $data->dep->departmentname : ''}}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            @if($type== 'divisional' || $type == 'subdivisional')
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;">Division</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" readonly value="{{$data->division ? $data->division->name : ''}}">
                                </div>
                            </div>
                            @endif
                            @if($type == 'subdivisional')
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;">Sub-Division</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" readonly value="{{$data->area ? $data->area->name : ''}}">
                                </div>
                            </div>
                            @endif
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="objective_type">Objective type</label>
                                <div class="col-sm-12">
                                    <select class="js-select2 form-control" id="objective_type" name="objective_type[]" style="font-size: 13px;width:100%;" data-placeholder="Choose Objective Type" multiple>
                                        @if(count($objective_types)> 0 )
                                            @foreach($objective_types as $item)
                                                <option value="{{$item->id}}" style="font-size: 13px;" {{ in_array($item->id, (array) $data->objective_type_id) ? 'selected' : '' }}> {{ $item->name }}</option></br>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>

                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="objname" style="font-size: 13px;">Objective name</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="objname" style="font-size: 13px;" name="objname" value="{{$data->objectives}}">
                                </div>
                            </div>
                        </div>
                        @include('user.objectives.shared.strategy-field',['dat1'=>$data])
<div class="row">
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" for="description" style="font-size: 13px;">Objectives description</label>
                                <div class="col-sm-12">
                                    <textarea class="form-control" type="text" name="description" id="description" style="font-size: 13px;">{{$data->description}}</textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="fromdate" class="col-sm-12 col-form-label" style="font-size: 13px;">From</label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="Date" name="fromdate" style="font-size: 13px;" value="{{$data->fromdate}}">
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="fromdate" class="col-sm-12 col-form-label" style="font-size: 13px;">To</label>

                                <div class="col-sm-12">
                                    <input class="form-control" type="Date" name="todate" style="font-size: 13px;" value="{{$data->todate}}">
                                </div>
                            </div>
                        </div>
                        <div class="of-section-heading"><span>02</span><h2>Measurement & targets</h2></div>
<div class="row">
                            @include('user.objectives.shared.success-direction',['directionRecord'=>$data])
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="baseline" style="font-size: 13px;">Baseline</label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="text"
                                        step="any" name="baseline" id="baseline"
                                        style="font-size: 13px;" value="{{$data->baseline}}">
                                </div>
                            </div>

                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="target" style="font-size: 13px;">Targets</label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="number" step="any" name="target" id="otarget" style="font-size: 13px;" value="{{$data->otarget}}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="hod">Unit</label>
                                <div class="col-sm-12">
                                    <select class="form-control" style="font-size: 13px;width:100%;" name="unit" id="hod_method">

                                        @if($data->unit=='%')
                                        <option value="{{$data->unit}}">{{$data->unit}}</option>
                                        <option value="No sign">No sign</option>
                                        <option value="4">Other</option>

                                        @elseif($data->unit=="No sign")
                                        <option value="{{$data->unit}}">{{$data->unit}}</option>
                                        <option value="%">%</option>
                                        <option value="4">Other</option>

                                        @else
                                        <option value="{{$data->unit}}">{{$data->unit}}</option>
                                        <option value="%">%</option>
                                        <option value="No sign">No sign</option>
                                        <option value="4">Other</option>
                                        @endif
                                    </select>

                                </div>
                                <div class="col-sm-12 form-group" id="otherunit" name="otherunit">
                                    @if($data->unit=="%" || $data->unit=="No sign")
                                    <br><input type="text" class="form-control" name="otherunit" style="font-size: 13px;" value="">
                                    @elseif($data->unit!="%" || $data->unit!="No sign")
                                    <br><input type="text" class="form-control" name="otherunit" style="font-size: 13px;" value="{{$data->unit}}">
                                    @endif
                                </div>
                            </div>
                            @include('user.objectives.shared.program-choice', ['field' => 'span', 'record' => $data])
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;">Target date</label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="Date" style="font-size: 13px;" name="tardate" value="{{$data->tardate}}">
                                </div>
                            </div>
                        </div>
                        <div class="of-section-heading"><span>03</span><h2>Delivery & accountability</h2></div>
<div class="row">
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="methodology">Methodology</label>
                                <div class="col-sm-12">
                                    <textarea type="text" class="form-control" style="font-size: 13px;" id="methodology" name="methodology">{{$data->methodology}}</textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="resources">Resources</label>
                                <div class="col-sm-12">
                                    <textarea type="text" class="form-control" id="resources" style="font-size: 13px;" name="resources">{{$data->resources}}</textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="responsibility">Responsibility</label>
                                <div class="col-sm-12">

                                    <select data-people-select class="js-select2 form-control" name="responsibility[]" data-placeholder="Choose Responsible Persons" required="true" style="font-size:13px;width:100%;" multiple>
                                        @if(count($users)>0)
                                        @foreach($users as $u)
                                        <option value="{{$u->email}}" style="font-size:13px;" {{ in_array((string)$u->id, explode(',', (string) $data->responsibility)) || in_array($u->name, explode(',', (string) $data->responsibility)) || in_array($u->email, explode(',', (string) $data->responsibility)) ? 'selected' : ''}}> {{$u->name}}</option>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>

                            @include('user.objectives.shared.program-choice', ['field' => 'frequency', 'record' => $data])
                        </div>
                        <div class="row">

                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="reviewer" style="font-size: 13px;">Reviewer <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <select data-people-select class="js-select2 form-control selectm select_reviewer" name="reviewers[]" id="reviewers" style="font-size: 13px;width:100%;" multiple required data-placeholder="Choose Reviewers">
                                        @if(count($users)>0)
                                        @foreach($users as $value)
                                        @if(in_array($value->id,$objective_reviewers))
                                            <option value="{{$value->id}}" {{ in_array($value->id, explode(',', (string) $data->reviewers)) ? 'selected' : '' }}> {{$value->name}}</option>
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
                                        <option value="{{$value->id}}" {{$data->approver==$value->id ? 'selected':''}}> {{ $value->name }}</option>
                                        @endif
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>

                        </div>
                        <div class="row">
                            @include('user.objectives.shared.evidence-fields', ['record' => $data, 'attachmentModalId' => 'viewModal', 'allowAttachmentRemoval' => true])
                        </div>
                        <input type="hidden" value="{{$data->Oid}}" name="Oid">
                        <div class="row">
                            <div class="text-right col-sm-12 form-group">
                                <button for="reset" type="reset" class="btn btn-outline-primary" style="font-size:13px;">Reset</button>
                                <a class="btn btn-outline-primary" href="{{ url('/user/objectives/folders') }}">Cancel</a>
                                <button type="submit" class="btn btn-primary" style="font-size:13px;" data-toggle="click-ripple" onclick="return confirm('Do you want to proceed?')">Resubmit objective</button>
                            </div>
                        </div>
                        @endif
                    </form>
                    <!-- END Form Horizontal - Default Style -->
                </div>
            </div>
        </div>
    </div>
    <!-- END Horizontal -->
</div>
@include('user.objectives.shared.attachments',['attachmentRecord'=>$data,'attachmentModalId'=>'viewModal','allowAttachmentRemoval'=>true])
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
        $('#resubmitbjective').on('submit', function () {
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
        console.log($("#hod_method option:selected").val());
        if ($("#hod_method option:selected").val() == "4") {
            //$('#risk_response').show();
            $('#otherunit').show();
        } else {
            //$('#risk_response').hide();
            $('#otherunit').hide();
        }
    });

</script>
@endsection
