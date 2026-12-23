@extends('pages.datatables')
@section('record-workflow-module', 'calibration')
@section('record-workflow-title', 'Instrument register')
@section('record-workflow-register', 'true')
@php
    $combinedTab = request()->query('tab') === 'all';
    $externalTab = $combinedTab || request()->query('tab') === 'ext'
        || (!request()->has('tab') && $internal_datas->isEmpty() && $external_datas->isNotEmpty());
@endphp
@section('record-workflow-register-navigation')
@if($combinedTab)
<div class="nav record-workflow-register-tabs" aria-label="Instrument registers">
    <a class="active" aria-current="page" href="{{ request()->fullUrlWithQuery(['tab' => 'all']) }}">All calibration</a>
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'int']) }}">Internal</a>
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'ext']) }}">External</a>
</div>
@else
<div class="nav record-workflow-register-tabs" role="tablist" aria-label="Instrument registers">
    <a class="{{ $externalTab ? '' : 'active' }}" id="internal-tab" data-toggle="tab"
       role="tab" aria-controls="btabs-alt-static-home" aria-selected="{{ $externalTab ? 'false' : 'true' }}"
       href="#btabs-alt-static-home">Internal</a>
    <a class="{{ $externalTab ? 'active' : '' }}" id="external-tab" data-toggle="tab"
       role="tab" aria-controls="btabs-alt-static-profile" aria-selected="{{ $externalTab ? 'true' : 'false' }}"
       href="#btabs-alt-static-profile">External</a>
</div>
@endif
@endsection
@section('exportadd')
<div @if($combinedTab) hidden @endif class="under-calibration-wrap {{ $externalTab ? '' : 'd-none' }}" data-record-table-actions>
    <div class="dropdown">
        <button type="button" class="btn register-toolbar-trigger" id="calibration-status-menu"
                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            Change Status <i class="fas fa-chevron-down" aria-hidden="true"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="calibration-status-menu">
            <a href="#" class="dropdown-item js-change-to-under" data-status="{{ \App\Calibration_instrument::UNDER_CALIBRATION_STATUS }}" data-route="{{ route('calibration.change.status') }}">
                Under Calibration
            </a>
            <a href="#" class="dropdown-item js-change-to-obsolete" data-route="{{ route('calibration.change.status.obsolete') }}">
                Obsolete
            </a>
        </div>
    </div>
</div>



@can('add-calibration')
    <a href="{{ route('calibration.import') }}" class="btn btn-outline-primary risk-header-button">
        <i class="fa fa-upload" aria-hidden="true"></i> Import instruments
    </a>
@endcan
<div class="input-group input-group-sm">
    <button type="button" id="addCalibration"  class="btn btn-primary register-add risk-header-button">
        <i class="fa fa-plus" aria-hidden="true"></i> Add instrument
    </button>
</div>
@endsection
@section('content')
<style>
    .scrollable {
        height: 100%;
        overflow-x: scroll;
        overflow-y: scroll;
    }
    .breadcrumb > li + li:before {
        display: none !important;
    }
    .breadcrumb {
        font-size: 15px;
        padding: 0.75rem 1.25rem;
        background: #F6F7F9;
        border-bottom-right-radius: 0;
        border-bottom-left-radius: 0;
    }
    .breadcrumb li:first-child {
        font-size: 1rem;
        text-transform: uppercase;
    }
    .breadcrumb li:last-child {
        font-size: 1rem;
        color: gray;
    }
    .tag-style {
        display:block;
        font-size:9px;
        color:#555;
        background:#f2f2f2;
        padding:2px 6px;
        border-radius:4px;
        margin-top:2px;"
    }
