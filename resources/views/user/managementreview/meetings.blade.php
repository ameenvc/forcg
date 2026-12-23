@extends('pages.datatables')

@section('exportadd')
@if($datas->isNotEmpty())
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.13.1/css/bootstrap-select.css" />

<div class="input-group input-group-sm">
    <a href="" class="btn btn-sm btn-dual" style="margin-left:0px;" onclick="return fnCovertTable('print')">

        <i class="fa fa-print  fa-1x" style="color:grey"></i>

    </a>
</div>
<div class="input-group input-group-sm">
    <button type="button" class=" btn-sm btn-dual btn btn-default dropdown-toggle mr-0 mb-0" style="margin-left:8px; " data-toggle="dropdown">
        <i class="fa fa-file-export fa-1x" style="color:grey;"></i>
    </button>
    <ul class="dropdown-menu" role="menu" style="min-width:10px;text-align:center;">
        <li>
            <!--change route as below-->
            <form method="post" action="{{url('/user/convert/file/'.'tvalue1')}}" style="margin-bottom: 0px">
                @csrf
                <button onclick="return fnCovertTable('pdf')" style="width:60px;  font-size:10px;border:none;background-color:white;">Pdf</i></button>
                <!--change hidden input type id as below-->
                <input type="hidden" id="tvalue1" name="tvalue1" />
            </form>
        </li>
        <li><button onclick="fnCovertTable('excel')" style="width:60px;  font-size:10px;border:none;background-color:white;">Excel</button></li>
        <li><button onclick="fnCovertTable('word')" style="width:60px;  font-size:10px;border:none;background-color:white;">Word</button></li>
    </ul>
</div>

@endif
@endsection
@section('content')
@component('user.managementreview.frame', ['reviewTitle' => 'Meetings and minutes', 'reviewIcon' => 'fa-calendar-alt', 'reviewSchedule' => true])

