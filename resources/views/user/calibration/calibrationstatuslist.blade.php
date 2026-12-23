@extends('pages.datatables')
@section('record-workflow-module', 'calibration')
@section('record-workflow-title', 'Calibration status')
@section('record-workflow-register', 'true')
@section('exportadd')
@if(Gate::allows('add-calibration'))
    <a href="{{ url('/user/calibration/addinstruments') }}" class="btn btn-primary register-add risk-header-button">
        <i class="fa fa-plus" aria-hidden="true"></i> Add instrument
    </a>
@endif
@endsection
@section('content')
<style>
    .scrollable {
        height: 100%;
        overflow-x: scroll;
        overflow-y: scroll;
    }
</style>

<!-- Page Content -->

<div class="content" style="width:100%;">
    <!-- Dynamic Table Full -->
    <div class="block block-rounded">
        <div class="block-content block-content-full">
            <div class="table-responsive scrollable" style="height:550px;">

                <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                <table class="table table-bordered table-striped table-vcenter js-dataTable-full record-register-table" data-operational-register="instruments">
                    <thead style="position: sticky; top: 0;z-index:5;background-color:#ffffff;">
                        <tr>
                            <th style="width: 5%;position:sticky;top:-1" data-orderable="false" data-searchable="false"></th>
                            <th class="text-center" style="width: 5%;font-size:10px;text-transform:capitalize;position:sticky;top:-1" data-record-column="reference" data-record-ai-column="reference" data-visible="false" data-record-legacy-reference>Record ID</th>
                            <th class="text-center" style="width:5%;font-size:10px;text-transform:capitalize;position:sticky;top:-1">Instrument number</th>
                            <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Description</th>
                            <th class="text-center" style="width: 15%;font-size:10px;text-transform:capitalize;position:sticky;top:-1">Department</th>
                            <th data-record-column-filter style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Custodian or location</th>
                            <th style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Measuring range</th>
                            <th class="text-center" style="font-size:10px;width:100px;text-transform:capitalize;position:sticky;top:-1">Type</th>
                            <th class="text-center" style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1">Calibration provider</th>
                            <th class="text-center" style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1">Calibration frequency</th>
                            <th class="text-center" style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1">Next calibration due</th>
                            <th class="text-center" style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1">Status</th>
                            <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1" data-orderable="false" data-searchable="false">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(count($data)>0)


                        @foreach($data as $key => $value)
                        @php
                        $duedate= $value->Duedate;
                        $ddate = date('Y-m-d',strtotime($duedate));
                        $dudat = explode('-',$ddate);
                        $dudateval = $duedate == NULL ? NULL : $dudat[2]."-".$dudat[1]."-".$dudat[0];

                        $neartoexpiry=date('Y-m-d',strtotime($duedate. ' - 30 days'));
                        $today_dt=date("Y-m-d");
                        @endphp
                        <tr>
                            <td><input class="checkbox" type="checkbox" id="{{ $value->Instrument_no}}" name="id[]"></td>

                            <td class="text-center " style="font-size:10px;height:70px;"><span class="module-record-reference">{{ sprintf('CAL-%06d', $value->id) }}</span></td>


                            <td class="text-center " style="font-size:10px">
                                <a class="module-record-reference" href="{{ route('operational.detail', ['module' => 'calibration', 'id' => $value->id]) }}">{{ $value->Instrument_no }}</a>
                            </td>
                            <td class="text-center " style="font-size:10px">
                                <a class="record-operational-title record-instrument-link" href="{{ route('operational.detail', ['module' => 'calibration', 'id' => $value->id]) }}">{{ $value->Instrument_desc ?: 'View instrument details' }}</a>
                            </td>
                            <td class="text-center " style="font-size:10px">
                                <em class="text-muted" style="font-size:10px">
                                    @if(is_numeric($value->Department))
                                    @foreach($departments as $dep)
                                    @if($value->Department==$dep->id)
                                    {{$dep->departmentname}}
                                    @break
                                    @endif
                                    @endforeach
                                    @else
                                    {{$value->Department }}
                                    @endif
                                </em>
                            </td>
                            <td class="text-center" style="font-size:10px">
                                <em class="text-muted">{{$value->Holder}}</em>
                            </td>
                            <td class="text-center " style="font-size:10px">
                                <em class="text-muted" style="font-size:10px">{{ $value->Capacity }}</em>
                            </td>
                            <td class="text-center " style="font-size:10px">
                                <em class="text-muted" style="font-size:10px">{{ $value->Type }}</em>
                            </td>
                            @if(($value->Type=='Internal') || ($value->Type=='INTERNAL') || ($value->Type=='internal'))
                            <td class="text-center " style="font-size:10px">
                                <em class="text-muted" style="font-size:10px">--</em>
                            </td>
                            @elseif(($value->Type=='External') || ($value->Type=='EXTERNAL') || ($value->Type=='external'))
                            <td class="text-center " style="font-size:10px">
                                <em class="text-muted" style="font-size:10px">{{ $value->Agency }}</em>
                            </td>
                            @endif
                            <td class="text-center " style="font-size:10px">
                                <em class="text-muted" style="font-size:10px">{{ $value->Frequency }}</em>
                            </td>
                            <td class="text-center " style="font-size:10px">
                                <em class="text-muted" style="font-size:10px">
                                    @if($value->Duedate=="1970-01-01")
                                    &nbsp;&nbsp;
                                    @else
                                    {{ $dudateval }}
                                    @endif
                                </em>
                            </td>
                            <td class="text-center" style="font-size:10px">
                                @if($value->Status == \App\Calibration_instrument::UNDER_CALIBRATION_STATUS)
                                    @include('shared.tables.workflow-status', ['workflowStatus' => 'Under Calibration', 'workflowTone' => 'active'])
                                @else
                                    @if($value->Duedate==NULL)
                                        @include('shared.tables.workflow-status', ['workflowStatus' => 'Not Calibrated', 'workflowTone' => 'neutral'])
                                    @elseif($value->Duedate<$today_dt || $value->Status=="Expired")
                                        <?php // echo App\Http\Controllers\CalibrationController::statusExpired($value->Duedate);?>
                                        @include('shared.tables.workflow-status', ['workflowStatus' => 'Expired', 'workflowTone' => 'danger'])
                                    @elseif($neartoexpiry<=$today_dt || $value->Status=="Near to expiry")
                                        <?php // echo App\Http\Controllers\CalibrationController::statusNeartoexpiry($value->Duedate);?>
                                        @include('shared.tables.workflow-status', ['workflowStatus' => 'Near to expiry', 'workflowTone' => 'warning'])
                                    @elseif($value->Duedate>$today_dt || $value->Status=="Calibrated")
                                        <?php // echo App\Http\Controllers\CalibrationController::statusCalibrated($value->Duedate);?>
                                        @include('shared.tables.workflow-status', ['workflowStatus' => 'Calibrated', 'workflowTone' => 'success'])
                                    @endif
                                @endif
                            </td>
                            <td class="text-center" style="font-size:10px">
                                <?php $id=$value->id; $insno=$value->Instrument_no;?>
                                <div class="btn-group m-auto d-flex justify-content-center">
                                    <a href="#" class="btn btn-sm btn-alt-primary register-action-menu" data-toggle="dropdown" data-placement="top" title="Actions" aria-label="Actions" id="drop{{$id}}">
                                        <i class="fa fa-fw fa-ellipsis-v" style="font-size:10px;cursor:pointer"></i>
                                    </a>
                                    <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark" id="dropdownMenu{{ $id }}">
                                        @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->calibration($value, count($mr)>0, Gate::allows('edit-calibration'), $today_dt), 'workflowActionClass' => 'dropdown-item'])
                                        @if(count($mr)>0)
                                            @if(strcasecmp((string) $value->Type, 'Internal') === 0)
                                                <a href="{{ url('user/calibration/cal_log?val='.$value->id) }}" class="dropdown-item">Calibration log</a>
                                                <a href="{{ url('user/calibration/intrep?val='.$value->id) }}" class="dropdown-item">Internal calibration</a>
                                            @elseif(strcasecmp((string) $value->Type, 'External') === 0)
                                                <a href="{{ url('user/calibration/cal_logext?val='.$value->id) }}" class="dropdown-item">Calibration log</a>
                                            @endif
                                        @endif
                                    </div>
                                    <a href="#" class="btn btn-sm btn-alt-primary register-view-button" data-id="{{ $value->id }}" data-toggle="tooltip" data-placement="top" title="View" aria-haspopup="dialog" aria-label="View {{ $value->Instrument_no }}" onclick="ViewBtn({{$value->id}})">
                                        <i class="far fa-eye text-center " style="font-size:10px;cursor:pointer"></i>
                                    </a>

                                </div>
                                <div id="viewModal{{$value->id}}" class="modal fade risk-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="calibration-quick-title-{{ $value->id }}">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            @include('user.record-workflow.quick-view-heading', ['quickViewLabel' => 'Instrument details', 'quickViewTitle' => $value->Instrument_no ?: 'Instrument details', 'quickViewTitleId' => 'calibration-quick-title-' . $value->id])
                                            <div class="modal-body rq-body record-quick-view-body">
                                            @include('user.calibration._instrument-image')
                                            <section class="rq-section"><h3>Instrument overview</h3><dl class="rq-facts rq-operational-facts">
                                                <div>
                                                    <dt>Instrument number</dt>
                                                    <dd><span class="module-record-reference">{{ $value->Instrument_no }}</span></dd>
                                                </div>
                                                <div class="rq-wide">
                                                    <dt>Description</dt>
                                                    <dd>{!! nl2br(e($value->Instrument_desc)) !!}</dd>
                                                </div>
                                                <div>
                                                    <dt>Department</dt>
                                                    <dd>
                                                        @if(is_numeric($value->Department))
                                                        @foreach($departments as $dep)
                                                        @if($value->Department==$dep->id)
                                                        {{$dep->departmentname}}
                                                        @break
                                                        @endif
                                                        @endforeach
                                                        @else
                                                        {{$value->Department }}
                                                        @endif
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt>Custodian or location</dt>
                                                    <dd>{{ $value->Holder}}</dd>
                                                </div>
                                                <div>
                                                    <dt>Instrument manufacturer</dt>
                                                    <dd>{{ $value->Instru_Manufacturer === 'no value' ? '—' : ($value->Instru_Manufacturer ?? '—') }}</dd>
                                                </div>
                                                <div>
                                                    <dt>Least count</dt>
                                                    <dd>{{ $value->least_count ?? '—' }}</dd>
                                                </div>
                                                <div>
                                                    <dt>Standard edition</dt>
                                                    <dd>{{ $value->standard_edition ?? '—' }}</dd>
                                                </div>
                                                <div>
                                                    <dt>Acceptance criteria</dt>
                                                    <dd>{{ $value->acceptance_criteria ?? '—' }}</dd>
                                                </div>
                                                <div>
                                                    <dt>Type</dt>
                                                    <dd>{{ $value->Type}}</dd>
                                                </div>
                                                <div>
                                                    <dt>Measuring range</dt>
                                                    <dd>{{ $value->Capacity}}</dd>
                                                </div>
                                                <div>
                                                    <dt>Calibration procedure</dt>
                                                    <dd><?php echo nl2br($value->Calib_procedure)?></dd>
                                                </div>
                                                @if(($value->Type=='Internal') || ($value->Type=='INTERNAL') || ($value->Type=='internal'))
                                                <div>
                                                    <dt>Calibration provider</dt>
                                                    <dd>--</dd>
                                                </div>
                                                @elseif(($value->Type=='External') || ($value->Type=='EXTERNAL') || ($value->Type=='external'))
                                                <div>
                                                    <dt>Calibration provider</dt>
                                                    <dd>{{$value->Agency}}</dd>
                                                </div>
                                                <div class="rq-wide">
                                                    <dt>Attachments</dt>
                                                    <dd>
                                                        @if($value->extfile!=NULL)
                                                        <div class="col-sm-8">
                                                            <button type="button" class="btn btn-outline-primary record-attachment-button" data-toggle="modal"  data-id="{{ $value->id }}" data-target="#viewModal4{{$value->id}}"><strong>View Attachments</strong></button>
                                                            <div id="viewModal4{{$value->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                                                <div class="modal-dialog modal-lg">
                                                                    <div class="modal-content">
                                                                        <div class="modal-header">
                                                                            <h3 class="modal-title">Attachments</h3>
                                                                        </div>
                                                                        <table class="table table-responsive table-hover table-bordered table-striped" style="font-size:100%;font-family: Arial, Helvetica, sans-serif">
                                                                            <div class="row justify-content-center">
                                                                                <thead>
                                                                                    <tr class="table-secondary">
                                                                                        <th>Attachments</th>
                                                                                        <th></th>
                                                                                    </tr>
                                                                                </thead>
                                                                                <tbody>
                                                                                    <tr>

                                                                                        <td
                                                                                            style="font-size:15px;width: 100%;">
                                                                                            {{$value->extfile}}</td>
                                                                                        <td><a style="margin-left:70px;font-size:11px;width: 80px;"
                                                                                                class="btn btn-success"
                                                                                                href="{{asset("storage/calibration/" . rawurlencode($value->extfile))}}"
                                                                                                download="{{$value->extfile}}">Download</a>
                                                                                        </td>
                                                                                    </tr>
                                                                                </tbody>
                                                                            </div>
                                                                        </table>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        @else
                                                        <span style="color:red;font-size:13px;">No Attachments</span>
                                                        @endif
                                                    </dd>
                                                </div>
                                                @endif
                                                <div>
                                                    <dt>Calibration frequency</dt>
                                                    <dd>{{$value->Frequency}}</dd>
                                                </div>

                                                <div>
                                                    <dt>Next calibration due</dt>

                                                    <dd>@if($value->Duedate=="1970-01-01")
                                                        &nbsp;&nbsp;
                                                        @else
                                                        {{ $dudateval }}
                                                        @endif
                                                    </dd>
                                                </div>

                                                <div>
                                                    <dt>Status</dt>
                                                    @if($value->Duedate==NULL)
                                                        <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Not Calibrated', 'workflowTone' => 'neutral'])</dd>
                                                    @elseif(($value->Duedate<$today_dt) || ($value->Status=="Expired"))
                                                        <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Expired', 'workflowTone' => 'danger'])</dd>
                                                    @elseif(($neartoexpiry<=$today_dt) || ($value->Status=="Near to expiry"))
                                                        <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Near to expiry', 'workflowTone' => 'warning'])</dd>
                                                    @elseif(($value->Duedate>$today_dt || $value->Status=="Calibrated"))
                                                        <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Calibrated', 'workflowTone' => 'success'])</dd>
                                                    @endif
                                                </div>
                                            </dl></section>
                                            </div>
