@php
    $duedate= $value->Duedate;
    $ddate = date('Y-m-d',strtotime($duedate));
    $dudat = explode('-',$ddate);
    $dudateval = $duedate == NULL ? NULL : $dudat[2]."-".$dudat[1]."-".$dudat[0];
    $neartoexpiry=date('Y-m-d',strtotime($duedate. ' - 30 days'));
    $today_dt=date("Y-m-d");
    $calibrationFieldRules = \App\Helpers\Calibration\CalibrationFormConfigurationHelper::fieldsForRecord((string) $value->calibration_field_rules);
@endphp
@if($typename=='internal')
    <div id="viewModal" class="modal fade risk-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="calibration-quick-title">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                @include('user.record-workflow.quick-view-heading', ['quickViewLabel' => 'Instrument details', 'quickViewTitle' => $value->Instrument_no ?: 'Instrument details', 'quickViewTitleId' => 'calibration-quick-title'])
                <div class="modal-body rq-body record-quick-view-body">
                @include('user.calibration._instrument-image')
                <section class="rq-section"><h3>Instrument overview</h3><dl class="rq-facts rq-operational-facts sortable-field">


                        @if($calibrationFieldRules['Instrument_no']['enable_field'] ?? true)
                            <div data-index="{{array_shift($CustomFieldIndex)}}">
                                <dt>{{ $calibrationFieldRules['Instrument_no']['field_display_label'] ?? 'Instrument number'}}</dt>
                                <dd>{{ $value->Instrument_no }}</dd>
                            </div>
                        @endif
                        @if($calibrationFieldRules['Instrument_desc']['enable_field'] ?? true)
                            <div data-index="{{array_shift($CustomFieldIndex)}}" class="rq-wide">
                                <dt>{{ $calibrationFieldRules['Instrument_desc']['field_display_label'] ?? 'Instrument description'}}</dt>
                                <dd>{!! nl2br(e($value->Instrument_desc)) !!}</dd>
                            </div>
                        @endif
                        @if($calibrationFieldRules['Instru_Manufacturer']['enable_field'] ?? true)
                            <div data-index="{{array_shift($CustomFieldIndex)}}">
                                <dt>{{ $calibrationFieldRules['Instru_Manufacturer']['field_display_label'] ?? 'Instrument manufacturer'}}</dt>
                                <dd>{{ $value->Instru_Manufacturer=='no value'?'--': $value->Instru_Manufacturer}}</dd>
                            </div>
                        @endif

                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Department</dt>
                            <dd>
                                {{ $value->departmentLabel() }}
                            </dd>
                        </div>
                        @if($calibrationFieldRules['Holder']['enable_field'] ?? true)
                            <div data-index="{{array_shift($CustomFieldIndex)}}">
                                <dt>{{ $calibrationFieldRules['Holder']['field_display_label'] ?? 'Custodian or location'}}</dt>
                                <dd>{{ $value->Holder}}</dd>
                            </div>
                        @endif
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Type</dt>
                            <dd>{{ $value->Type}}</dd>
                        </div>
                        @if($calibrationFieldRules['Capacity']['enable_field'] ?? true)
                            <div data-index="{{array_shift($CustomFieldIndex)}}">
                                <dt>{{ $calibrationFieldRules['Capacity']['field_display_label'] ?? 'Measuring range'}}</dt>
                                <dd>{{ $value->Capacity}}</dd>
                            </div>
                        @endif

                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Least count</dt>
                            <dd>{{ $value->least_count?$value->least_count:'--'}}</dd>
                        </div>
                        @if($calibrationFieldRules['Calib_procedure']['enable_field'] ?? true)
                            <div data-index="{{array_shift($CustomFieldIndex)}}">
                                <dt>{{ $calibrationFieldRules['Calib_procedure']['field_display_label'] ?? 'Calibration Procedure'}}</dt>
                                <dd><?php echo nl2br($value->Calib_procedure)?></dd>
                            </div>
                        @endif

                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Calibration frequency</dt>
                            <dd>{{$value->Frequency}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Standard edition</dt>
                            <dd>{{$value->standard_edition ? $value->standard_edition:'--'}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Acceptance criteria</dt>
                            <dd>{{$value->acceptance_criteria ? $value->acceptance_criteria :'--'}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>First use date</dt>
                            <dd>
                                {{$value->date_of_first_use?\App\Helpers\Calibration\CalibrationDate::display($value->date_of_first_use, '--'):'--'}}
                            </dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Calibration date</dt>
                            <dd>
                                {{$value->dateofcal==""?'--':\App\Helpers\Calibration\CalibrationDate::display($value->dateofcal, '--')}}
                            </dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Next calibration due</dt>
                            <dd> {{$value->Duedate==""?'--':\App\Helpers\Calibration\CalibrationDate::display($value->Duedate, '--')}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Status</dt>
                            @if($value->Status == \App\Calibration_instrument::UNDER_CALIBRATION_STATUS)
                            <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Under Calibration', 'workflowTone' => 'active'])</dd>
                            @elseif($value->Duedate==NULL)
                            <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Not Calibrated', 'workflowTone' => 'neutral'])</dd>
                            @elseif(($value->Duedate<$today_dt) || ($value->Status=="Expired"))
                            <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Expired', 'workflowTone' => 'danger'])</dd>
                            @elseif(($neartoexpiry<=$today_dt) || ($value->Status=="Near to expiry"))
                            <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Near to expiry', 'workflowTone' => 'warning'])</dd>
                            @elseif(($value->Duedate>$today_dt || $value->Status=="Calibrated"))
                            <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Calibrated', 'workflowTone' => 'success'])</dd>
                            @endif
                        </div>
                        @foreach($CustomFields as $index => $customField)
                            @php
                                $fieldname = Str::slug($customField->field_name, '_');
                                $rawValue = $value->calibrationInternalReportNo->{$fieldname} ?? '';
                                $isFile = $customField->field_type === 'file';
                                $isFileMultiple = $customField->field_type === 'file_multiple';
                                $displayValue = null;
                                $fileArray = [];
                                if($isFile || $isFileMultiple){
                                    $decoded = json_decode($rawValue, true);
                                    if (is_array($decoded)) {
                                        $fileArray = $decoded;
                                    }
                                }elseif (is_string($rawValue) && is_array(json_decode($rawValue, true))) {
                                    $decoded = json_decode($rawValue, true);
                                    if(in_array($customField->field_type,['multiselect','checkbox'])){
                                        $decoded = App\DropdownOption::whereIn('id',$decoded)->pluck('option')->toArray();
                                    }
                                    $displayValue = implode(', ', $decoded);
                                } else {
                                    if(in_array($customField->field_type,['radio','select'])){
                                        $rawValue = App\DropdownOption::where('id',$rawValue)->value('option');
                                    }
                                    $displayValue = $rawValue;
                                }
                            @endphp

                            <div data-index="{{array_shift($CustomFieldIndex)}}">
                                <dt>{{ $customField->field_name }}</dt>
                                <dd>
                                    @if (count($fileArray))
                                        <!-- View button opens modal -->
                                        <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#fileModal{{ $index }}">
                                            View Attachments
                                        </button>

                                        <!-- Modal for files -->
                                        <div class="modal fade" id="fileModal{{ $index }}" tabindex="-1" role="dialog" aria-labelledby="fileModalLabel{{ $index }}" aria-hidden="true">
                                            <div class="modal-dialog modal-lg" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">{{ $customField->field_name }} - Attachments</h5>
                                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                        </button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <table class="table table-bordered table-hover">
                                                            <thead>
                                                                <tr>
                                                                    <th>#</th>
                                                                    <th>File name</th>
                                                                    <th>Action</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($fileArray as $fileIndex => $filename)
                                                                    <tr>
                                                                        <td>{{ $fileIndex + 1 }}</td>
                                                                        <td>{{ Str::after($filename,'_') }}</td>
                                                                        <td>
                                                                            <a href="{{ asset('storage/calibration/' . rawurlencode($filename)) }}" class="btn btn-success btn-sm" download>
                                                                                Download
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        {{$displayValue??'--'}}
                                    @endif
                                </dd>
                            </div>
                        @endforeach

                </dl></section>
                </div>
<footer class="modal-footer rq-footer">
                @include('user.record-workflow.action-links', ['workflowActions' => $workflowActions ?? [], 'workflowActionClass' => 'btn rq-button btn-outline-primary'])
                    <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                    <a class="btn rq-button rq-primary" href="{{ route('operational.detail', ['module' => 'calibration', 'id' => $value->id]) }}">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                </footer>
            </div>
        </div>
    </div>
@else
    <div id="viewModal" class="modal fade risk-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="calibration-quick-title">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                @include('user.record-workflow.quick-view-heading', ['quickViewLabel' => 'Instrument details', 'quickViewTitle' => $value->Instrument_no ?: 'Instrument details', 'quickViewTitleId' => 'calibration-quick-title'])
                <div class="modal-body rq-body record-quick-view-body">
                @include('user.calibration._instrument-image')
                <section class="rq-section"><h3>Instrument overview</h3><dl class="rq-facts rq-operational-facts sortable-field">


                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>{{ $calibrationFieldRules['Instrument_no']['field_display_label'] ?? 'Instrument number'}}</dt>
                            <dd>{{ $value->Instrument_no }}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}" class="rq-wide">
                            <dt>{{ $calibrationFieldRules['Instrument_desc']['field_display_label'] ?? 'Instrument description'}}</dt>
                            <dd>{!! nl2br(e($value->Instrument_desc)) !!}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>{{ $calibrationFieldRules['Instru_Manufacturer']['field_display_label'] ?? 'Instrument manufacturer'}}</dt>
                            <dd>{{ $value->Instru_Manufacturer=='no value'?'--': $value->Instru_Manufacturer}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Department</dt>
                            <dd>
                                {{ $value->departmentLabel() }}
                            </dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>{{ $calibrationFieldRules['Holder']['field_display_label'] ?? 'Custodian or location'}}</dt>
                            <dd>{{ $value->Holder}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>{{ $calibrationFieldRules['Capacity']['field_display_label'] ?? 'Measuring range'}}</dt>
                            <dd>{{ $value->Capacity}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Least count</dt>
                            <dd>{{ $value->least_count?$value->least_count:'--'}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>{{ $calibrationFieldRules['Calib_procedure']['field_display_label'] ?? 'Calibration Procedure'}}</dt>
                            <dd><?php echo nl2br($value->Calib_procedure)?></dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>{{ $calibrationFieldRules['Agency']['field_display_label'] ?? 'Calibration Agency'}}</dt>
                            <dd>{{$value->Agency}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}" class="rq-wide">
                            <dt>Attachments</dt>
                            <dd>
                            @if($value->extfile!=NULL)
                                <div class="col-sm-8">
                                    <button type="button" class="btn btn-secondary btn-small" style="font-size:13px;width: 150px;" data-toggle="modal" data-id="{{ $value->id }}" data-target="#viewModal4{{$value->id}}"><strong>View Attachments</strong></button>
                                    <div id="viewModal4{{$value->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h3 class="modal-title">Attachments</h3>
                                                </div>
                                                <table class="table table-responsive table-hover table-bordered table-striped" width="70%">
                                                    <div class="row justify-content-center">
                                                        <thead>
                                                            <tr class="table-secondary">

                                                                <th>#</th>
                                                                <th>File name</th>
                                                                <th></th>
                                                            </tr>
                                                        </thead>

                                                        <tbody>
                                                        <?php
                                                            $file_values = $value->calibrationExternalFiles;
                                                            $sl =1;
                                                        ?>
                                                            <!-- <tr>
                                                                <td style="font-size:15px;width: 100%;">{{ $value->extfile}}</td>
                                                                <td><a style="margin-left:70px;font-size:11px;width: 80px;" class="btn btn-success" href="{{asset("storage/calibration/" . rawurlencode($value->extfile))}}" download="{{$value->extfile}}">Download</a></td>
                                                            </tr> -->

                                                            @foreach($file_values as $file_value)
                                                            <tr>
                                                                <td style="font-size:15px;width:2%;">
                                                                {{$sl++}}
                                                                </td>
                                                                <td style="font-size:15px;width:70%;">
                                                                {{$file_value->Filename}}
                                                                </td>

                                                                <td>
                                                                <a style="margin-left:70px;font-size:11px;width: 80px;" class="btn btn-success" href="{{asset("storage/calibration/" . rawurlencode($file_value->Filename))}}" download="{{$file_value->Filename}}">Download </a>
                                                                </td>

                                                            </tr>
                                                            @endforeach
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
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Calibration frequency</dt>
                            <dd>{{$value->Frequency}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Standard edition</dt>
                            <dd>{{$value->standard_edition ? $value->standard_edition:'--'}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Acceptance criteria</dt>
                            <dd>{{$value->acceptance_criteria ? $value->acceptance_criteria :'--'}}</dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>First use date</dt>
                            <dd>
                                {{$value->date_of_first_use?\App\Helpers\Calibration\CalibrationDate::display($value->date_of_first_use, '--'):'--'}}
                            </dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Calibration date</dt>
                            <dd>
                                {{$value->dateofcal==""?'--':\App\Helpers\Calibration\CalibrationDate::display($value->dateofcal, '--')}}
                            </dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Next calibration due</dt>
                            <dd>
                                {{$value->Duedate==""?'--':\App\Helpers\Calibration\CalibrationDate::display($value->Duedate, '--')}}
                            </dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Certificate number</dt>
                            <dd>
                                @php
                                    $reportno = $value->calibrationExternalReportNo ? $value->calibrationExternalReportNo->Report_no : '';
                                @endphp
                                {{$reportno?$reportno:'-'}}
                            </dd>
                        </div>
                        <div data-index="{{array_shift($CustomFieldIndex)}}">
                            <dt>Status</dt>
                            @if($value->Duedate==NULL)
                            <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Not Calibrated', 'workflowTone' => 'neutral'])</dd>
                            @elseif($value->Status == \App\Calibration_instrument::UNDER_CALIBRATION_STATUS)
                            <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Under Calibration', 'workflowTone' => 'active'])</dd>
                            @elseif($value->Status == 'Obsolete')
                            <dd><span class="badge" style="background-color:darkgray;color:#fff">Obsolete</span></dd>
                            @elseif(($value->Duedate<$today_dt) || ($value->Status=="Expired"))
                            <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Expired', 'workflowTone' => 'danger'])</dd>
                            @elseif(($neartoexpiry<=$today_dt) || ($value->Status=="Near to expiry"))
                            <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Near to expiry', 'workflowTone' => 'warning'])</dd>
                            @elseif(($value->Duedate>$today_dt || $value->Status=="Calibrated"))
                            <dd>@include('shared.tables.workflow-status', ['workflowStatus' => 'Calibrated', 'workflowTone' => 'success'])</dd>
                            @endif
                        </div>
                        @foreach($CustomFields as $index => $customField)
                            @php
                                $fieldname = Str::slug($customField->field_name, '_');
                                $rawValue = $value->calibrationExternalReportNo->{$fieldname} ?? '';

                                $isFile = $customField->field_type === 'file';
                                $isFileMultiple = $customField->field_type === 'file_multiple';

                                $fileArray = [];
                                if($isFile || $isFileMultiple){
                                    $decoded = json_decode($rawValue, true);
                                    if (is_array($decoded)) {
                                        $fileArray = $decoded;
                                    }
                                }elseif (is_string($rawValue) && is_array(json_decode($rawValue, true))) {
                                    $decoded = json_decode($rawValue, true);
                                    if(in_array($customField->field_type,['multiselect','checkbox'])){
                                        $decoded = App\DropdownOption::whereIn('id',$decoded)->pluck('option')->toArray();
                                    }
                                    $displayValue = implode(', ', $decoded);
                                } else {
                                    if(in_array($customField->field_type,['radio','select'])){
                                        $rawValue = App\DropdownOption::where('id',$rawValue)->value('option');
                                    }
                                    $displayValue = $rawValue;
                                }
                            @endphp

                            <div data-index="{{array_shift($CustomFieldIndex)}}">
                                <dt>{{ $customField->field_name }}</dt>
                                <dd>
                                    @if (count($fileArray))
                                        <!-- View button opens modal -->
                                        <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#fileModal{{ $index }}">
                                            View Attachments
                                        </button>

                                        <!-- Modal for files -->
                                        <div class="modal fade" id="fileModal{{ $index }}" tabindex="-1" role="dialog" aria-labelledby="fileModalLabel{{ $index }}" aria-hidden="true">
                                            <div class="modal-dialog modal-lg" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">{{ $customField->field_name }} - Attachments</h5>
                                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                        </button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <table class="table table-bordered table-hover">
                                                            <thead>
                                                                <tr>
                                                                    <th>#</th>
                                                                    <th>File name</th>
                                                                    <th>Action</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($fileArray as $fileIndex => $filename)
                                                                    <tr>
                                                                        <td>{{ $fileIndex + 1 }}</td>
                                                                        <td>{{ Str::after($filename, '_') }}</td>
                                                                        <td>
                                                                            <a href="{{ asset('storage/calibration/' . rawurlencode($filename)) }}" class="btn btn-success btn-sm" download>
                                                                                Download
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        {{$displayValue??'--'}}
                                    @endif
                                </dd>
                            </div>
                            @php unset($displayValue); @endphp
                        @endforeach

                </dl></section>
                </div>
<footer class="modal-footer rq-footer">
                @include('user.record-workflow.action-links', ['workflowActions' => $workflowActions ?? [], 'workflowActionClass' => 'btn rq-button btn-outline-primary'])
                    <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                    <a class="btn rq-button rq-primary" href="{{ route('operational.detail', ['module' => 'calibration', 'id' => $value->id]) }}">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                </footer>
            </div>
        </div>
    </div>
@endif
@include('user.calibration._detail-field-order')