</style>


    <div class="content" style="width:100%">

        <div class="block block-rounded">
            <div class="block-content block-content-full">
                <div class="container-fluid">
                    <div class="flash-msg">
                        @if(Session::has('errmsg'))
                            <div class="alert alert-danger">
                                <a class="close" data-dismiss="alert">×</a>
                                {!!Session::get('errmsg')!!}
                            </div>
                        @endif
                        @if(Session::has('msg'))
                            <div class="alert alert-success">
                                <a class="close close-org" data-dismiss="alert">×</a>
                                {!!Session::get('msg')!!}
                            </div>
                        @endif
                        <!-- <div class="alert alert-success" id="delmessage" style="display:none;">
                            <a class="close close-org" data-dismiss="alert">×</a>
                                Instrument details deleted successfully
                        </div> -->

                        @if (session('delete_success'))
                            <div id="delmessage" class="alert alert-success">
                                {{ session('delete_success') }}
                            </div>
                        @endif
                    </div>
                </div>
                @php
                    $isEditAble = Gate::allows('edit-calibration');
                @endphp
                <div class="block-content tab-content">
                    @unless($combinedTab)
                    <!-- Internal tab starts -->
                    <div class="tab-pane {{ $externalTab ? '' : 'active' }}"
                         id="btabs-alt-static-home" role="tabpanel" aria-labelledby="internal-tab">
                       <div class="table-responsive scrollable" style="height:550px;" id="content">
                            <table class="table table-bordered table-striped table-vcenter record-register-table" data-operational-register="instruments" data-calibration-export-tab="Internal Calibration"
                                   data-calibration-export-filters="{{ json_encode((!empty($selectedStatus) ? ['Status' => $selectedStatus] : []) + ($registerFilters ?? [])) }}" id="tabledata_int">
                                <thead style="position: sticky; top: 0;z-index:5;background-color:#ffffff;">
                                    <tr>
                                        <th style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1px;vertical-align: middle;" data-orderable="false" data-searchable="false"></th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1px;vertical-align: middle;" data-record-column="reference" data-record-ai-column="reference" data-visible="false" data-orderable="false" data-record-legacy-reference data-calibration-record-id>Record ID</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1px;vertical-align: middle;" data-record-instrument-number>{{$calibrationFieldRules['Instrument_no']['field_display_label']}}</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 25%;position:sticky;top:-1px;vertical-align: middle;" data-record-column="title">{{$calibrationFieldRules['Instrument_desc']['field_display_label']}}</th>
                                        <th data-orderable="false" data-visible="false" data-calibration-detail-column class="text-center" style="font-size:10px;text-transform:capitalize;width: 25%;position:sticky;top:-1px;vertical-align: middle;">{{$calibrationFieldRules['Instru_Manufacturer']['field_display_label']}}</th>
                                        <th data-orderable="false" class="text-center" style="font-size:10px;text-transform:capitalize;width: 15%;position:sticky;top:-1px;vertical-align: middle;">Department</th>
                                        <th data-orderable="false" data-record-column-filter class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;vertical-align: middle;">{{$calibrationFieldRules['Holder']['field_display_label']}}</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;vertical-align: middle;">{{$calibrationFieldRules['Capacity']['field_display_label']}}</th>
                                        <th data-orderable="false" data-visible="false" data-calibration-detail-column class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;vertical-align: middle;">Least count</th>
                                        <th data-orderable="false" data-visible="false" data-calibration-detail-column class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;vertical-align: middle;">Standard edition</th>
                                        <th data-orderable="false" data-visible="false" data-calibration-detail-column class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;vertical-align: middle;">Acceptance criteria</th>
                                        <th class="text-center"
                                            id="frequency_int_selectData"
                                            data-orderable="false"
                                            style="font-size:10px;width: 5%;text-transform:capitalize;position:sticky;top:-1px">Calibration frequency</th>
                                        <th class="text-center"
                                            id="dateofcal_int_selectData"
                                            data-orderable="false"
                                            style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1px">Calibration date</th>
                                        <th class="text-center"
                                            id="duedate_int_selectData"
                                            data-orderable="false"
                                            style="font-size:10px;width: 20%;text-transform:capitalize;position:sticky;top:-1px">Next calibration due</th>
                                        <th class="text-center"
                                            id="status_int_selectData"
                                            data-orderable="false"
                                            style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1px">Status</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;width:10%;vertical-align: middle;" data-orderable="false" data-searchable="false">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(count($internal_datas)>0)
                                    @foreach($internal_datas as $key => $value)
                                    @php
                                        $duedate= $value->Duedate;
                                        $ddate = date('Y-m-d',strtotime($duedate));
                                        $dudat = explode('-',$ddate);
                                        $dudateval = $duedate == NULL ? NULL : $dudat[2]."-".$dudat[1]."-".$dudat[0];
                                        $neartoexpiry=date('Y-m-d',strtotime($duedate. ' - 30 days'));
                                        $today_dt=date("Y-m-d");
                                        $rowCalibrationFieldRules = \App\Helpers\Calibration\CalibrationFormConfigurationHelper::fieldsForRecord((string) $value->calibration_field_rules);
                                    @endphp
                                    <tr id={{"row_int_".$value->id}}>
                                        <td><input class="checkbox" type="checkbox" id="{{ $value->id}}" name="id[]"></td>
                                        <td class="text-center " style="font-size:10px;height:70px;"><span class="module-record-reference" data-calibration-record-id>{{ sprintf('CAL-%06d', $value->id) }}</span></td>
                                        <td class="text-center " style="font-size:10px">
                                            <a class="module-record-reference" href="{{ route('operational.detail', ['module' => 'calibration', 'id' => $value->id]) }}">{{ $value->Instrument_no }}</a>
                                            @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Instrument_no', 'Instrument number');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <a class="record-operational-title record-instrument-link" href="{{ route('operational.detail', ['module' => 'calibration', 'id' => $value->id]) }}">{{ $value->Instrument_desc ?: 'View instrument details' }}</a>
                                            @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Instrument_desc', 'Instrument description');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">{{ $value->Instru_Manufacturer=='no value'?'--': $value->Instru_Manufacturer}}</span>
                                            @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Instru_Manufacturer', 'Instrument manufacturer');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">
                                                {{ $value->departmentLabel() }}
                                            </span>
                                        </td>
                                        <td class="text-center" style="font-size:10px">
                                            <span>{{$value->Holder}}</span>
                                            @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Holder', 'Custodian or location');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">{{ $value->Capacity }}</span>
                                            @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Capacity', 'Measuring range');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">{{ $value->least_count?$value->least_count:'--' }}</span>
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">{{ $value->standard_edition?$value->standard_edition:'--' }}</span>
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">{{ $value->acceptance_criteria?$value->acceptance_criteria:'--' }}</span>
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">
                                                {{ $value->Frequency }}
                                            </span>

                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">
                                                {{$value->dateofcal==""?'--':\App\Helpers\Calibration\CalibrationDate::display($value->dateofcal, '--')}}
                                            </span>
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">
                                            {{$value->Duedate==""?'--':\App\Helpers\Calibration\CalibrationDate::display($value->Duedate, '--')}}
                                            </span>
                                        </td>
                                        <td class="text-center" style="font-size:10px">
                                            @if($value->Status == \App\Calibration_instrument::UNDER_CALIBRATION_STATUS)
                                                @include('shared.tables.workflow-status', ['workflowStatus' => 'Under Calibration', 'workflowTone' => 'active'])
                                            @else
                                                @if($value->Duedate==NULL)
                                                    @include('shared.tables.workflow-status', ['workflowStatus' => 'Not Calibrated', 'workflowTone' => 'neutral'])
                                                @elseif($value->Status=="Expired")
                                                    @include('shared.tables.workflow-status', ['workflowStatus' => 'Expired', 'workflowTone' => 'danger'])
                                                    <?php
                                    //                                                 echo App\Http\Controllers\CalibrationController::statusExpired($value->Duedate);?>
                                                @elseif($value->Status=="Near to expiry")
                                                    <?php
                                        //                                                 echo App\Http\Controllers\CalibrationController::statusNeartoexpiry($value->Duedate);?>
                                                    @include('shared.tables.workflow-status', ['workflowStatus' => 'Near to expiry', 'workflowTone' => 'warning'])
                                                @elseif($value->Status=="Calibrated")
                                                    <?php
                                                        //                                                 echo App\Http\Controllers\CalibrationController::statusCalibrated($value->Duedate);?>
                                                    @include('shared.tables.workflow-status', ['workflowStatus' => 'Calibrated', 'workflowTone' => 'success'])
                                                @endif
                                            @endif
                                        </td>
                                        <div class="dropdown font-size-sm">
                                            <?php $id=$value->id;
                                            $insno=$value->Instrument_no?>

                                            <td class="text-center" style="font-size:10px">
                                                <div class="btn-group m-auto d-flex justify-content-center">
                                                    <a href="#" class="btn btn-sm btn-alt-primary register-action-menu" data-toggle="dropdown" data-placement="top" title="Actions" aria-label="Actions" id="drop{{$value->id}}">
                                                        <i class="fa fa-fw fa-ellipsis-v" style="font-size:10px;cursor:pointer"></i>
                                                    </a>
                                                    <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark" id="dropdownMenu{{ $value->id }}">
                                                        @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->calibration($value, count($mr)>0, $isEditAble, $today_dt), 'workflowActionClass' => 'dropdown-item'])
                                                        @if(count($mr)>0)
                                                            @if(strcasecmp((string) $value->Type, 'Internal') === 0)
                                                                <a href="{{ url('user/calibration/cal_log?val='.$value->id) }}" class="dropdown-item">Calibration log</a>
                                                                <a href="{{ url('user/calibration/intrep?val='.$value->id) }}" class="dropdown-item">Internal calibration</a>
                                                            @elseif(strcasecmp((string) $value->Type, 'External') === 0)
                                                                <a href="{{ url('user/calibration/cal_logext?val='.$value->id) }}" class="dropdown-item">Calibration log</a>
                                                            @endif
                                                        @endif
                                                    </div>
                                                    <a href="#" data-route="{{$value->id}}" class="btn btn-sm btn-alt-primary register-view-button btn-view-detail" data-type='internal' data-id="{{ $value->id }}" data-toggle="tooltip" data-placement="top" title="View">
                                                        <i class="far fa-eye text-center " style="font-size:10px;cursor:pointer"></i>
                                                    </a>

                                                </div>
                                            </td>
                                        </div>
                                    </tr>
                                    @endforeach
                                    @endif
                                </tbody>
                            </table>
                       </div>
                    </div>
                    <!-- Ends Internal tab  -->
                    @endunless
                    <!-- External tab starts -->
                    <div class="tab-pane {{ $externalTab ? 'active' : '' }}"
                         id="btabs-alt-static-profile" role="tabpanel" aria-label="{{ $combinedTab ? 'All calibration' : 'External calibration' }}">
                        <div class="table-responsive scrollable" style="height:550px;">
                            <table class="table table-bordered table-striped table-vcenter record-register-table" data-operational-register="instruments" data-calibration-export-tab="{{ $combinedTab ? 'All calibration' : 'External Calibration' }}"
                                   data-calibration-export-filters="{{ json_encode((!empty($selectedStatus) ? ['Status' => $selectedStatus] : []) + ($registerFilters ?? [])) }}" id="{{ $combinedTab ? 'tabledata_all' : 'tabledata_ext' }}">
                                <thead style="position: sticky; top: 0;z-index:5;background-color:#ffffff;">
                                    <tr>
                                        <th style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1px;vertical-align: middle;" data-orderable="false" data-searchable="false"></th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1px;vertical-align: middle;" data-record-column="reference" data-record-ai-column="reference" data-visible="false" data-orderable="false" data-record-legacy-reference data-calibration-record-id>Record ID</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1px;vertical-align: middle;" data-record-instrument-number>{{$calibrationFieldRules['Instrument_no']['field_display_label']}}</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 25%;position:sticky;top:-1px;vertical-align: middle;" data-record-column="title">{{$calibrationFieldRules['Instrument_desc']['field_display_label']}}</th>
                                        <th data-orderable="false" data-visible="false" data-calibration-detail-column class="text-center" style="font-size:10px;text-transform:capitalize;width: 100px;position:sticky;top:-1px;vertical-align: middle;">{{$calibrationFieldRules['Instru_Manufacturer']['field_display_label']}}</th>
                                        <th data-orderable="false" class="text-center" style="font-size:10px;text-transform:capitalize;width: 15%;position:sticky;top:-1px;vertical-align: middle;">Department</th>
                                        <th data-orderable="false" data-record-column-filter class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;vertical-align: middle;">{{$calibrationFieldRules['Holder']['field_display_label']}}</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;vertical-align: middle;">{{$calibrationFieldRules['Capacity']['field_display_label']}}</th>
                                        <th data-orderable="false" data-visible="false" data-calibration-detail-column class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;vertical-align: middle;">Least count</th>
                                        <th data-orderable="false" data-record-column-filter class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1px;vertical-align: middle;">{{$calibrationFieldRules['Agency']['field_display_label']}}</th>
                                        <th class="text-center"
                                            id="frequency_ext_selectData"
                                            data-orderable="false"
                                            style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1px">Calibration frequency</th>
                                        <th class="text-center"
                                            id="dateofcal_ext_selectData"
                                            data-orderable="false"
                                            style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1px">Calibration date</th>
                                        <th class="text-center"
                                            id="duedate_ext_selectData"
                                            data-orderable="false"
                                            style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1px">Next calibration due</th>
                                        <th class="text-center" style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1px">Certificate number</th>
                                        <th class="text-center"
                                            id="status_ext_selectData"
                                            data-orderable="false"
                                            style="font-size:10px;width: 10%;text-transform:capitalize;position:sticky;top:-1px">Status</th>
                                        @if($combinedTab)<th data-orderable="false" data-record-column-filter>Calibration type</th>@endif
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;width:10%;" data-orderable="false" data-searchable="false">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(($combinedTab ? $combined_datas : $external_datas) as $key => $value)
                                    @php
                                        $duedate= $value->Duedate;
                                        $ddate = date('Y-m-d',strtotime($duedate));
                                        $dudat = explode('-',$ddate);
                                        $dudateval = $duedate == NULL ? NULL : $dudat[2]."-".$dudat[1]."-".$dudat[0];
                                        $neartoexpiry=date('Y-m-d',strtotime($duedate. ' - 30 days'));
                                        $today_dt=date("Y-m-d");
                                        $rowCalibrationFieldRules = \App\Helpers\Calibration\CalibrationFormConfigurationHelper::fieldsForRecord((string) $value->calibration_field_rules);
                                    @endphp
                                    <tr id="row_ext_{{ $value->id }}">
                                        <td><input class="checkbox external-item" type="checkbox"
                                                   @unless($combinedTab) data-calibration-id="{{ $value->id }}" @endunless
                                                   id="{{ $value->id}}" name="id[]" {{$value->Status=='Obsolete' ? 'disabled' : ''}}></td>
                                        <td class="text-center " style="font-size:10px;height:70px;"><span class="module-record-reference" data-calibration-record-id>{{ sprintf('CAL-%06d', $value->id) }}</span></td>
                                        <td class="text-center " style="font-size:10px">
                                            <a class="module-record-reference" href="{{ route('operational.detail', ['module' => 'calibration', 'id' => $value->id]) }}">{{ $value->Instrument_no }}</a>
                                            @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Instrument_no', 'Instrument number');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <a class="record-operational-title record-instrument-link" href="{{ route('operational.detail', ['module' => 'calibration', 'id' => $value->id]) }}">{{ $value->Instrument_desc ?: 'View instrument details' }}</a>
                                             @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Instrument_desc', 'Instrument description');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">{{ $value->Instru_Manufacturer=='no value'?'--': $value->Instru_Manufacturer}}</span>
                                            @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Instru_Manufacturer', 'Instrument manufacturer');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">
                                                {{ $value->departmentLabel() }}
                                            </span>
                                        </td>
                                        <td class="text-center" style="font-size:10px">
                                            <span>{{$value->Holder}}</span>
                                            @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Holder', 'Custodian or location');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">{{ $value->Capacity }}</span>
                                            @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Capacity', 'Measuring range');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">{{ $value->least_count?$value->least_count:'--' }}</span>
                                        </td>
                                        @if(($value->Type=='Internal') || ($value->Type=='INTERNAL') || ($value->Type=='internal'))
                                        <td class="text-center " style="font-size:10px">
                                            <span class="text-muted" style="font-size:10px">--</span>
                                        </td>
                                        @elseif(($value->Type=='External') || ($value->Type=='EXTERNAL') || ($value->Type=='external'))
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">{{ $value->Agency }}</span>
                                            @php
                                                $tag = App\Helpers\Calibration\CalibrationFormConfigurationHelper::getTag($rowCalibrationFieldRules, $calibrationFieldRules,  'Agency', 'Calibration agency');
                                            @endphp
                                            @if ($tag)
                                                <span class="tag-style" title="{{ $tag }}">{{$tag}}</span>
                                            @endif
                                        </td>
                                        @endif
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">{{ $value->Frequency }}</span>

                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">
                                             {{$value->dateofcal==""?'--':\App\Helpers\Calibration\CalibrationDate::display($value->dateofcal, '--')}}
                                            </span>
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">
                                             {{$value->Duedate==""?'--':\App\Helpers\Calibration\CalibrationDate::display($value->Duedate, '--')}}
                                            </span>
                                        </td>
                                        <td class="text-center " style="font-size:10px">
                                            <span style="font-size:10px">
                                                @php
                                                  $reportno = $value->calibrationExternalReportNo ? $value->calibrationExternalReportNo->Report_no : '';
                                                @endphp
                                                {{$reportno?$reportno:'-'}}
                                            </span>
                                        </td>
                                        <td class="text-center" style="font-size:10px">
                                            @if($value->Status == \App\Calibration_instrument::UNDER_CALIBRATION_STATUS)
                                            @include('shared.tables.workflow-status', ['workflowStatus' => 'Under Calibration', 'workflowTone' => 'active'])
                                            @elseif($value->Status == 'Obsolete')
                                                <span class="badge" style="font-size:10px;background-color:darkgray;color:#fff">Obsolete</span>
                                            @else
                                                @if($value->Duedate==NULL)
                                                @include('shared.tables.workflow-status', ['workflowStatus' => 'Not Calibrated', 'workflowTone' => 'neutral'])
                                                @elseif($value->Duedate<$today_dt || $value->Status=="Expired")
                                                <?php
                                                // echo App\Http\Controllers\CalibrationController::statusExpired($value->Duedate);?>
                                                @include('shared.tables.workflow-status', ['workflowStatus' => 'Expired', 'workflowTone' => 'danger'])
                                                @elseif($neartoexpiry<=$today_dt || $value->Status=="Near to expiry")
                                                <?php
                                                // echo App\Http\Controllers\CalibrationController::statusNeartoexpiry($value->Duedate);?>
                                                @include('shared.tables.workflow-status', ['workflowStatus' => 'Near to expiry', 'workflowTone' => 'warning'])
                                                @elseif($value->Duedate>$today_dt || $value->Status=="Calibrated")
                                                <?php
                                                // echo App\Http\Controllers\CalibrationController::statusCalibrated($value->Duedate);?>
                                                @include('shared.tables.workflow-status', ['workflowStatus' => 'Calibrated', 'workflowTone' => 'success'])
                                                @endif
                                            @endif
                                        </td>
                                        @if($combinedTab)<td>{{ ucfirst(strtolower(trim($value->Type))) }}</td>@endif
                                        <td>
                                            <?php $id=$value->id;
                                            $insno=$value->Instrument_no?>

                                            <div class="btn-group m-auto d-flex justify-content-center">
                                                <a href="#" class="btn btn-sm btn-alt-primary register-action-menu" data-toggle="dropdown" data-placement="top" title="Actions" aria-label="Actions" id="drop{{$value->id}}">
                                                    <i class="fa fa-fw fa-ellipsis-v" style="font-size:10px;cursor:pointer;"></i>
                                                </a>
                                                <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark" id="dropdownMenu{{ $value->id }}">
                                                    @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->calibration($value, count($mr)>0, $isEditAble, $today_dt), 'workflowActionClass' => 'dropdown-item'])
                                                    @if(count($mr)>0)
                                                        @if(strcasecmp((string) $value->Type, 'Internal') === 0)
                                                            <a href="{{ url('user/calibration/cal_log?val='.$value->id) }}" class="dropdown-item">Calibration log</a>
                                                            <a href="{{ url('user/calibration/intrep?val='.$value->id) }}" class="dropdown-item">Internal calibration</a>
                                                        @elseif(strcasecmp((string) $value->Type, 'External') === 0)
                                                            <a href="{{ url('user/calibration/cal_logext?val='.$value->id) }}" class="dropdown-item">Calibration log</a>
                                                        @endif
                                                    @endif
                                                </div>
                                                <a href="#" data-route="{{$value->id}}" class="btn btn-sm btn-alt-primary register-view-button btn-view-detail" data-type="{{ strtolower(trim($value->Type)) }}" data-id="{{ $value->id }}" data-toggle="tooltip" data-placement="top" title="View">
                                                    <i class="far fa-eye text-center " style="font-size:10px;cursor:pointer"></i>
                                                </a>

                                                @if(strcasecmp((string) $value->Type, 'External') === 0)
                                                <a href="#" class="btn btn-sm btn-alt-primary btn-add-attachment {{$value->Status=='Obsolete' ? 'disabled' : ''}}" data-id="{{ $value->id }}"
                                                    data-toggle="modal" data-placement="top"
                                                    data-target="#addattachmentsModal">
                                                    <span data-toggle="tooltip" title="Click here to add attachments">
                                                        <i class="fa fa-cloud-upload-alt text-center " style="font-size:10px;cursor:pointer" ></i>
                                                    </span>
                                                </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                       </div>
                    </div>
                     <!-- Ends External tab  -->
                </div>
            </div>
        </div>
    </div>