<footer class="modal-footer rq-footer">
                                                @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->calibration($value, count($mr)>0, Gate::allows('edit-calibration'), $today_dt), 'workflowActionClass' => 'btn rq-button btn-outline-primary'])
                                                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                                                <a href="{{ route('operational.detail', ['module' => 'calibration', 'id' => $value->id]) }}" class="btn rq-button rq-primary">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                                            </footer>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- END Dynamic Table Full -->
</div>
<!-- END Page Content -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
<script>
</script>

<!-- END Main Container -->
<!-- END Footer -->
<!-- Apps Modal -->
<!-- Opens from the modal toggle button in the header -->
<div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps"
    aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="block block-rounded block-themed block-transparent mb-0">
                <div class="block-header bg-primary-dark">
                    <h3 class="block-title">OPTIONS</h3>
                    <div class="block-options">
                        <button type="button" class="btn-block-option" data-dismiss="modal"
                            aria-label="Close">
                            <i class="si si-close"></i>
                        </button>
                    </div>
                </div>
                <div class="block-content block-content-full">
                    <div class="row gutters-tiny">

                        <div class="col-6">
                            <!-- Products -->
                            <a class="block block-rounded block-link-shadow bg-body"
                                href="/user/calibrationmgmt">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="far fa-list-alt fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        <br> Register
                                    </p>
                                </div>
                            </a>
                            <!-- END Products -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
<!-- END Apps Modal -->
@endsection
<script>
    function ViewBtn(id) {
        $('#viewModal' + id).modal('show');
    }
</script>

@section('sideitem')
@if(Gate::allows('delete-calibration') || Gate::allows('delete-all'))
<div class="input-group input-group-sm ml-2">
    <button type="button" class="btn btn-sm btn-dual" id="del" data-calibration-delete="{{ route('deletecal') }}" value=id[]>
        <i class="fas fa-1x fa-trash" style="color:red;"></i>
    </button>
</div>
@endif
@endsection