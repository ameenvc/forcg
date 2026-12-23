@extends('pages.datatables')

@section('head')

@endsection



@section('content')
@include('user.objectives.shared.assets')
<div class="content objective-workspace risk-module-page">
@include('user.objectives.shared.header', ['objectivePageTitle' => 'Objective register', 'objectivePageKind' => 'table'])
@if(isset($cycleSummary))@include('user.objectives.insights.cycle-navigation',['filters'=>$cycleFilters,'cycleSummary'=>$cycleSummary])@endif
<?php
$data1=$data2=$data3=$data4=[];
?>
<!-- Ends loading screen  -->
<input type="hidden" value="a1" id="tabselected">
<div class="content objective-module-page" style="width:100%">

    <div class="block block-rounded">
        <div class="block-content block-content-full">
            <!-- <div class="scrollable" id="content"> -->
            <div class="objective-stage-filters" role="group" aria-label="Filter objectives by workflow stage">
                <button type="button" class="objective-stage-filter" data-objective-stage="" aria-pressed="true">All objectives <span>{{ $data->count() }}</span></button>
                @foreach(['Review Pending'=>'Pending review','Reviewed'=>'Awaiting approval','Approved'=>'Approved','Rejected'=>'Needs changes','Resubmit'=>'Resubmission'] as $stage=>$stageLabel)
                <button type="button" class="objective-stage-filter" data-objective-stage="{{ $stage }}" aria-pressed="false">{{ $stageLabel }} <span>{{ $data->where('status',$stage)->count() }}</span></button>
                @endforeach
            </div>
            <div id="objective-register-controls" class="objective-register-controls"></div>
            <div class="table-responsive" id="content">
                <table class="table table-bordered table-striped table-vcenter js-dataTable-full" id="tabledata">
                    <thead>
                        <tr>
                            <th style="position:sticky;top:-1px;width:5%;"></th>
                            <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;width:5%;" data-objective-serial="true">S.No</th>
                            <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;width:5%;">ID</th>
                            <td id="typeselectdata" class="text-center objective-type-cell" data-orderable="false"
                                style="width:8%;text-transform:capitalize;position:sticky;top:-1px;z-index: 1">Type</td>
                            <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;width:25%;">Objective Name</th>
                            <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;width:10%;">Target</th>
                            <th class="text-center" style="width:6%;font-size:10px;text-transform:capitalize;position:sticky;top:-1px;">Achieved</th>
                            <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;width:10%;">Target Date</th>
                            <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px; width:10%">
                                Responsible persons
                            </th>

                            <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1px;z-index: 1;width:5%;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=0;?>
                        @foreach($data as $value)
                            @php
                                $rr = $value->Oid;
                                $day = $value->tardate;
                                $d = strtotime($day);
                                $date = date('Y-m-d',$d);
                                $dt = $value->tardate;
                                $dat= strtotime($dt);
                                $dates = date('Y-m-d',$dat);
                                $status=$value->status;
                                $ldate = date('Y-m-d');
                                $todate=$value->todate;
                                $objective_main_id = isset($cat) && $cat ? $cat.$value->count : '';
                            @endphp
                        <tr data-id="{{$value->Oid}}" data-objective-status="{{ $value->status }}">
                            <td><input class="text-center font-size-sm chckbox" type="checkbox" id="{{ $value->Oid }}" data-status="{{ $value->status }}" data-id="{{ $value->Oid }}" name="id[]"></td>
                            <td class="objective-serial">@include('shared.record-reference',['reference'=>++$no,'referenceUrl'=>route('user.objective.detail',$value->Oid)])</td>
                            <td data-search="{{ $value->objective_id }} {{ $value->legacy_reference ?? '' }}" class="text-center khar" style="font-size:10px">
                                @include('shared.record-reference',['reference'=>$value->objective_id,'referenceUrl'=>route('user.objective.detail',$value->Oid),'referenceTitle'=>$value->objective_id.' · '.$value->status])
                            </td>
                            <td class="text-center objective-type-cell" style="font-size:10px">
                                <em class="text-muted">
                                    @if ($value->objectiveTypes)
                                        {{ $value->objectiveTypes->pluck('name')->implode(', ') }}
                                    @else
                                        {{''}}
                                    @endif
                                </em>
                            </td>
                            <td class="text-center objective-name-cell" style="font-size:10px">
                                <a href="{{route('user.objective.detail', ['id' => $value->Oid])}}">
                                    <em >{{$value->objectives}}</em>@if(isset($value->cycle_view))<small class="objective-register-cycle">{{ $value->cycle_view['label'] }}{{ $value->cycle_view['carried']?' · Carried forward':'' }}</small>@endif
                                </a>
                            </td>
                            @if($value->unit=='No sign')
                                <td class="text-center" style="font-size:10px"><span class="status status-blue" style="font-size:10px">{{ $value->otarget}}</span></td>
                            @else
                                <td class="text-center" style="font-size:10px"><span class="status status-blue" style="font-size:10px">{{ $value->otarget}}&nbsp;{{ $value->unit }}</span></td>
                            @endif
                            @if($value->oachieved || $value->oachieved == '0')
                                <td class="text-center" style="font-size:10px"><span class="status status-blue" style="font-size:10px">{{ $value->oachieved}}@if($value->unit != 'No sign')&nbsp;{{ $value->unit }}@endif</span></td>
                            @else
                                <td class='text-center'>--</td>
                            @endif
                            <td class="text-center" style="font-size:10px;">{{date('M/d/Y',strtotime($value->tardate))}}</td>
                            <td class="objective-people-cell">
                                @php
                                    $responsibilityTokens = array_map('trim', explode(',', (string)$value->responsibility));
                                    $responsibleNames = $users->filter(function($person) use ($responsibilityTokens) { return in_array($person->email, $responsibilityTokens) || in_array($person->name, $responsibilityTokens) || in_array((string)$person->id, $responsibilityTokens, true); })->pluck('name');
                                @endphp
                                @forelse($responsibleNames as $responsibleName)<span class="objective-person">{{ $responsibleName }}</span>@empty<span class="text-muted">Not assigned</span>@endforelse
                            </td>

                            <td>
                                    <div class="objective-row-actions">
                                        <button type="button" class="btn objective-icon-button" data-toggle="dropdown" data-boundary="viewport" aria-haspopup="true" aria-expanded="false" aria-label="More actions for {{ $value->objective_id }}" id="drop{{$value->Oid}}">
                                            <i class="fa fa-fw fa-ellipsis-v" aria-hidden="true"></i>
                                        </button>
                                        <div class="dropdown-menu font-size-sm" aria-labelledby="drop{{$value->Oid}}" id="dropdownMenu{{ $value->Oid }}">
                                            @php
                                                $pre_by = null;
                                                if($value->postedby!=null && $value->new_postedby==null){
                                                    if(DB::table('admins')->where('employeeid',$value->postedby)->first())
                                                        $pre_by = DB::table('admins')->where('employeeid',$value->postedby)->value('email');
                                                    else
                                                        $pre_by = DB::table('users')->where('employeeid',$value->postedby)->value('email');
                                                }else{
                                                    $pre_by = $value->creator ? $value->creator->email : '';
                                                }
                                            @endphp
                                            @if($pre_by ==Auth::user()->email && $value->status=='Rejected')
                                            <a href="{{ url('/user/objectives/resubmit/'. $type .'/?val='.$rr)}}" style="font-size:10px" class="dropdown-item">Resubmit</a>
                                            @endif
                                            @php($workflowAccess = app(\App\Services\ModuleWorkflowAccess::class))
                                            @if($workflowAccess->objective($value,'approve'))
                                            <a href="{{ url('/user/objectives/approve/'. $type .'/?val='.$rr)}}" style="font-size:10px" class="dropdown-item">Approve</a>
                                            @endif
                                            @if($workflowAccess->objective($value,'report'))
                                                <a href="{{ url('/user/objectives/add'.($type ? '/'.$type : '').'?val='.$rr) }}" class="dropdown-item" style="font-size:10px;">Add Report</a>
                                            @endif
                                            @if($workflowAccess->objective($value,'responsibility'))
                                                <a href="{{ route('objective.changeresponsibleperson',['id'=>$rr,'type'=>$type]) }}" class="dropdown-item" style="font-size:10px;">Change Responsible Person</a>
                                            @endif
                                            @if($workflowAccess->objective($value,'review'))
                                                <a href="{{ url('/user/objectives/review'.($type ? '/'.$type : '').'?val='.$rr) }}" style="font-size:10px;" class="dropdown-item">Review</a>
                                            @endif
                                            @if(Auth::user()->email==$pre_by && $value->status=="Review Pending")
                                            <a href="{{ url('/user/objectives/editobjective/'.$type.'?val='.$rr)}}" class="dropdown-item" style="font-size:10px;">Edit</a>
                                            @endif
                                                                                        <a href="{{ url('/user/objectives/repeat/'. $type .'/?val='.$rr)}}" class="dropdown-item" style="font-size:10px;">Repeat for another cycle</a>

                                            @if($value->status=='Review Pending' && Gate::allows('change-objective-reviewer-approver'))
                                            <a href="#" class="dropdown-item" style="font-size:10px;" data-toggle="modal" onclick="changeReviewerModal('{{$value->Oid}}','{{$value->objective_id}}','{{$value->reviewers}}')">Change Reviewer</a>
                                            @endif
                                            @if($value->status=='Reviewed' && Gate::allows('change-objective-reviewer-approver'))
                                            <a href="#" class="dropdown-item" style="font-size:10px;" onclick="changeApproverModal('{{$value->Oid}}','{{$value->objective_id}}','{{$value->approver}}')">Change Approver</a>
                                            @endif

                                        </div>
                                        <button type="button" data-route="{{$value->Oid}}" class="btn objective-icon-button btn-view-detail" data-id="{{ $value->Oid }}" aria-label="View objective {{ $value->objective_id }}"><i class="far fa-eye" aria-hidden="true"></i></button>
                                        <a aria-label="Performance report for {{ $value->objective_id }}" href="{{ url('/user/objectives/viewreport/'.$rr)}}" style="font-size:10px;text-decoration:none" class="btn btn-sm btn-alt-primary" data-toggle="tooltip" data-placement="top" title="Report">
                                            <i class="si si-pie-chart fa-2x font-weight-bold " style="font-size:10px"></i>
                                        </a>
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
<div id="view-modal"></div>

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
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- END Apps Modal -->
<!-- Change Reviwer Modal -->
<div class="modal fade" id="changeReviewerModal" tabindex="-1" role="dialog" aria-labelledby="changeReviewerModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="changeReviewerModalLabel">Change Reviewer</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="alert alert-success" id="successBtn2" style="display:none;font-size:12px;"></strong></div>
            <ul class="alert alert-danger" id="dangerBtn2" style="display:none;font-size:12px;"></ul>
            <form>
                @csrf
                <?php
                        $objective_reviewers = App\UserGate::where('key', 'objective-reviewer')->pluck('users_id')->unique()->toArray();
                ?>
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-sm-12">
                            <input type="hidden" name="Oid1" id="Oid1" value="">
                            <label for="reviewers" class="col-sm-12 col-form-label" style="font-size:13px;">Reviewers <span style="color:red">*</span></label>
                            <div class="col-sm-12">
                                <select data-people-select class="form-control" name="changereviewer[]" id="changeReviewer" style="font-size: 12px;width:100%;" multiple required data-placeholder="Choose Reviewers">
                                    @if(count($users)>0)
                                        @foreach($users as $user)
                                            @if(in_array($user->id,$objective_reviewers))
                                            <option value="{{$user->id}}"> {{$user->name}}</option>
                                            @endif
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"
                        style="font-size:12px">Close</button>
                    <button type="button" class="btn btn-primary" style="font-size:12px" id="changeReviewerSubmit">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Chnage Reviewer Modal End -->
