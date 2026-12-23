@extends('layouts.multiselect')
@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header', ['objectivePageTitle' => 'Approve objective', 'objectivePageKind' => 'form'])

    <!-- Page Content -->
    <div class="content objective-module-page objective-form-page risk-form-page">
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

        <!-- Horizontal -->
        <div class="block block-rounded">

            <div class="block-content block-content-full">
                <div class="row">

                    <div class="col-lg-12">
                        <!-- Form Horizontal - Default Style -->
                        <form class="mb-5 objective-module-form risk-module-form" action="{{url('/user/objectives/approve'.($type ? '/'.$type : ''))}}" enctype="multipart/form-data"  method="POST">
<div class="of-section-heading"><span>01</span><h2>Objective details</h2></div>
                            {{csrf_field()}}
                            @if(count($data)>0)
                            @foreach($data as $dat)

                            <div class="row">
                                <div class="form-group col-sm-6" >
                                    <label class="col-sm-12 col-form-label" for="objid" style="font-size: 13px;">Objectives ID</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="objid" style="font-size: 13px;" name="objid" readonly value="{{$dat->objective_id}}">
                                    </div>
                                </div>

                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="department" style="font-size: 13px;">Department</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="department" name="department" style="font-size: 13px;" readonly value="{{$dat->dep ? $dat->dep->departmentname : '-'}}">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                @if($type== 'divisional' || $type == 'subdivisional')
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;">Division</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" style="font-size: 13px;" readonly value="{{$dat->division ? $dat->division->name : ''}}">
                                    </div>
                                </div>
                                @endif
                                @if($type == 'subdivisional')
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;">Sub-Division</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" style="font-size: 13px;" readonly value="{{$dat->area ? $dat->area->name : ''}}">
                                    </div>
                                </div>
                                @endif
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="objective_type">Objective type</label>
                                    <div class="col-sm-12">
                                        <select class="form-control js-select2" id="objective_type" name="objective_type[]" style="font-size: 13px;width:100%;" data-placeholder="Choose an Objective Type" multiple>
                                            @if(count($objective_types)> 0 )
                                            @foreach($objective_types as $item)
                                            <option value="{{$item->id}}" style="font-size: 13px;" {{ in_array($item->id, (array) $dat->objective_type_id) ? 'selected' : '' }}> {{ $item->name }}</option></br>
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="riskdec" style="font-size: 13px;">Objective name</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="objectives" style="font-size: 13px;" name="objectives" value="{{$dat->objectives}}">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="riskdri" style="font-size: 13px;">Targets</label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="number" name="target" id="otarget" step="any"  style="font-size: 13px;" value="{{$dat->otarget}}" required>
                                </div>
                            </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="riskdri" style="font-size: 13px;">Objectives description</label>
                                    <div class="col-sm-12">
                                        <textarea class="form-control" type="text" name="description" id="description" style="font-size: 13px;">{{$dat->description}}</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="hod" style="font-size: 13px;">Unit</label>
                                    <div class="col-sm-12">
                                        <select class="form-control" name="unit" id="hod_method" style="font-size: 13px;width:100%;">

                                            @if($dat->unit=='%')
                                            <!-- <option value=" "></option> -->
                                            <option value="{{$dat->unit}}">{{$dat->unit}}</option>
                                            <option value="No sign">No sign</option>
                                            <option value="4">Other</option>

                                            @elseif($dat->unit=="No sign")
                                            <!-- <option value=" "></option> -->
                                            <option value="{{$dat->unit}}">{{$dat->unit}}</option>
                                            <option value="%">%</option>
                                            <option value="4">Other</option>

                                            @else
                                            <!-- <option value=" "></option> -->
                                            <option value="{{$dat->unit}}">{{$dat->unit}}</option>
                                            <option value="%">%</option>
                                            <option value="No sign">No sign</option>
                                            <option value="4">Other</option>

                                            @endif
                                        </select>

                                    </div>
                                    <div class="col-sm-12" id="otherunit" name="otherunit">
                                    <br>
                                        @if($dat->unit=="%" || $dat->unit=="No sign")
                                        <input type="text" class="form-control" name="otherunit" style="font-size: 13px;" value="">
                                        @elseif($dat->unit!="%" || $dat->unit!="No sign")
                                        <input type="text" class="form-control" name="otherunit" style="font-size: 13px;" value="{{$dat->unit}}">
                                        @endif
                                    </div>
                                </div>
                                @include('user.objectives.shared.decision-measurement',['directionRecord'=>$dat])
                            </div>
                            <div class="row">
                                @include('user.objectives.shared.program-choice', ['field' => 'span', 'record' => $dat])

                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="baseline">Baseline</label>
                                    <div class="col-sm-12">
                                        <input class="form-control" type="text" step="any" style="font-size: 13px;"
                                            name="baseline" id="baseline" value="{{$dat->baseline}}">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="riskdec" style="font-size: 13px;">Methodology</label>
                                    <div class="col-sm-12">
                                        <textarea type="text" class="form-control" id="methodology" name="methodology" style="font-size: 13px;">{{$dat->methodology}}</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="riskdec" style="font-size: 13px;">Resources</label>
                                    <div class="col-sm-12">
                                        <textarea type="text" class="form-control" id="resources" name="resources" style="font-size: 13px;">{{$dat->resources}}</textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="riskgroup" style="font-size: 13px;width:100%;">Responsibility</label>
                                    <div class="col-sm-12">
                                        <select data-people-select class="js-select2 form-control" name="responsibility[]" required="true" style="font-size:13px;" data-placeholder="Choose Responsible Persons" multiple>
                                         @foreach($user as $value)
                                            <option value="{{$value->email}}" style="font-size:13px;" {{ array_intersect([(string) $value->id, $value->name, $value->email], (array) old('responsibility', array_map('trim', explode(',', (string) $dat->responsibility)))) ? 'selected' : ''}}> {{$value->name}}</option>
                                        @endforeach
                                            {{-- <option value=" {{$dat->responsibility}}"> {{$resname}}</option><br> --}}
                                            {{-- @if(count($user)>0)
                                            @foreach($user as $u) --}}
                                            {{-- @if($dat->responsibility != $u->email) --}}
                                            {{-- <option value=" {{$u->email}}" style="font-size:13px;" {{ $u->email == $dat->responsibility ? 'selected' : ''}}> {{$u->name}}</option> --}}
                                            {{-- @endif --}}
                                            {{-- @endforeach
                                            @endif --}}
                                        </select>
                                    </div>
                                </div>
                                <!-- <div class="form-group" style="display:inline-block;width:49%;">
                                    <label class="col-sm-12 col-form-label" for="frequency" style="font-size: 13px;">Frequency of monitoring</label>
                                    <div class="col-sm-12">
                                        <select class="form-control" name="frequency" id="frequency" style="font-size: 13px;">
                                            <option value="{{$dat->frequency}}"> {{ $dat->frequency}}</option><br>
                                            @if($dat->frequency != "Quarterly")
                                            <option value="Quarterly">Quarterly</option>
                                            @endif
                                            @if($dat->frequency != "Half yearly")
                                            <option value="Half yearly">Half yearly</option>
                                            @endif
                                            @if($dat->frequency != "Yearly")
                                            <option value="Yearly">Yearly</option>
                                            @endif
                                        </select>
                                    </div>
                                </div> -->

                                @include('user.objectives.shared.program-choice', ['field' => 'frequency', 'record' => $dat])
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size: 13px;">Target Date</label>
                                    <div class="col-sm-12">
                                        <input class="form-control" type="Date" style="font-size: 13px;" name="tardate" value="{{$dat->tardate}}">
                                    </div>
                                </div>
                                @include('user.objectives.shared.evidence-fields', ['record' => $dat, 'attachmentModalId' => 'viewModal5'.$dat->Oid, 'allowAttachmentRemoval' => false])

                            </div>
                            @include('user.objectives.shared.decision-fields', ['isApproval' => true])
                            <input type="hidden" name="posted" value="{{ $dat->Oid}}">
                            @endforeach
                            @endif
                            <div class="objective-decision-footer">
                                <div class="record-intake-actions workflow-decision" role="group" aria-label="Objective approval"><span class="workflow-decision-title">Objective approval</span>
                                    <a class="btn btn-outline-primary" href="{{ url('/user/objectives/folders') }}">Cancel</a>
                                <button type="submit" class="btn workflow-decision-button workflow-decision-button--primary">Save decision</button>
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
@endsection

@section('js_after')
<script>
    $(document).ready(function() {
        $("#otherunit").hide();

    });

</script>
<script>
    $("#hod_method").change(function() {
        console.log($("#hod_method option:selected").val());
        if ($("#hod_method option:selected").val() == "4") {
            //   $('#shipping_carrier').prop('disabled', 'disabled');
            //   $('#shipping_carrier').val(1);
            $('#risk_response').show();
            $('#otherunit').show();
        }

        //    else if ($("#hod_method option:selected").val() == 3) {
        //    //   $('#shipping_carrier').prop('disabled', 'disabled');
        //    //   $('#shipping_carrier').val(1);
        //    $('#risk_response').hide();
        //      $('#otherunit').hide();
        //    }
        else {
            //   $('#shipping_carrier').prop('disabled', false);
            $('#risk_response').hide();
            $('#otherunit').hide();
        }
    });

</script>

@endsection