<div class="calibration-area"></div>
<div class="addattachments-div"></div>


<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
@php
    $addCalibration = Gate::allows('add-calibration');
@endphp
<script>
    $('#addCalibration').click(function() {
        var addC = "{{$addCalibration}}";
        if (addC) {
            window.location.href = "{{url('/user/calibration/addinstruments')}}";
        } else {
            Swal.fire({
                title: 'Warning!',
                text: 'You are not authorized to perform this action. Please contact the admins.',
                icon: 'warning'
            });
        }
    });
</script>
<script>
    $(document).ready(function () {
        setTimeout(function () {
            $('.flash-msg .alert').fadeOut('slow', function () {
                $(this).remove();
            });
        }, 5000);
    });
</script>
<script>
    $('body').on('click', '.btn-view-detail', function () {
        const id = $(this).attr('data-route');
        const type = $(this).attr('data-type');
        $.ajax({
            url : window.location.protocol + "//" + window.location.host +`/user/calibration/${id}/${type}/show`,
            type: 'GET',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (data) {
                if (data.success) {
                    $('.calibration-area').html(data.view)
                    const modalEle = $(`#viewModal`);
                    modalEle.modal('show');
                } else {
                    alert('Data is not found');
                }
            },
            error: function () {
                alert('Handle error');
            }
        });
    }).on('click','.btn-add-attachment', function (e) {
        const id = $(this).attr('data-id');
        const pagename = 'register';
        e.preventDefault();
        e.stopPropagation();
        $.ajax({
            url : window.location.protocol + "//" + window.location.host +`/user/calibration/${id}/${pagename}/add-attachment`,
            type: 'GET',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (data) {
                if (data.success) {
                    $('.addattachments-div').html(data.view)
                    const modalEle = $(`#addattachmentsModal`);
                    modalEle.modal('show');
                } else {
                    alert('Data is not found');
                }
            },
            error: function () {
                alert('Handle error');
            }
        });
    });