<!-- Change Approver Modal -->
<div class="modal fade" id="changeApproverModal" tabindex="-1" role="dialog" aria-labelledby="changeApproverModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="changeApproverModalLabel">Change Approver</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="alert alert-success" id="successBtn1" style="display:none;font-size:12px;"></div>
            <ul class="alert alert-danger" id="dangerBtn1" style="display:none;font-size:12px;"></ul>
            <form>
                @csrf
                <?php
                    $objective_approvers = App\UserGate::where('key', 'objective-approver')->pluck('users_id')->unique()->toArray();
                ?>
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-sm-12">
                            <input type="hidden" name="Oid" id="Oid" value="">
                            <label for="responsible" class="col-sm-12 col-form-label" style="font-size:13px;">Approver <span style="color:red">*</span></label>
                            <div class="col-sm-12">
                                <select data-people-select class="form-control" name="changeapprover" id="changeApprover" style="font-size: 12px;width:100%;" required data-placeholder="Select Approver">
                                    <option></option>
                                    @if(count($users)>0)
                                        @foreach($users as $user)
                                            @if(in_array($user->id,$objective_approvers))
                                                <option value="{{$user->id}}">{{$user->name}}</option>
                                            @endif
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"
                        style="font-size:12px">Close</button>
                    <button type="button" class="btn btn-primary" style="font-size:12px" id="submitApprover">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Chnage Approver Modal End -->
