@extends('pages.datatables')
@section('record-workflow-module', 'emergency')
@section('record-workflow-title', 'Emergency response register')
@section('record-workflow-register', 'true')

@section('exportadd')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.13.1/css/bootstrap-select.css" />



<div class="input-group input-group-sm">
    <a type="button" href="{{route('emergency.addemergencyresponse')}}" class="btn btn-primary register-add risk-header-button">
        <i class="fa fa-plus" aria-hidden="true"></i> Add emergency scenario
    </a>
    <!-- <a href="#" class="button btn btn-primary risk-header-button" data-toggle="modal"  data-target="#addreviewModal">
        <i class="fa fa-1x fa-plus" style="color:grey;"></i>
    </a> -->
</div>
@endsection
@section('content')

    <style>
        body {
            overflow-y: auto;
        }
   
</style>

    <div class="content" style="width:100%">
        <div class="block block-rounded">
            <div class="block-content block-content-full">
                <div class="scrollable" style="height:450px;overflow-y:scroll;" id="content">

                    @if(Session::has('message'))
                            <div class="alert alert-success">
                                <a class="close" data-dismiss="alert">×</a>
                                {!!Session::get('message')!!}
                            </div>
                        @endif

                    <table class="table table-bordered table-striped table-vcenter js-dataTable-full record-register-table" data-operational-register="emergency records" id="tabledata">
                        <thead>
                            <tr>
                                <th style="font-size:10px;text-transform:capitalize;width:2%;position:sticky;top:-1;" data-orderable="false" data-searchable="false"></th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1;" data-record-column="reference">Record ID</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:5%;position:sticky;top:-1;" data-record-column="title">Emergency scenario</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1">Department</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:15%;position:sticky;top:-1">Location</th> 
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:10%;position:sticky;top:-1">Drill frequency</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1">Last drill date</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1">Next drill date</th>
                                 <!-- <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1">Due date</th> -->
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1">Status</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:5%;position:sticky;top:-1" data-orderable="false" data-searchable="false">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                           <?php $no = 1; ?>
                            @foreach($datas as $data)
                              @php
                                  $scheduleStatus = \App\EmergencyResponseDetails::scheduleStatus($data->duedate);
                              @endphp
                            <tr>
                                <td><input class="checkbox" type="checkbox" id="{{$data->id}}" name="id[]" ></td>
                                <td class="text-center" style="font-size:10px;"><span class="module-record-reference">{{ sprintf('EMR-%06d', $data->id) }}</span></td>
                                <td class="record-operational-title">{{$data->emergency_situation_name}}</td>
                                <td>
                                    <em class="text-mute" style="font-size:10px;">{{$data->departmentdetails ? $data->departmentdetails->departmentname:'-'}}</em>
                                </td>
                                <td>
                                  <em class="text-mute" style="font-size:10px;">
                                    {{$data->locationdetails ? $data->locationdetails->name:'-'}}
                                  </em> 
                                </td>
                                <td>
                                    <em class="text-mute" style="font-size:10px;">
                                     {{$data->frequency}}
                                    </em>
                                </td>
                                <td class="text-center" style="font-size:13px;">
                                  <em class="text-mute" style="font-size:10px;">{{ $data->drill_date_last ? date('d-m-Y', strtotime($data->drill_date_last)) : '—' }}</em>
                                </td>
                                <td class="text-center" style="font-size:13px;">
                                  <em class="text-mute" style="font-size:10px;">{{ $data->drill_date_next ? date('d-m-Y', strtotime($data->drill_date_next)) : '—' }}</em>
                                </td>
                                <!-- <td class="text-center" style="font-size:13px;">
                                  <em class="text-mute" style="font-size:10px;">{{date('d-m-Y',strtotime($data->duedate))}}</em>
                                </td> -->
                                <td class="text-center" style="font-size:13px;">
                                    @include('user.emergencyresponse.schedule-status')
                                </td>
                                                              
                                <td style="font-size:10px" class="text-left">         
                                   <div class="btn-group m-auto d-flex justify-content-center">
                                        <a href="#" class="btn btn-sm btn-alt-primary register-action-menu" data-toggle="dropdown" data-placement="top" title="Actions" aria-label="Actions" id="drop{{$data->id}}">
                                            <i class="fa fa-fw fa-ellipsis-v" style="font-size:10px;cursor:pointer"></i>
                                        </a>                               
                                            <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark" id="dropdownMenu{{ $data->id }}">                               
                                                <a href="{{route('emergency.createdrillreport',['id'=>$data->id,'serialnum'=>$no])}}" class="dropdown-item" style="font-size:10px;color:#343a40;">
                                                    <i class="fa fa-tasks" style="font-size:10px;"></i>&nbsp;&nbsp;Create Drill Report
                                                </a>
                                                <?php
                                                  $reportdatas = DB::table('emergency_drill_report_details')->where('emergency_details_id',$data->id)->get();
                                                ?>
                                                @if(count($reportdatas)>0)
                                                <a href="{{route('emergency.viewdrillreport',['id'=>$data->id])}}" class="dropdown-item" style="font-size:10px;color:#343a40;">
                                                    <i class="far fa-2x fa-file-alt" style="font-size:12px;"></i>&nbsp;&nbsp;View Drill Report
                                                </a>
                                                @endif  
                                                      
                                            </div>
                                        
                                        <a href="#" class="btn btn-sm btn-alt-primary register-view-button" data-id="{{ $data->id }}" data-toggle="modal" data-placement="top" title="View" data-target="#viewModal{{$data->id}}">
                                            <i class="far fa-eye text-center " style="font-size:10px;cursor:pointer" ></i>
                                        </a>
                                    </div> 

                                    <?php $no++; ?>

                                    <div id="viewModal{{$data->id}}" class="modal fade risk-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="emergency-quick-title-{{ $data->id }}">
                                            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                                <div class="modal-content">
                                                    @include('user.record-workflow.quick-view-heading', ['quickViewLabel' => 'Emergency details', 'quickViewTitle' => $data->emergency_situation_name, 'quickViewTitleId' => 'emergency-quick-title-' . $data->id])
                                                    <div class="modal-body rq-body record-quick-view-body">

                                                        <section class="rq-section"><h3>Emergency response</h3><dl class="rq-facts rq-operational-facts">
                                                            <div>
                                                                <dt>Emergency scenario</dt>
                                                                <dd>{{$data->emergency_situation_name}}</dd>
                                                            </div>

                                                            <div class="rq-wide">
                                                                <dt>Description</dt>
                                                                <dd>{{$data->emergency_situation_desp}}</dd>
                                                            </div>

                                                            <div>
                                                                <dt>Department</dt>
                                                                <dd>{{$data->departmentdetails ? $data->departmentdetails->departmentname:'-'}}</dd>
                                                            </div>

                                                            <div>
                                                              <dt>Location</dt>
                                                              <dd>
                                                                {{$data->locationdetails ? $data->locationdetails->name:'-'}}
                                                             </dd>
                                                            </div>

                                                            <div>
                                                                <dt>Drill frequency</dt>
                                                                <dd>
                                                                  {{$data->frequency}}
                                                                </dd>
                                                            </div>

                                                            <div class="rq-wide">
                                                                <dt>Drill team</dt>
                                                                <dd>
                                                                 <?php
                                                                   $drilldatas = DB::table('emergency_response_drill_team_details')
                                                                                                        ->where('emergency_response_details_id',$data->id)
                                                                                                        ->get();
                                                                 ?>

                                                                 @foreach($drilldatas as $drilldata)
                                                                   <?php
                                                                     $name = DB::table('employee_details')->where('id',$drilldata->drill_team_id)->value('emp_name');
                                                                   ?>
                                                                  {{$name}},
                                                                 @endforeach

                                                                </dd>
                                                            </div>

                                                            <div>
                                                                <dt>Last drill date</dt>
                                                                <dd>
                                                                   {{ $data->drill_date_last ? date('d-m-Y', strtotime($data->drill_date_last)) : '—' }}
                                                                </dd>
                                                            </div>

                                                            <div>
                                                                <dt>Next drill date</dt>
                                                                <dd>
                                                                {{ $data->drill_date_next ? date('d-m-Y', strtotime($data->drill_date_next)) : '—' }}
                                                               </dd>
                                                            </div>

                                                            <div>
                                                                <dt>Status</dt>
                                                                <dd>
                                                                   @include('user.emergencyresponse.schedule-status')
                                                               </dd>
                                                            </div>

                                                            <div>
                                                                <dt>Added by</dt>
                                                                <dd>{{ $data->addedby ? $data->addedby->name:'' }}</dd>
                                                            </div>

                                                        </dl></section>

                                                    </div>
<footer class="modal-footer rq-footer">
                                                        <a class="btn rq-button btn-outline-primary" href="{{ route('emergency.createdrillreport', ['id' => $data->id, 'serialnum' => $no - 1]) }}">Create drill report</a>
                                                        <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                                                        <a class="btn rq-button rq-primary" href="{{ route('operational.detail', ['module' => 'emergency', 'id' => $data->id]) }}">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                                                        @if($reportdatas->isNotEmpty())
                                                        <a class="btn rq-button rq-primary" href="{{ route('emergency.viewdrillreport', $data->id) }}">
                                                            Open drill reports <i class="fa fa-arrow-right" aria-hidden="true"></i>
                                                        </a>
                                                        @endif
                                                    </footer>

                                                </div>
                                            </div>
                                        </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                   </table>

                  
    </div>
    </div>
    </div>
    <!-- END Dynamic Table Full -->
    </div>  
  <!-- @section('sideitem')
    
    @endsection -->
    <script>
        function autoResizeDiv(height) {
            document.getElementById('content').style.height = (height) + 'px';
        }
        window.onresize = autoResizeDiv;
        autoResizeDiv(window.innerHeight - 100);

    </script>


@include('user.emergencyresponse.header_options') 
    
@endsection