</script>
    <script>
            $(document).ready(function () {
                setTimeout(function () {
                    $('#delmessage').fadeOut('slow');
                }, 2000);
            });

        function autoResizeDiv(height) {
                document.querySelectorAll('.scrollable').forEach(table => { table.style.height = height + 'px'; });
            }
            window.onresize = autoResizeDiv;
            autoResizeDiv(window.innerHeight - 100);

    //-------------------external add attachment starts----------------//
    let CSRF_TOKEN = "";
            window.onload = function() {
                CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
            }

            $(document).on('submit', '#add_attachments_ajax', function(e) {
                e.preventDefault();
                let uploadformdata = new FormData(this);
                $.ajax({
                    data: uploadformdata
                    , url: "{{ route('calibration.addexternalattachments')}}"
                    , type: "POST"
                    , contentType: false
                    , processData: false
                    , _token: CSRF_TOKEN
                    , success: function(response) {
                        if (response.status == 200) {
                            $('#addattachmentsuccess').css('display', 'block');
                            setTimeout(function() {
                                returnToInstrument(uploadformdata.get('instrument_main_id'));
                            }, 1000);
                        }
                    },
                    error: function(err) {
                    if (err.status === 500) {
                                var error_text='Internal server error';
                                $.each(err.responseJSON.errors, function(i) {
                                $.each(err.responseJSON.errors[i], function(key, val) {
                                    error_text += '<li style="font-size:12px;">' + val + '</li>';
                              });
                            });
                                $('#attachmentnotupdated').html(error_text);
                                $('#dangeraddattachment').hide();
                                $('#attachmentnotupdated').css('display', 'block');
                        }
                    }
                });

            });


    //-------------------Ends external add attachment------------------//
        $(function () {

            // Function to update the URL parameter
            function updateUrlParameter(param, value) {
                let currentUrl = window.location.href;
                let url = new URL(currentUrl);
                url.searchParams.set(param, value);
                window.history.pushState({ path: url.href }, '', url.href);
            }
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $('#internal-tab, #external-tab').on('shown.bs.tab', function () {
                const external = this.id === 'external-tab';
                $('.under-calibration-wrap').toggleClass('d-none', !external);
                updateUrlParameter('tab', external ? 'ext' : 'int');
            });
            $('body').on('click', '.js-change-to-under', function () {
                const url = $(this).attr('data-route');
                const status = $(this).attr('data-status');
                const targetIds = window.operationalSelectedRows('#tabledata_ext').map(row => row.dataset.calibrationId);

                if(targetIds.length) {
                    Swal.fire({
                        title: 'Are you sure?',
                        text: "Are you sure you want to mark selected instruments as Under Calibration?",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, change it!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $.ajax({
                                url,
                                data: {
                                    'ids': targetIds,
                                    'status': status
                                },
                                type: 'POST',
                                beforeSend: function () {
                                    $('.flash-msg').html('<div class="flash_message alert-primary text-center py-2 my-2">' +
                                        '<span class="fas fa-info"></span> Processing.....</div>')
                                },
                                success: function (data) {
                                    if (data.success) {
                                        let countdown = 5;
                                        const countdownInterval = setInterval(function() {
                                            $('.flash-msg').html('<div class="flash_message alert-success text-center py-2 my-2">' +
                                                '<span class="fas fa-check-circle"></span> Selected instruments marked as Under Calibration successfully. This page will be reloaded after ' + countdown + ' seconds</div>')
                                            countdown--;
                                            if (countdown < 0) {
                                                clearInterval(countdownInterval);
                                                returnToInstrument(targetIds[0], true);
                                            }
                                        }, 1000);
                                    } else {
                                        $('.flash-msg').html('<div class="flash_message alert-danger text-center py-2 my-2">' +
                                            '<span class="fas fa-exclamation-triangle"></span> Change the status failure</div>')
                                    }
                                }
                            });
                        }
                    });

                } else {
                    $('.flash-msg').html('<div class="flash_message alert-danger text-center py-2 my-2">' +
                        '<span class="fas fa-exclamation-triangle"></span> ' +
                        'Please select the item to change the status!</div>');
                    setTimeout(function() {
                        $('.flash-msg .flash_message').fadeOut('slow', function() { $(this).remove(); });
                    }, 2500);
                }
            }).on('click', '.js-change-to-obsolete', function () {
                const url = $(this).attr('data-route');
                const targetIds = window.operationalSelectedRows('#tabledata_ext').map(row => row.dataset.calibrationId);
                if(targetIds.length) {
                    Swal.fire({
                        title: 'Are you sure?',
                        text: "Are you sure you want to mark selected instruments as Obsolete?",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, change it!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $.ajax({
                                url,
                                data: {
                                    'ids': targetIds,
                                },
                                type: 'POST',
                                beforeSend: function () {
                                    $('.flash-msg').html('<div class="flash_message alert-primary text-center py-2 my-2">' +
                                        '<span class="fas fa-info"></span> Processing.....</div>')
                                },
                                success: function (data) {
                                    if (data.success) {
                                        let countdown = 5;
                                        const countdownInterval = setInterval(function() {
                                            $('.flash-msg').html('<div class="flash_message alert-success text-center py-2 my-2">' +
                                                '<span class="fas fa-check-circle"></span> Selected instruments marked as Obsolete successfully. This page will be reloaded after ' + countdown + ' seconds</div>')
                                            countdown--;
                                            if (countdown < 0) {
                                                clearInterval(countdownInterval);
                                                returnToInstrument(targetIds[0], true);
                                            }
                                        }, 1000);
                                    } else {
                                        $('.flash-msg').html('<div class="flash_message alert-danger text-center py-2 my-2">' +
                                            '<span class="fas fa-exclamation-triangle"></span> Change the status failure</div>')
                                    }
                                }
                            })
                        }
                    });
                } else {
                    $('.flash-msg').html('<div class="flash_message alert-danger text-center py-2 my-2">' +
                        '<span class="fas fa-exclamation-triangle"></span> ' +
                        'Please select the item to change the status!</div>');
                    setTimeout(function() {
                        $('.flash-msg .flash_message').fadeOut('slow', function() { $(this).remove(); });
                    }, 2500);
                }
            });
        });
    </script>

    <!-- END Main Container -->
    <!-- END Footer -->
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
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/calibrationmgmt">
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