@include('exporting.forobjectives')
<script src="{{ asset('js/jquery.min.js') }}"></script>
{{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/js/select2.min.js"></script> --}}

<script>
    let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
    let review_route = "{{ route('objectives.ajaxReview') }}";
    let approve_route = "{{ route('objectives.ajaxApprove') }}";

    $(document).ready(function() {
        let ids = "{{ $obj_ids }}";
        ids = ids.split(',');
        for (let i = 0; i < ids.length; i++) {
            $('#drop' + ids[i]).tooltip();
        }
    });

    function onClickExport(type) {
        table = $('#tabledata').DataTable();
        headings = [
            "Sl No", "Objective ID", "Objective Type", "Objective Name", "Target",
            "Acheived", "Target Date", "Responsible Person", "Process Stage"
        ];
        var ids = [];
        var department = "{{ request()->route('dept') }}";
        var division = "{{ request()->route('division') }}";
        var subDivision = "{{ request()->route('subdivision') }}";
        var contextData = {
            department,
            division,
            subDivision
        };

        table.rows({ search: 'applied' }).every(function () {
            ids.push($(this.node()).data('id'));
        });




        $.ajax({
            url: "{{ route('objective.exportData') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                format: type,
                headings: headings,
                ids: ids,
                contextData: contextData
            },
            xhrFields: {
                responseType: 'blob'
            },
            success: function(blob, status, xhr) {

                // Get filename from response header
                let filename = "download";

                const disposition = xhr.getResponseHeader('Content-Disposition');
                if (disposition && disposition.indexOf('filename=') !== -1) {
                    filename = disposition
                        .split('filename=')[1]
                        .replace(/"/g, '');
                }

                // Create download link
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');

                a.href = url;
                a.download = filename;

                document.body.appendChild(a);
                a.click();

                a.remove();
                window.URL.revokeObjectURL(url);
            },
            error: function(xhr) {
                console.error(xhr);
            }
        });
    }

    $("#del").click(function() {
        let dataArr = [];
        if ($('input:checkbox:checked').length > 0) {
            $('input:checkbox:checked').each(function() {
                dataArr.push($(this).attr('id'));
                $.ajax({
                    type: 'get'
                    , url: "{{route('deleteobjectives')}}" + "?val=" + $(this).attr('id')
                    , success: function(response) {
                        window.location.href = "{{url('/user/objectives/folders')}}";
                    }
                    , error: function(response) {
                        console.log(response);
                    }
                });
            });

        } else {
            alert('No Record Selected');
        }
    });

    $(function () {
        const createHeadingSelect = (
            headingName = '', headingId = '',
            values = '', dropdownId = '', columnIndex = 0
        ) => {
            let nameArr = values.split(',');
            let optionText = "";
            for (let i = 0; i < nameArr.length; i++) {
                const option = document.createElement('option'); option.value = nameArr[i]; option.textContent = nameArr[i]; optionText += option.outerHTML;
            }
            $("#tabledata").one("preInit.dt", function() {
                let table = $('#tabledata').DataTable();
                const heading = $(`<select class="headingselect"
                        style="width:120px;margin-left:10px;" id="${dropdownId}">
                            <option value="">${headingName}&nbsp;&nbsp;&#9207;</option>${optionText}
                        </select>`);
                $('#' + headingId).html(heading);
                $("#" + dropdownId).on('change', function() {
                    if ($(this).val()) {
                        table.columns(columnIndex).search($(this).val()).draw();
                        $(this).addClass('text-primary');
                        $("#" + dropdownId +  "option").css('color', 'black')
                    } else {
                        table.columns(columnIndex).search('').draw(); $(this).removeClass('text-primary');
                    }
                });
            });
        }

        // Type
        const typeNames = @json($allTypeNames);
        createHeadingSelect('Type', 'typeselectdata', typeNames, 'type_dropdown', 3);

        // Responsible Person
        // const responsiblePersonNames = "{{-- $allResponsiblePersonNames --}}";
        // createHeadingSelect('Responsible Person', 'responsiblepersonselectdata', responsiblePersonNames, 'responsible_person_dropdown', 10);
    });
    $('body').on('click', '.btn-view-detail', function (event) {
        event.preventDefault();
        const id = $(this).attr('data-route');
        $.ajax({
            url : window.location.origin +`/user/objectives/${id}/show`,
            type: 'GET',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (data) {
                if (data.success) {
                    $('#view-modal').html(data.view)
                    const modalEle = $(`#viewModal${data.id}`);
                    modalEle.modal('show');
                } else {
                    alert('Data is not found');
                }
            },
            error: function () {
                alert('Unable to open this objective. Please try again.');
            }
        });
    });
</script>

<script>
    $("#editobj").click(function() {
        let dataArr = [];
        let group = [];
        let d;
        let all;
        if ($('input:checkbox:checked').length > 0) {
            $('input:checkbox:checked').each(function() {
                dataArr.push($(this).attr('id'));

                all = "" + dataArr;
                group.push(all); // push all checkbox values into an array


            });
            $.ajax({
                type: 'get'
                , url: "{{route('editobj')}}" + "?val=" + (all)
                , success: function(response) {

                    window.location.href = "{{route('editobj')}}" + "?val=" + (all);

                }
                , error: function(err) {
                    console.log(err);
                }
            });

        } else {
            alert('No Record Selected');
        }
    });

    function unique(array) {
        return array.filter(function(el, index, arr) {
            return index == arr.indexOf(el);
        });
    }

    $(document).ready(function() {
        let status_array = [];
        let selected_ids = [];

        $('.chckbox').on('change', function() {
            let counter = 0;
            status_array = $('input[type="checkbox"]').map(function() {
                let if_checked = $(this).is(':checked');
                status_array[counter] = if_checked ? $(this).data('status') : null;
                counter++;

                return status_array[counter - 1];
            }).get();

            selected_ids = $('input[type="checkbox"]').map(function() {
                let if_checked = $(this).is(':checked');
                selected_ids[counter] = if_checked ? $(this).data('id') : null;
                counter++;

                return selected_ids[counter - 1];
            }).get();


            let status_array_filtered_blue_length = status_array.filter(x => x == 'Reviewed').length;
            let status_array_filtered_yellow_length = status_array.filter(x => x == 'Review Pending').length;
            let approve_button_selector = $('#approve_button');
            let review_button_selector = $('#review_button');

            if (status_array_filtered_yellow_length > 1 && status_array_filtered_blue_length > 1) {
                review_button_selector.addClass('d-none');
                review_button_selector.removeClass('d-inline-block');
                approve_button_selector.addClass('d-none');
                approve_button_selector.removeClass('d-inline-block');
            } else {

                if (status_array_filtered_yellow_length > 1) {
                    review_button_selector.removeClass('d-none');
                    review_button_selector.addClass('d-inline-block');
                    approve_button_selector.addClass('d-none');
                } else {
                    review_button_selector.addClass('d-none');
                    review_button_selector.removeClass('d-inline-block');
                }

                if (status_array_filtered_blue_length > 1) {
                    approve_button_selector.removeClass('d-none');
                    approve_button_selector.addClass('d-inline-block');
                    review_button_selector.addClass('d-none');
                } else {
                    approve_button_selector.addClass('d-none');
                    approve_button_selector.removeClass('d-inline-block');
                }
            }

            approve_button_selector.on('click', function() {
                Swal.fire({
                    text: "Did you carefully review the selected objectives before granting your approval?"
                    , icon: "warning"
                    , showCancelButton: true
                    , confirmButtonColor: "#3085d6"
                    , cancelButtonColor: "#d33"
                    , confirmButtonText: "Yes"
                , }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            type: 'POST'
                            , data: {
                                ids: selected_ids
                                , _token: CSRF_TOKEN
                            }
                            , url: approve_route
                            , success: function() {
                                window.location.reload();
                            }
                            , error: function(err) {
                                Swal.fire('Decision not saved', err.responseJSON?.message || 'Refresh the register and try again.', 'error');
                            }
                        });


                    }
                });

            });

            review_button_selector.on('click', function() {
                Swal.fire({
                    text: "Are you sure you have completed reviewing the selected objectives?"
                    , icon: "warning"
                    , showCancelButton: true
                    , confirmButtonColor: "#3085d6"
                    , cancelButtonColor: "#d33"
                    , confirmButtonText: "Yes"
                , }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            type: 'POST'
                            , data: {
                                ids: selected_ids
                                , _token: CSRF_TOKEN
                            }
                            , url: review_route
                            , success: function() {
                                window.location.reload();
                            }
                            , error: function(err) {
                                Swal.fire('Decision not saved', err.responseJSON?.message || 'Refresh the register and try again.', 'error');
                            }
                        });


                    }
                });

            });


        });



        let years = [];
        let year_text = "";
        let dept = "{{ Session::get('objdept')}}"
        let division = "{{ $division_name }}";
        let division_text = "";
        if (division != 0) {
            division_text = `<li class="breadcrumb-item" aria-current="page">
                <a class="link-fx" href="#">${division}</a>
            </li>`;
        }

        let subdivision = "{{ $subdivision_name }}";
        let subdivision_text = "";
        if (subdivision != 0) {
            subdivision_text = `<li class="breadcrumb-item" aria-current="page">
            <a class="link-fx" href="#">${subdivision}</a>
        </li>`;
        }


        for (let i = 0; i < years.length; i++) {
            year_text += `<option value="${years[i]}">${years[i]}</option>`;
        }
        $("#tabledata").one("preInit.dt", function() {
            let table = $('#tabledata').DataTable();
            $button0 = $(`<button type="button" class="btn text-white mr-2 d-none" style="font-size: 13px;background-color:#118987" id="approve_button">Approve</button>`);
            $button_review = $(`<button type="button" class="btn btn-warning text-white mr-2 d-none" style="font-size: 13px;" id="review_button">Review</button>`);
            $button = $(`<select class="form-control" style="font-size: 13px;display: inline-block;width:100px;" id="year_dropdown">
            <option value="0" selected>Year</option>` +
                year_text +
                `</select>`);

            $button1 = $(`
                        <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb" style="font-size: 13px;display: inline-block">
                            <ol class="breadcrumb breadcrumb-alt">
                                <li class="breadcrumb-item">Objectives</li>
                                <li class="breadcrumb-item" aria-current="page">
                                    <a class="link-fx" href="#">${dept}</a>
                                </li>` + division_text + subdivision_text + `</ol>
                        </nav>
                    `);


            $("#objective-register-controls").append($(`<form method="get" class="objective-register-cycle-filter"><input type="hidden" name="period" value="all"><label for="register-cycle-year">Cycle start year</label><input type="number" class="form-control" id="register-cycle-year" name="year" min="1900" max="9998" placeholder="All cycles" value="{{ request('year') }}"><button type="submit" class="btn objective-secondary">Apply</button></form>`));
            $("#objective-register-controls").append($button0);
            $("#objective-register-controls").append($button_review);
            // $("#tabledata_length").append($button1);

            $button.button();
            $button0.button();
            $button_review.button();
            $button1.button();



        });

    });
    function changeApproverModal(id,objective_id,approver=null) {
        $('#changeApprover').select2();
        $('#Oid').val(id);
        $('#changeApprover').val(null).trigger('change');
        if(approver){
            $('#changeApprover').val(approver).trigger('change');
        }
        $('#successBtn1').html('Approver has been successfully changed for Objective Id: <strong>' + objective_id + '</strong>');
        $('#changeApproverModal').modal('show');
    }
    $("#submitApprover").on("click",function changeApprover() {
        var error_selector = $('#dangerBtn1');
        var success_selector = $('#successBtn1');

        function showError() {
            success_selector.addClass('d-none');
            success_selector.removeClass('d-block');

            error_selector.addClass('d-block');
            error_selector.removeClass('d-none');
        }

        function showSuccess() {
            success_selector.addClass('d-block');
            success_selector.removeClass('d-none');

            error_selector.addClass('d-none');
            error_selector.removeClass('d-block');
        }
        var formData = new FormData();
        formData.append('Oid',$('#Oid').val());
        formData.append('approver',$('#changeApprover').val());
        $.ajax({
            url: "{{ route('objectives.changeApprover') }}",
            headers: {
                'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content'),
                'accept': 'application/json'
            },
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.error != null) {
                    showError();
                    error_selector.empty();
                    $.each(response.error, function(index, errorMessage) {
                        error_selector.append(`<li>${errorMessage}</li>`);
                    });
                } else {
                    showSuccess();
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                }
            },
            error: function(err) {
                showError();

                if (err.status === 500) {
                    error_selector.empty().append(
                        `<li>Some server errors happened, we are trying to fix them soon.</li>`
                    )
                } else if (err.status === 422) {
                    for (let i in err.responseJSON.errors) {
                        error_selector.empty().append(`<li>${err.responseJSON.errors[i]}</li>`)
                    }
                }
            }
        });
    });
    function changeReviewerModal(id,objective_id,reviewers=null) {
        $('#changeReviewer').select2();
        $('#Oid1').val(id);
        $('#changeReviewer').val([]).trigger('change');
        let $reviewersArray = reviewers ? reviewers.split(',') : [];
        if(reviewers){
            $('#changeReviewer').val($reviewersArray).trigger('change');
        }
        $('#successBtn2').html('Reviewers have been successfully changed for Objective Id: <strong>' + objective_id + '</strong>');
        $('#changeReviewerModal').modal('show');
    }
    $('#changeReviewerSubmit').on('click',function changeReviewer() {
        var error_selector = $('#dangerBtn2');
        var success_selector = $('#successBtn2');

        function showError() {
            success_selector.addClass('d-none');
            success_selector.removeClass('d-block');

            error_selector.addClass('d-block');
            error_selector.removeClass('d-none');
        }

        function showSuccess() {
            success_selector.addClass('d-block');
            success_selector.removeClass('d-none');

            error_selector.addClass('d-none');
            error_selector.removeClass('d-block');
        }
        var formData = new FormData();
        formData.append('Oid',$('#Oid1').val());
        formData.append('reviewer',$('#changeReviewer').val());
        $.ajax({
            url: "{{ route('objectives.changeReviewer') }}",
            headers: {
                'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content'),
                'accept': 'application/json'
            },
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.error != null) {
                    showError();
                    error_selector.empty();
                    $.each(response.error, function(index, errorMessage) {
                        error_selector.append(`<li>${errorMessage}</li>`);
                    });
                } else {
                    showSuccess();
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                }
            },
            error: function(err) {
                showError();

                if (err.status === 500) {
                    error_selector.empty().append(
                        `<li>Some server errors happened, we are trying to fix them soon.</li>`
                    )
                } else if (err.status === 422) {
                    for (let i in err.responseJSON.errors) {
                        error_selector.empty().append(`<li>${err.responseJSON.errors[i]}</li>`)
                    }
                }
            }
        });
    });
</script>
</div>
@endsection
@section('javascript')

@endsection

@section('sideitem')
@if(Gate::allows('edit-objective'))
<div class="input-group input-group-sm ml-2">
    <button type="button" class="btn btn-sm btn-dual" id="editobj" style="margin-left:430px;" value=id[]>
        <i class="fa fa-1x fa-edit" style="color:grey;"></i>
    </button>
</div>
@endif
@if(Gate::allows('delete-objective'))
<div class="input-group input-group-sm ml-2">
    <button type="button" class="btn btn-sm btn-dual" id="del" value=id[]>
        <i class="fas fa-1x fa-trash" style="color:red;"></i>
    </button>
</div>
@endif
@endsection
