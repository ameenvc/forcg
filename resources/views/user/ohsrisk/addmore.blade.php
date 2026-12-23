@extends('layouts.backend')
@section('assessment-form-page', 'true')
@section('content')
<div class="content risk-module-page assessment-entry-workspace">
@include('user.assessment.header', [
    'assessmentModule' => 'Health & Safety Risk',
    'assessmentTitle' => 'Add activity risks',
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


                        <form class="mb-5 risk-module-form assessment-entry-form" action="{{url('user/ohsrisk/submitmore')}}" method="post">
                            @include('user.assessment.notices')
                            @include('user.assessment.entry-steps', ['entryEnvironmental' => false])
                            <div class="assessment-entry-activity-grid" data-entry-panel="details" aria-labelledby="assessment-details-title">
                            @include('shared.forms.section-heading', [
                                'number' => '01',
                                'headingId' => 'assessment-details-title',
                                'title' => 'Activity details',
                                'description' => 'Check the activity details before adding items to this assessment.',
                            ])
                            {{csrf_field()}}
                            @if(count($data)> 0 )
                            @foreach($data as $dat)

                            <!-- <div class="col-lg-10"> -->
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="actid" style="font-size: 13px;">Activity ID</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="actid" name="actid" readonly value="{{ $dat->actid }}" style="font-size: 13px;">
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="department">Department</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="department" name="department" readonly value="{{ $dat->dept ? $dat->dept->departmentname : '-' }}" style="font-size: 13px;">
                                </div>
                            </div>

                            @if($type == 'divisional' || $type == 'subdivisional')
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;">Division</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" readonly value="{{ $dat->division ? $dat->division->name : '-' }}" style="font-size: 13px;">
                                </div>
                            </div>
                            @endif
                            @if($type == 'subdivisional')
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;">Sub-Division</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" readonly value="{{ $dat->area ? $dat->area->name : '-' }}" style="font-size: 13px;">
                                </div>
                            </div>
                            @endif

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="type">Type of Risk</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="type" name="type" readonly value="{{ $dat->type }}" style="font-size: 13px;">
                                </div>
                            </div>
                            <?php date_default_timezone_set("Asia/Kuwait");  ?>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="team" style="font-size: 13px;">Time</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="date_created" name="date_created" readonly value="<?php echo Carbon\Carbon::now()->toDateTimeString()?>" style="font-size: 13px;">
                                </div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="activity" style="font-size: 13px;">Activity</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="activity" name="activity" readonly value="{{ $dat->activity }}" placeholder="Enter activity" style="font-size: 13px;">
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="legal" style="font-size: 13px;">Related Legal Requirement</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="legal" name="legal" readonly value="{{ $dat->legal }}" placeholder="Enter Related Legal Requirement" style="font-size: 13px;">
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="location" style="font-size: 13px;">Location</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="location" name="location" readonly value="{{ $dat->loc ? $dat->loc->name : '-' }}" placeholder="Enter Location" style="font-size: 13px;">
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="team" style="font-size: 13px;">Risk Assessment Team</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="team" name="team" readonly value="{{ $dat->team }}" placeholder="Enter Risk Assessment Team" style="font-size: 13px;">
                                </div>
                            </div><br>



                            <!-- </div> -->
                            <input type="hidden" name="Rid" value="{{$dat->id}}">
                            <input type="hidden" name="postedby" value="{{$dat->postedby}}">
                            </div>
                            <div class="col-lg-15" data-entry-panel="items" aria-labelledby="assessment-items-title">
                                @include('shared.forms.section-heading', [
                                    'number' => '02',
                                    'headingId' => 'assessment-items-title',
                                    'title' => 'Hazards and risks',
                                    'description' => 'Describe the task and who could be harmed, then rate the current risk and expected risk after proposed controls.',
                                ])
                                @include('user.assessment.entry-tools', ['entryEnvironmental' => false])
                                <table class="assessment-form-matrix table table-responsive table-bordered table-striped table-vcenter " id="dynamicTable">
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
                                            <td><textarea type="text" rows="3" name="doc[0][control]" class="form-control" style="font-size:13px"></textarea></td>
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

                                            <td><button type="button" name="add" id="add" class="btn btn-sm btn-light" data-toggle="tooltip" title="Add More">
                                                    <i class="fa fa-fw fa-plus"></i>
                                                </button>
                                            </td>

                                        </tr>

                                    </tbody>
                                </table>
                                @include('user.assessment.control-review')
                            </div>
@include('user.assessment.entry-review', ['entryEnvironmental' => false])
                            @include('user.assessment.entry-navigation', ['entryModule' => 'ohsrisk', 'entryDraftKey' => 'add-'.(int) $dat->id])
                            @endforeach
                            @else
                            <div class="row justify-content-center">
                                <h2>No Data</h2>
                            </div>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- END Horizontal -->



        <!-- Apps Modal -->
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

    <!-- END Apps Modal -->


</div>
<script src="{{asset('js/oneui.core.min.js')}}"></script>
<script src="{{asset('js/oneui.app.min.js')}}"></script>
<script src="{{asset('js/plugins/select2/js/select2.full.min.js')}}"></script>
<script>
    jQuery(function() {
        One.helpers(['flatpickr', 'colorpicker', 'maxlength', 'select2', 'masked-inputs', 'rangeslider']);
    });

</script>

<script type="text/javascript">
    var i = 0;
    $("#add").click(function() {
        ++i;
        $("#dynamicTable").append('<tr><td><select name="doc[' + i + '][R_NR_EM]" class="form-control" style="font-size:12px" ><option value="Routine" >R-Routine</option><option value="Non Routine">NR-Non Routine</option><option value="Emergency">EM-Emergency</option></select></td><td><textarea type="text" rows="3" name="doc[' + i + '][hazards]"  class="form-control" style="font-size:12px"></textarea></td><td><textarea type="text" rows="3" name="doc[' + i + '][affect]"  class="form-control" style="font-size:12px"></textarea></td><td><textarea type="text" rows="3" name="doc[' + i + '][control]"  class="form-control" style="font-size:12px"></textarea></td> <td><select name="doc[' + i + '][OrS]" class="form-control"  style="width:56px;font-size:12px"><option value="1">1</option><option value="2">2</option><option value="3">3</option> <option value="4">4</option></select></td> <td><select name="doc[' + i + '][OrL]" class="form-control"  style="width:56px;font-size:12px" ><option value="1">1</option><option value="2">2</option><option value="3">3</option> <option value="4">4</option></select></td><td><textarea type="text" rows="3" name="doc[' + i + '][additional]"  class="form-control" style="font-size:12px"></textarea></td> <td><select name="doc[' + i + '][RS]" class="form-control"  style="width:56px;font-size:12px" ><option value="1">1</option><option value="2">2</option><option value="3">3</option> <option value="4">4</option></select></td><td><select name="doc[' + i + '][RL]" class="form-control"  style="width:56px;font-size:12px"><option value="1">1</option><option value="2">2</option><option value="3">3</option> <option value="4">4</option></select></td><td><textarea rows="2" name="doc[' + i + '][monitor]"  class="form-control" style="font-size:12px"></textarea></td> <td><button type="button" name="add" id="add" class="btn btn-sm btn-light" data-toggle="tooltip" title="Remove"><i class="fa fa-fw remove-tr fa-times"></i></button></td></tr>');
    });
    $(document).on('click', '.remove-tr', function() {
        $(this).parents('tr').remove();
    });

</script>


@endsection