<script>
    function returnToInstrument(id, statusChanged = false) {
        const url = new URL(statusChanged ? @json(route('calibration.index')) : window.location.href);
        url.searchParams.set('tab', document.querySelector('#tabledata_all') ? 'all' : 'ext');
        url.searchParams.set('rowId', id);
        window.location.assign(url);
    }

    function moveToRow() {
        const params = new URLSearchParams(window.location.search);
        if (!/^\d+$/.test(params.get('rowId') || '')) return;
        const candidates = [
            ['tabledata_all', 'row_ext_'],
            ['tabledata_int', 'row_int_'],
            ['tabledata_ext', 'row_ext_']
        ];
        for (const [tableId, prefix] of candidates) {
            const tableNode = document.getElementById(tableId);
            if (!tableNode || !$.fn.dataTable.isDataTable(tableNode)) continue;
            const table = $(tableNode).DataTable();
            const id = prefix + params.get('rowId');
            const rowIndex = () => table.rows({ search: 'applied', order: 'applied' }).nodes().toArray()
                .findIndex(row => row.id === id);
            let index = rowIndex();
            if (index < 0 && table.rows().nodes().toArray().some(row => row.id === id)) {
                table.search('').columns().search('').draw();
                index = rowIndex();
            }
            if (index < 0) continue;

            const pane = tableNode.closest('.tab-pane');
            if (!pane.classList.contains('active')) $('a[href="#' + pane.id + '"]').tab('show');
            const length = table.page.len();
            table.page(length > 0 ? Math.floor(index / length) : 0).draw('page');
            const row = document.getElementById(id);
            if (!row) return;
            row.classList.add('calibration-row-returned');
            row.scrollIntoView({ block: 'center', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            setTimeout(() => row.classList.remove('calibration-row-returned'), 4600);
            return;
        }
    }
</script>
<script>
    $(document).ready(function () {
        function loadRegisterState(settings, state) {
            if (state.operationalRegisterVersion === 3) {
                state.order = (state.order || []).filter(([index]) =>
                    settings.nTable.querySelectorAll('thead th')[index]?.dataset.orderable !== 'false');
                return state.columns?.length === settings.aoColumns.length;
            }
            if (state.operationalRegisterVersion !== 2) return false;
            settings.nTable.querySelectorAll('thead th').forEach((header, index) => {
                if (header.hasAttribute('data-calibration-detail-column') && state.columns?.[index]) {
                    state.columns[index].visible = false;
                }
            });
            return true;
        }

        var table_int = $('#tabledata_int').DataTable({
            order: [],
            stateSave: true,
            stateLoadParams: loadRegisterState,
            stateSaveParams: (_, state) => { state.operationalRegisterVersion = 3; },
            pageLength: 25,
            lengthMenu: [
                [25, 50, 75, 100, 1000],
                [25, 50, 75, 100, 1000]
            ],
            language: {
                lengthMenu: "_MENU_"
            }
        });

        var table_ext = $('#tabledata_ext, #tabledata_all').DataTable({
            order: [],
            stateSave: true,
            stateLoadParams: loadRegisterState,
            stateSaveParams: (_, state) => { state.operationalRegisterVersion = 3; },
            pageLength: 25,
            lengthMenu: [
                [25, 50, 75, 100, 1000],
                [25, 50, 75, 100, 1000]
            ],
            language: {
                lengthMenu: "_MENU_"
            }
        });

        $('#internal-tab, #external-tab').on('shown.bs.tab', function () {
            $($.fn.dataTable.tables(true)).DataTable().columns.adjust();
        });
        window.requestAnimationFrame(moveToRow);
});

</script>

@endsection


@section('sideitem')
{{-- @if(count($mr)>0) --}}
@if(Gate::allows('delete-calibration') || Gate::allows('delete-all'))
<div class="input-group input-group-sm ml-2">
    <button type="button" class="btn btn-sm btn-dual" id="del" data-calibration-delete="{{ route('deletecal') }}" value=id[]>
        <i class="fas fa-1x fa-trash" style="color:red;"></i>
    </button>
</div>
@endif
{{-- @endif --}}

@endsection
