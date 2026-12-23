@extends('pages.datatables')
@section('record-workflow-module', 'emergency')
@section('record-workflow-title', 'Drill reports')
@section('record-workflow-register', 'true')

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

                    <table class="table table-bordered table-striped table-vcenter js-dataTable-full record-register-table" data-operational-register="drill reports" id="tabledata">
                        <thead>
                            <tr>
                                <!-- <th style="font-size:12px;text-transform:capitalize;width:2%;position:sticky;top:-1;" data-orderable="false" data-searchable="false"></th> -->
                                <th data-record-column="reference">Record ID</th>
                                <th>Drill type</th>
                                <th>Report number</th>
                                <th>Drill date</th>

                                <th>Drill start time</th>
                                <th>Drill team</th>
                                <th data-orderable="false" data-searchable="false">Actions</th>
                                
                            </tr>
                        </thead>
                        <tbody>

                            @foreach($datas as $data)
                              <?php 
                                 $drilldate = date('d-m-Y',strtotime($data->drill_date));
                              ?>
                            <tr>
                                <!-- <td><input class="checkbox" type="checkbox" id="{{$data->id}}" name="id[]" ></td> -->
                                <td class="text-center" style="font-size:10px;"><span class="module-record-reference">{{ sprintf('DRL-%06d', $data->id) }}</span></td>
                                <td class="text-center"  style="font-size:12px;">
                                    {{$data->drill_type}}
                                </td>
                                <td class="text-center" style="font-size:12px;"><a href="{{route('emergency.viewdetailedreport',['id'=>$data->id])}}">{{$data->report_number}}</a></td>
                                <td class="text-center"  style="font-size:12px;"> {{$drilldate}} </td>                           
                                
                                <td class="text-center"  style="font-size:12px;">
                                  
                                    {{$data->time_drill_conducted}}
                                 
                                </td>
                                <td class="text-center"  style="font-size:12px;">
                                  @if($data->drill_team_other!=NULL)
                                  {{$data->drill_team_other}}
                                  @else
                                   <?php
                                     $teams = explode(',',$data->drill_team);
                                     foreach($teams as $team)
                                     {
                                        $name = DB::table('employee_details')->where('id',$team)->value('emp_name');
                                    ?> 
                                    {{ucfirst($name)}},
                                    <?php
                                     }
                                   ?>
                                  @endif                  
                                </td>                                                  

                                <td style="font-size:10px" class="text-left">         
                                   <div class="btn-group m-auto d-flex justify-content-center">
                                        <a href="#" class="btn btn-sm btn-alt-primary register-action-menu" data-toggle="dropdown" data-placement="top" title="Actions" aria-label="Actions" id="drop{{$data->id}}">
                                            <i class="fa fa-fw fa-ellipsis-v" style="font-size:10px;cursor:pointer"></i>
                                        </a>                               
                                            <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark" id="dropdownMenu{{ $data->id }}">                               
                                                <a href="{{route('emergency.addcorrectivedrillreport',['id'=>$data->id])}}" class="dropdown-item" style="font-size:10px;color:#343a40;">
                                                    <i class="fa fa-tasks" style="font-size:10px;"></i>&nbsp;&nbsp;Add Corrective Actions
                                                </a>
                                                
                                            </div>
                                        <button type="button" class="btn register-view-button" data-toggle="modal"
                                                data-target="#drill-preview-{{ $data->id }}" aria-haspopup="dialog"
                                                aria-label="View drill report {{ $data->report_number }}" title="View drill report">
                                            <i class="far fa-eye" aria-hidden="true"></i>
                                        </button>
                                        
                                        
                                    </div> 
                                    <div class="modal fade risk-quick-view" id="drill-preview-{{ $data->id }}" tabindex="-1"
                                         role="dialog" aria-hidden="true" aria-labelledby="drill-preview-title-{{ $data->id }}">
                                        <div class="modal-dialog modal-lg" role="document">
                                            <div class="modal-content">
                                                @include('user.record-workflow.quick-view-heading', [
                                                    'quickViewLabel' => 'Emergency drill · ' . $data->report_number,
                                                    'quickViewTitle' => $data->drill_type ?: 'Drill report',
                                                    'quickViewTitleId' => 'drill-preview-title-' . $data->id,
                                                ])
                                                <div class="modal-body rq-body">
                                                    <section class="rq-section">
                                                        <h3>Drill overview</h3>
                                                        <dl class="rq-facts rq-operational-facts">
                                                            <div><dt>Emergency scenario</dt><dd>{{ $data->drill_type ?: '—' }}</dd></div>
                                                            <div><dt>Report number</dt><dd>{{ $data->report_number }}</dd></div>
                                                            <div><dt>Drill date</dt><dd>{{ $data->drill_date ? $drilldate : '—' }}</dd></div>
                                                            <div><dt>Drill start time</dt><dd>{{ $data->time_drill_conducted ?: '—' }}</dd></div>
                                                        </dl>
                                                    </section>
                                                </div>
                                                <footer class="modal-footer rq-footer">
                                                    <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                                                    <a href="{{ route('emergency.viewdetailedreport', $data->id) }}" class="btn rq-button rq-primary">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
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
    </div>
    <!-- END Dynamic Table Full -->
    </div>

   <script>

        function autoResizeDiv(height) {
            document.getElementById('content').style.height = (height) + 'px';
        }
        window.onresize = autoResizeDiv;
        autoResizeDiv(window.innerHeight - 100);

    </script>


@include('user.emergencyresponse.header_options') 
    
@endsection