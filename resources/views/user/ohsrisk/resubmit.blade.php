@extends('layouts.backend')
@section('content')
@include('user.assessment.header', [
    'assessmentModule' => 'Health & Safety Risk',
    'assessmentTitle' => 'Resubmit assessment',
    'assessmentIcon' => 'clipboard',
])
<!doctype html>
<html lang="en">

<body>

    <!-- Hero -->

    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center" style="height:0px;">

                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Health And Safety Risk</li>
                        <li class="breadcrumb-item" aria-current="page">
                            <a class="link-fx" href="">Resubmit OHS Risk</a>
                        </li>
                        <li class="breadcrumb-item" aria-current="page">
                            <a class="link-fx" href="/user/ohsrisk/folder/{{$type}}">Back</a>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>


    <!-- END Hero -->

    <!-- Page Content -->
    <div class="content assessment-workflow-page">
        <!-- Horizontal -->
        <div class="block block-rounded">
            <div class="block-content block-content-full">
                <div class="row">
                    <div class="col-lg-10">
                        <!-- Form Horizontal - Default Style -->
                        <?php $f=0; ?>


                        <form class="mb-5 risk-module-form assessment-entry-form" action="{{url('user/ohsrisk/resubmit')}}" method="post">
                            {{csrf_field()}}
                            @include('user.assessment.notices')
                            @if(count($data)> 0 )
                            @foreach($data as $dat)
                            @if(filled($dat->proposechange))
                                <section class="alert alert-warning">
                                    <h2 class="h6">Changes requested</h2>
                                    <p class="mb-0">{{ $dat->proposechange }}</p>
                                </section>
                            @endif


                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="department">Department</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" value="{{ $dat->department ? $dat->dept->departmentname : '-' }}" style="font-size: 13px;" readonly>
                                </div>
                            </div>
                            @if($pagetype == 'divisional' || $pagetype == 'subdivisional')
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;">Division</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" value="{{ $dat->division ? $dat->division->name : ''}}" style="font-size: 13px;" readonly>
                                </div>
                            </div>
                            @endif
                            @if($pagetype == 'subdivisional')
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;">SubDivision</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" value="{{ $dat->area ? $dat->area->name : ''}}" style="font-size: 13px;" readonly>
                                </div>
                            </div>

                            @endif
                            @include('user.assessment.risk-type-options', ['selectedRiskType' => old('type', $dat->type === 'Other Risk' ? 'Other Risk' : 'Hazard Based Risk')])
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="team" style="font-size: 13px;">Time</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="date_created" readonly value="{{ $dat->created_at }}" style="font-size: 13px;">
                                </div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="activity" style="font-size: 13px;">Activity</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="activity" name="activity" value="{{ $dat->activity }}" placeholder="Enter activity" style="font-size: 13px;">
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="legal" style="font-size: 13px;">Related Legal Requirement</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="legal" name="legal" value="{{ $dat->legal }}" placeholder="Enter Related Legal Requirement" style="font-size: 13px;">
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="location" style="font-size: 13px;">Location</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="location" readonly value="{{ $dat->loc ? $dat->loc->name : '-' }}" placeholder="Enter Location" style="font-size: 13px;">
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" for="team" style="font-size: 13px;">Risk Assessment Team</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="team" name="team" value="{{ $dat->team }}" placeholder="Enter Risk Assessment Team" style="font-size: 13px;">
                                </div>
                            </div>
                            <br>

                            <input type="hidden" name="Rid" value="{{$dat->id}}">
                            <input type="hidden" name="postedby" value="{{$dat->postedby}}">
                            @endforeach
                            @else
                            <div class="row justify-content-center">
                                <h2>No Data</h2>
                            </div>
                            @endif
                            <br>
                            @if(count($data1)>0)
                            <div class="col-lg-20">
                                <table class=" assessment-form-matrix table table-responsive table-bordered table-striped table-vcenter " id="dynamicTable">
                                    <thead style="background-color:#FFFFFF">
                                        <tr>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:12px;">{{ config('assessment_fields.labels.R_NR_EM') }}</th>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:12px;">{{ config('assessment_fields.labels.hazards') }}</th>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:12px;">{{ config('assessment_fields.labels.affect') }}</th>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:12px;">{{ config('assessment_fields.labels.control') }}</th>
                                            <th colspan='2' style="text-transform:capitalize;font-size:12px;"><label>Current risk with existing controls</label></th>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:12px;">{{ config('assessment_fields.labels.additional') }}</th>
                                            <th colspan='2' style="text-transform:capitalize;font-size:12px;"><label>Expected residual risk after additional controls</label></th>
                                            <th rowspan='2' style="text-transform:capitalize;font-size:12px;">{{ config('assessment_fields.labels.monitor') }}</th>
                                        </tr>
                                        <tr>
                                            <th style="font-size:12px;">{{ config('assessment_fields.labels.OrS') }}</th>
                                            <th style="font-size:12px;">{{ config('assessment_fields.labels.OrL') }}</th>
                                            <th style="font-size:12px;">{{ config('assessment_fields.labels.RS') }}</th>
                                            <th style="font-size:12px;">{{ config('assessment_fields.labels.RL') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($data1 as $dat1)
                                        <?php $rr=$dat1->ohs_id; ?>
                                        <tr>
                                            <td><select name="R_NR_EM[]" class="form-control" style="font-size:13px">
                                                    <option value="{{ $dat1->R_NR_EM }}">{{$dat1->R_NR_EM}}</option>
                                                    <option value="Routine">R-Routine</option>
                                                    <option value="Non Routine">NR-Non Routine</option>
                                                    <option value="Emergency">EM-Emergency</option>
                                                </select>
                                            </td>
                                            <td><textarea type="text" rows="3" name="hazards[]" class="form-control" style="font-size:13px">{{$dat1->hazards}}</textarea></td>
                                            <td><textarea type="text" rows="3" name="affect[]" class="form-control" style="font-size:13px">{{$dat1->affect}}</textarea></td>
                                            <td><textarea type="text" rows="3" name="control[]" class="form-control" style="font-size:13px">{{$dat1->control}}</textarea></td>
                                            <td><select name="OrS[]" class="form-control" style="width:56px;font-size:13px">
                                                    <option selected value="{{ $dat1->OrS }}">{{ $dat1->OrS }}</option>
                                                    <option value="1">1</option>
                                                    <option value="2">2</option>
                                                    <option value="3">3</option>
                                                    <option value="4">4</option>
                                                </select>
                                            </td>

                                            <td><select name="OrL[]" class="form-control" style="width:56px;font-size:13px">
                                                    <option selected value="{{ $dat1->OrL }}">{{ $dat1->OrL }}</option>
                                                    <option value="1">1</option>
                                                    <option value="2">2</option>
                                                    <option value="3">3</option>
                                                    <option value="4">4</option>
                                                </select>
                                            </td>
                                            <td><textarea type="text" rows="3" name="additional[]" class="form-control" style="font-size:13px">{{$dat1->additional}}</textarea></td>
                                            <td><select name="RS[]" class="form-control" style="width:56px;font-size:13px">
                                                    <option selected value="{{ $dat1->RS }}">{{ $dat1->RS }}</option>
                                                    <option value="1">1</option>
                                                    <option value="2">2</option>
                                                    <option value="3">3</option>
                                                    <option value="4">4</option>
                                                </select>
                                            </td>
                                            <td><select name="RL[]" class="form-control" style="width:56px;font-size:13px">
                                                    <option selected value="{{ $dat1->RL }}">{{ $dat1->RL }}</option>
                                                    <option value="1">1</option>
                                                    <option value="2">2</option>
                                                    <option value="3">3</option>
                                                    <option value="4">4</option>
                                                </select>
                                            </td>
                                            <td><textarea name="monitor[]" rows="2" class="form-control" aria-label="{{ config('assessment_fields.labels.monitor') }}" aria-describedby="monitor-help-{{ $loop->index }}" placeholder="{{ config('assessment_fields.prompts.monitor') }}">{{ $dat1->monitor }}</textarea>
                                                <small class="assessment-field-hint" id="monitor-help-{{ $loop->index }}">{{ config('assessment_fields.help.monitor') }}</small></td>
                                            <input type="hidden" name="approvedby" value="{{Auth::user()->employeeid}}">
                                            <input type="hidden" name="posted" value="{{ $dat1->ohs_id}}">
                                            <input type="hidden" name="idd[]" value="{{ $dat1->id}}">
                                            <input type="hidden" name="slno[]" value="{{ $dat1->id}}">

                                            <td><button type="button" name="add" id="add" class="btn btn-sm btn-light" data-toggle="tooltip" title="Edit Client">
                                                    <i class="fa fa-fw fa-plus"></i>
                                                </button>
                                            </td>

                                        </tr>

                                    </tbody>
                                    @endforeach
                                </table>
                            </div>
                            @endif
                            <div>
                                <button type="submit" for="submit" class="btn btn-primary" data-toggle="click-ripple" onclick="return confirm('Are you sure to submit the request?')">Submit</button>
                                <button for="reset" type="reset" class="btn btn-primary">Reset</button>
                            </div>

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

</body>

<script type="text/javascript">

</script>

</html>
@endsection