<input type="hidden" value="a1" id="tabselected">
    <div class="management-review-register">
        <div class="block block-rounded mb-0">
            <div class="block-content block-content-full">
                <div class="management-review-meetings">
                    @if(Session::has('message'))
                            <div class="alert alert-success">
                                <a class="close" data-dismiss="alert">×</a>
                                {!!Session::get('message')!!}
                            </div>
                        @endif

                    <form method="get" action="{{ route('management.meetings') }}" class="management-review-meeting-filters" id="management-meeting-filters">
                        <label for="year_dropdown">Year
                            <select name="year" class="form-control form-control-sm" id="year_dropdown">
                                <option value="">All years</option>
                                @foreach(array_filter(explode(',', $years)) as $option)
                                    <option value="{{ $option }}" {{ (string) ($filters['year'] ?? '') === $option ? 'selected' : '' }}>{{ $option }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label for="meeting-status-filter">Status
                            <select name="status" id="meeting-status-filter" class="form-control form-control-sm">
                                <option value="">All statuses</option>
                                @foreach(['Scheduled', 'Completed', 'Cancelled'] as $status)
                                    <option value="{{ $status }}" {{ ($filters['status'] ?? '') === $status ? 'selected' : '' }}>{{ $status }}</option>
                                @endforeach
                            </select>
                        </label>
                        @if($archiveReady)
                            <label for="meeting-record-filter">Records
                                <select name="archive" id="meeting-record-filter" class="form-control form-control-sm">
                                    <option value="">All records</option>
                                    <option value="active" {{ ($filters['archive'] ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="archived" {{ ($filters['archive'] ?? '') === 'archived' ? 'selected' : '' }}>Archived</option>
                                </select>
                            </label>
                        @endif
                        <button class="btn btn-sm btn-outline-primary" type="submit">Apply</button>
                    </form>
                    @if($datas->isEmpty())
                        <section class="management-review-meetings-empty">
                            <i class="fa fa-calendar-alt" aria-hidden="true"></i>
                            <h2>{{ array_filter($filters) ? 'No meetings match these filters' : 'No meetings scheduled' }}</h2>
                            @if(array_filter($filters))
                                <a class="btn btn-outline-primary" href="{{ route('management.meetings') }}">Clear filters</a>
                            @else
                                <p>Schedule a management review to prepare its agenda and record minutes.</p>
                                <a class="btn btn-primary" href="{{ route('management.addmanagementreview') }}">Schedule meeting</a>
                            @endif
                        </section>
                    @else
                    <table class="table table-vcenter risk-module-table" id="management-review-meetings-table">
                        <thead>
                            <tr>
                                <th scope="col" class="meeting-selection"><span class="sr-only">Select meeting</span></th>
                                <th scope="col">S.No</th>
                                <th scope="col">Date</th>
                                <th scope="col">Time</th>
                                <th scope="col">Location</th>
                                <th scope="col">Management attendees</th>
                                <th scope="col" class="meeting-status">Status</th>
                                <th scope="col" class="meeting-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                           <?php $no = 0; ?>
                            @foreach($datas as $data)
                              <?php 
                                 $meetingdate = date('d-m-Y',strtotime($data->date));
                                 $currentmeetingdate = date('Y-m-d',strtotime($data->date));
                              ?>
                            <tr>
                                <td>@if($data->status !== 'Scheduled' && !$data->archived_at)<input class="checkbox" type="checkbox" id="{{$data->id}}" name="id[]" aria-label="Select meeting to archive">@endif</td>
                                <td class="text-center" style="font-size:10px;">{{$no=$no+1}}</td>
                                <td data-order="{{ $currentmeetingdate }}" data-search="{{ $meetingdate }} {{ $currentmeetingdate }}">{{ \Carbon\Carbon::parse($currentmeetingdate)->format('d M Y') }}</td>
                                <td>
                                    <em class="text-mute" style="font-size:10px;">{{$data->time}}</em>
                                </td>
                                <td>
                                  <em class="text-mute" style="font-size:10px;">
                                    @if(is_numeric($data->location))
                                        {{ $data->managementLocation ? $data->managementLocation->name: '' }}
                                    @else
                                        {{ $data->location }}
                                    @endif
                                  </em> 
                                </td>
                                <td>
                                    <em class="text-mute" style="font-size:10px;">
                                     {{ $attendees->get($data->id, collect())->pluck('name')->filter()->push($data->management_participants_other)->filter()->implode(', ') ?: '—' }}
                                    </em>
                                </td>
                                <td class="text-center" style="font-size:13px;">
                                   @include('shared.tables.workflow-status', ['workflowStatus' => $data->status])
                                    @if($data->archived_at)<span class="badge badge-secondary">Archived</span>@endif
                                </td>

                                <td style="font-size:10px" class="text-left">         
                                    @if(in_array($data->status, ['Scheduled', 'Completed'], true) && (($management_auth ?? false) || ($enable_auth ?? false) || Auth::guard('admin')->check()))
                                        <a class="btn btn-sm btn-outline-primary management-review-minutes-link" href="{{ route('management.recordminutes', $data->id) }}">
                                            <i class="fa fa-clipboard-list mr-1" aria-hidden="true"></i>{{ $data->status === 'Scheduled' ? 'Record minutes' : 'View minutes' }}
                                        </a>
                                    @endif
                                   <div class="btn-group m-auto d-flex justify-content-center">
                                        <a href="#" class="btn btn-sm btn-alt-primary" data-toggle="dropdown" data-placement="top" title="Actions" id="drop{{$data->id}}">
                                            <i class="fa fa-fw fa-ellipsis-v" style="font-size:10px;cursor:pointer"></i>
                                        </a>
                                        @php
                                            $workflowActions = Gate::allows('management-review-meeting-controls') && in_array($data->status, ['Scheduled', 'Completed'], true)
                                                ? [
                                                    ['label' => 'Add action plans', 'href' => route('management.addcorrective', $data->id)],
                                                ] : [];
                                        @endphp
                                        @if(Gate::allows('management-review-meeting-controls'))    
                                            <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark" id="dropdownMenu{{ $data->id }}"> 
                                             @if(in_array($data->status, ['Scheduled', 'Completed'], true))
                                                @include('user.record-workflow.action-links', ['workflowActionClass' => 'dropdown-item'])
                                                @if($data->status!='Completed')
                                                <a href="#" class="dropdown-item" style="font-size:10px;" data-toggle="modal"  data-target="#changescheduleModal" onclick="passdetails('{{$data->id}},{{$currentmeetingdate}},{{$data->time}},{{$meetingdate}}')">
                                                   <i class="fa fa-calendar-alt" style="font-size:10px;"></i>&nbsp;&nbsp;Change Schedule
                                                </a>
                                                @endif
                                                @if($data->status!='Completed')
                                                @if($data->meeting_cancel_reason==NULL)
                                                    <a href="#" class="dropdown-item" style="font-size:10px;" data-toggle="modal"  data-target="#cancelmeetingModal" onclick="passidvalue('{{$data->id}},{{$meetingdate}}')">
                                                    <i class="far fa-window-close" style="font-size:10px;"></i>&nbsp;&nbsp;Cancel the Meeting
                                                    </a>
                                                @endif
                                                @endif
                                                @if($data->status === 'Scheduled')
                                                <a class="dropdown-item" href="{{ route('management.recordminutes', $data->id) }}#review-closeout">Meeting closeout</a>
                                                @endif
                                             @endif

                                            </div>
                                        @endif
                                        <a href="#" class="btn btn-sm btn-alt-primary" data-id="{{ $data->id }}" data-toggle="modal" data-placement="top" title="View" data-target="#viewModal{{$data->id}}">
                                            <i class="far fa-eye text-center " style="font-size:10px;cursor:pointer" ></i>
                                        </a>
                                    </div>                      

                                    <div id="viewModal{{$data->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h2 class="modal-title">Detailed View</h2>
                                                    </div>
                                                   
                                                        <table class="table table-vcenter risk-module-table">
                                                            <tr>
                                                                <th style="width:70px;">Date</th>
                                                                <td style="text-transform:capitalize">{{ date('d-m-Y',strtotime($data->date))}}</td>
                                                            </tr>
                                                            
                                                            <tr>
                                                                <th>Time</th>
                                                                <td style="text-transform:capitalize">{{ $data->time }}</td>
                                                            </tr>

                                                            <tr>
                                                              <th>Location</th>
                                                              <td style="text-transform:capitalize">
                                                                @if(is_numeric($data->location))
                                                                    {{ $data->managementLocation ? $data->managementLocation->name:'' }}
                                                                @else
                                                                {{ $data->location }}
                                                                @endif
                                                             </td>
                                                            </tr>

                                                            <tr>
                                                                <th>Agenda Type</th>
                                                                <td style="text-transform:capitalize">
                                                                     <?php
                                                                       $types = explode(',',$data->agenda_type);
                                                                       $types_arr= array();
                                                                     ?>
                                                                     @foreach($types as $type)
                                                                      <?php
                                                                         $typename = DB::table('management_agenda_types')
                                                                                                                      ->where('id',$type)->value('name');
                                                                         array_push($types_arr,$typename);
                                                                         $typedisplay = implode(', ',$types_arr);
                                                                       ?>
                                                                     @endforeach
                                                                    {{$typedisplay}}
                                                                </td>
                                                            </tr>
                                                            
                                                            <tr>
                                                                <th style="vertical-align: top;">Agenda</th>
                                                                <td style="text-transform:capitalize">
                                                                    <?php
                                                                         $points = DB::table('management_agenda_points')
                                                                                                                      ->where('id',$data->agenda_points)->value('points');
                                                                       
                                                                       
                                                                         $point_arrays = explode("\n",$points);
                                                                    ?>
                                                                    <ol>
                                                                        @foreach($point_arrays as $point_array)
                                                                         <li style="margin-bottom:5px;position: relative;left: -12px;">{{$point_array}}</li>
                                                                        @endforeach
                                                                    </ol>
                                                                </td>
                                                            </tr>


                                                            <tr>
                                                                <th>Participants</th>
                                                                <td style="text-transform:capitalize">
                                                                    <?php
                                                                        $userdatas = DB::table('management_review_schedules_participants')
                                                                                                                                ->where('schedule_id',$data->id)
                                                                                                                                ->get(); 
                                                                        $participant_arr = array();                                                                                                                                               
                                                                    ?>
                                                                       @foreach($userdatas as $userdata) 
                                                                        <?php
                                                                            $user_name = DB::table('users')->where('id',$userdata->participants_id)->value('name');
                                                                            array_push($participant_arr,$user_name);
                                                                            $participants = implode(',',$participant_arr);
                                                                        ?>
                                                                       @endforeach
                                                                    {{ucfirst($participants)}}
                                                               </td>
                                                            </tr>

                                                            <tr>
                                                                <th>Participation from Management</th>
                                                                <td style="text-transform:capitalize">
                                                                @if($data->management_participants=='other')
                                                                   {{$data->management_participants_other}}
                                                                @else
                                                                    <?php
                                                                        $manageuserdatas = DB::table('management_review_schedules_management_participants')
                                                                                                                                ->where('schedule_id',$data->id)
                                                                                                                                ->get(); 
                                                                        $manageparticipant_arr = array();                                                                                                                                               
                                                                        ?>
                                                                        @foreach($manageuserdatas as $manageuserdata) 
                                                                            <?php
                                                                                $user_name = DB::table('users')->where('id',$manageuserdata->manage_participant_id)->value('name');
                                                                                array_push($manageparticipant_arr,$user_name);
                                                                                $manageparticipants = implode(',',$manageparticipant_arr);
                                                                            ?>
                                                                        @endforeach
                                                                    {{ucfirst($manageparticipants)}}
                                                                @endif
                                                               </td>
                                                            </tr>
                                                            
                                                            <tr>
                                                                <th>Corrective Action Number</th>
                                                                <td style="font-size:14px;">
                                                                  <?php
                                                                     $correctives = DB::table('corrective')->where('management_review_schedule_id',$data->id)->get();
                                                                  ?>
                                                                  @if(count($correctives)>0)
                                                                   @foreach($correctives as $corrective)
                                                                   <span class="badge bg-success-light">{{$corrective->issueid}}</span>
                                                                   @endforeach
                                                                 @else
                                                                  --
                                                                 @endif
                                                                </td>
                                                            </tr>

                                                            <tr>
                                                                <th>Status</th>
                                                                <td style="text-transform:capitalize;font-size:13px;">@include('shared.tables.workflow-status', ['workflowStatus' => $data->status])</td>
                                                            </tr>

                                                            <tr>
                                                                <th>Added by</th>
                                                                <td style="text-transform:capitalize">{{ $data->addedby ? $data->addedby->name:'' }}</td>
                                                            </tr>

                                                        </table>
                                                    
                                                    <div class="modal-footer">
                                                        @include('user.record-workflow.action-links', ['workflowActionClass' => 'btn btn-outline-primary'])
                                                        <button type="button" class="btn btn-dark" data-dismiss="modal">Close</button>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                   </table>
                    @endif

                  
    </div>
    </div>
    </div>
    <!-- END Dynamic Table Full -->
    </div>

    <!-- cancel meeting starts-->
    <div class="modal fade" id="cancelmeetingModal" tabindex="-1" role="dialog" aria-labelledby="cancelmeetingLabel" aria-hidden="true">
         <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title" id="cancelmeetingLabel"></h6>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <form id="add_meet_cancel" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-success" id="successBtntitle" style="display:none">
                            Meeting Cancelled
                        </div>

                        <div class="alert alert-danger" id="dangerValidationtitle" style="display:none">
                          Email Sending blocked for Cancel Meeting
                        </div>

                        <div class="form-group">
                            <label for="title" class="col-form-label" style="font-size:12px;">Please Specify<span style="color:red">*</span></label>
                            <textarea class="form-control"  style="font-size: 13px;" id="meeting_cancel_reason"  name="meeting_cancel_reason" required></textarea>                                                       
                            <input type="hidden" name="review_id" id="review_id" value=""/>
                        </div>                  
                    </div>
                    
                
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal" style="font-size:12px">Close</button>
                        <button type="submit" class="btn btn-primary" style="font-size:12px">Cancel Meeting</button>
                    </div>
                </form>
                </div>
            </div>
        </div>

<!-- cancel meeting ends-->

<!-- change schedule starts-->
<div class="modal fade" id="changescheduleModal" tabindex="-1" role="dialog" aria-labelledby="changescheduleLabel" aria-hidden="true">
         <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title" id ="updatescheduleLabel"></h6>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <form id="update_schedule" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-success" id="successtitle" style="display:none">
                            Schedule Changed Successfully
                        </div>

                        <div class="alert alert-danger" id="dangerValidationtitle" style="display:none">
                          Some issues with sever. We will try to fix it soon
                        </div>

                        <div class="form-group">
                            <label for="title" class="col-form-label" style="font-size:12px;">Date of Management Review<span style="color:red">*</span></label>
                            <input type="date" style="font-size:13px;width:200px;" class="form-control" id="current_date" name="current_date" data-week-start="1" data-autoclose="true" data-today-highlight="true" data-date-format="dd/mm/yy" placeholder="dd/mm/yy" value="" required>
                            
                        </div>     
                        
                        <div class="form-group">
                            <label for="title" class="col-form-label" style="font-size:12px;">Time<span style="color:red">*</span></label>
                            <input type="time" class="form-control" name="current_time"  id ="current_time" required style="font-size: 13px;width:200px;" placeholder="Time">
                            
                        </div>     

                    </div>
                    
                    <input type="hidden" name="schedule_id" id="schedule_id" value=""/>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal" style="font-size:12px">Close</button>
                        <button type="submit" class="btn btn-primary" style="font-size:12px">Update</button>
                    </div>
                </form>
                </div>
            </div>
        </div>

<!-- change schedule ends-->
   
  @section('sideitem')
    @if($datas->isNotEmpty() && (Gate::allows('management-review-meeting-delete') || Gate::allows('delete-all')))
    <div class="input-group input-group-sm ml-2">
        <button type="button" class="btn btn-sm btn-dual" id="del" value=id[]>
            <i class="fas fa-1x fa-trash" style="color:red;"></i>
        </button>
    </div>
    @endif
    @endsection
   
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>

    <script>
        $(function () {
            const register = $('#management-review-meetings-table');
            if (!register.length) return;
            const table = register.DataTable({
                dom: '<"management-review-dt-toolbar"fl><"management-review-table"t><"management-review-dt-footer"ip>',
                pageLength: 25,
                lengthMenu: [25, 50, 75, 100],
                autoWidth: false,
                order: [],
                columnDefs: [
                    {targets: [0, 7], orderable: false, searchable: false},
                    {targets: 1, visible: false, searchable: false}
                ],
                language: {
                    search: 'Search meetings _INPUT_',
                    searchPlaceholder: 'Search meetings, locations or attendees…',
                    lengthMenu: 'Rows _MENU_',
                    zeroRecords: 'No meetings match your filters.'
                }
            });
            const toolbar = register.closest('.dataTables_wrapper').find('.management-review-dt-toolbar');
            toolbar.find('.dataTables_length').before($('#management-meeting-filters'));
            toolbar.find('input[type="search"]').attr('aria-label', 'Search meetings, locations or attendees');
            $('.management-review-table').attr({role: 'region', 'aria-label': 'Meetings table', tabindex: '0'});
        });
    </script>

   <script>
      let CSRF_TOKEN = "";
        window.onload = function() {
            CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
        }


    // function passidvalue(reviewid)
    // {
    //     document.getElementById('review_id').value=reviewid;
    //     return false;
    // } 
    
    function passidvalue(details)
    {
        var modules = details;
        var modules_array = modules.split(',');
        var heading = 'Reason for Cancelling the Meeting on';
        var heading_value = heading.concat(" ",modules_array[1]);
       
        document.getElementById('review_id').value=modules_array[0];
        document.getElementById('cancelmeetingLabel').innerHTML=heading_value;
        return false;
    }    
    
    $(document).on('submit','#add_meet_cancel',function(e){
      e.preventDefault();

        $.ajax({
                data: {
                    "cancel_reason_value" : $('#meeting_cancel_reason').val(),
                    "review_id_value" : $('#review_id').val(),
                     _token: CSRF_TOKEN
                }
                , url: "{{ route('cancelmeetingreason')}}"
                , type: "POST"
                , success: function(response) {
                    if(response.status == 200)
                    {
                        $('#successBtntitle').css('display', 'block');
                        setTimeout(function() 
                        {
                           window.location.reload();
                        }, 1000);
                       
                    } 
                    else if(response.status == 503)
                    {
                        $('#dangerValidationtitle').css('display', 'block');
                        setTimeout(function() 
                        {
                           window.location.reload();
                        }, 1000);
                    }                    
                }          
            });
    
    });
    
    </script>

    <script>
      function passdetails(details)
        {
            var modules = details;
            var modules_array = modules.split(',');      
            document.getElementById('schedule_id').value=modules_array[0];
            document.getElementById('current_date').value=modules_array[1];
            document.getElementById('current_time').value=modules_array[2];
            var heading = 'Change Schedule for';
            var heading_value = heading.concat(" ",modules_array[3]);
            document.getElementById('updatescheduleLabel').innerHTML=heading_value;
            return false;
        }   
        
        $(document).on('submit','#update_schedule',function(e){
        e.preventDefault();
        console.log($('#current_date').val());
        console.log($('#current_time').val());
        console.log($('#schedule_id').val());

            $.ajax({
                    data: {
                        "date_value" : $('#current_date').val(),
                        "time_value" : $('#current_time').val(),
                        "schedule_id_value" : $('#schedule_id').val(),
                        _token: CSRF_TOKEN
                    }
                    , url: "{{ route('management.updateschedule')}}"
                    , type: "POST"
                    , success: function(response) {
                        console.log(response.status);
                        console.log(response.data);
                        if(response.status == 200)
                        {
                            $('#successtitle').css('display', 'block');
                            location.reload(); 
                        
                        } 
                        else if(response.status == 503)
                        {
                            $('#dangerValidationtitle').css('display', 'block');
                            location.reload(); 
                        }                 
                    }          
                });
        
        });

    </script>

    <script>
        $("#del").click(function(e) {
            e.preventDefault();
            mess1 = "Are you sure?";
                x = confirm(mess1);
                if (x == true) {
                    mess2 = 'Records will be deleted permanently,Press OK to continue.';
                    y = confirm(mess2);
                    if (y == true) {} else {
                        return false;
                    }
                } else {
                    return false;
                }
            const ids = $('input:checkbox:checked').map(function () {
                return /^\d+$/.test(this.id) ? this.id : null;
            }).get();
            if (!ids.length) {
                alert('Select at least one meeting.');
                return;
            }
            $.post("{{ route('management.deletereviewmeeting') }}", { _token: "{{ csrf_token() }}", ids: ids })
                .done(() => location.reload())
                .fail(xhr => alert(xhr.responseJSON?.message || 'Unable to archive the selected meetings.'));
        });



        function confirmclose()
        {                   
            mess1= "Are you sure?";
            x=confirm(mess1);
            if(x==true)
            {
                mess2='This review meeting will be closed,Press OK to continue.';
                y=confirm(mess2);
                if(y==true)
                {

                }
                else
                {
                    return false;
                }
            }
            else
            {
                return false;
            }
        }


</script>


@include('user.managementreview.header_options') 
    





@endcomponent
@endsection