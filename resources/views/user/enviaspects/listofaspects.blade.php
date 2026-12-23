@extends('pages.datatables')
@section('content')
@include('user.assessment.header', [
    'assessmentModule' => 'Environmental Aspects',
    'assessmentTitle' => 'Grouped department aspects',
    'assessmentIcon' => 'layers',
    'assessmentActive' => 'grouped',
    'assessmentCreate' => url('user/enviaspects/add'),
])

<style>
    .header {
        margin-left: 30%;
        margin-bottom: -4%;
    }


    body {
        overflow-y: auto;
    }

    .status-warning {
        color: #af6f1e;
        background-color: #fbdece;
        border-color: #fbf4ea;
    }

    .status-red {
        color: #af1e1e;
        background-color: #f8d4d4;
        border-color: #fbeaea;
    }

    .status-blue {
        color: #25499c;
        background-color: #d9e2f6;
        border-color: #d9e2f6;
    }

    .status-success {
        color: #176044;
        background-color: #e0edcf;
        border-color: #bff0dd;
    }

    .status {
        display: inline-block;
        padding: 7px 5px 5px 7px;
        font-size: 75%;
        font-weight: 600;
        line-height: 1;
        text-align: center;
        white-space: nowrap;
        vertical-align: baseline;
        border-radius: 0.25rem;
        transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }

</style>


    <input type="hidden" value="a1" id="tabselected">

    <!-- END Hero -->

    <!-- Page Content -->
    <div class="content" style="width:100%">
        <!-- Dynamic Table Full -->

        <div class="block block-rounded assessment-grouped-card">

            <div class="block-content block-content-full">
                <div class="assessment-grouped-controls justify-content-end">
                    <div class="assessment-grouped-tools">@include('user.assessment.grouped-export-tools')</div>
                </div>
                <div id="content" class="table-responsive" tabindex="0" role="region" aria-label="Grouped aspects register">
                    <table class="assessment-register assessment-grouped-table risk-module-page table table-bordered table-vcenter js-dataTable-full" style="position:relative;">
                        @if(count($data)>0)
                        @foreach($data as $value)

                        <?php
                                                        $cats=$value->department;
                                                        $color=null;
                                                        $count=$value->count;
                                                    ?>
                        <?php
                                                    $rr=$value->Eid;
                                                    $btnid=$value->Eid."1";
                                                    $spnid=$value->Eid."2";
                                                    $dropid=$value->Eid."3";
                                                    ?>
                        <thead>
                            <tr>

                                <th colspan="9" style="font-size:10px;width: 75px;text-transform:capitalize;position:sticky;top:-1"> <label style="font-size: 12px;font-weight:bold;">Location:</label><label style="font-size:11px;color:gray;">{{ $value->location }}</label></th>
                                <th style="position:sticky;top:-1;width: 15px;">
                                    <div class="input-group input-group-sm">
                                        <a type="button" href="{{url('/user/enviaspects/addaspect?val='.$rr)}}" class="btn btn-sm btn-dual" style="margin-left:8px;" style="">
                                            <i class="fa fa-1x fa-plus" style="color:grey;"></i>
                                        </a>
                                    </div>
                                </th>
                            </tr>
                            <tr>
                                <th colspan="8" style="font-size:10px;width: 75px;position:sticky;top:-1"> <label style="font-size: 12px;font-weight:bold;text-transform:capitalize;">Activity:</label><label style="font-size:11px;text-transform:capitalize;color:gray;">{{ $value->activity }}</label> @include('user.assessment.reference', ['environmentalReference' => true, 'itemReference' => false, 'referenceId' => $value->Eid])</th>

                                <?php
                                                                $count=0;
                                                            ?>
                                <!-- condition to wether or not activity has aspects-->
                                @foreach($data2 as $dat)
                                @if($dat->Eid==$value->Eid)
                                <?php $count=$count+1;?>
                                @endif
                                @endforeach
                                <!--it will check whether an activity has aspects or not-->
                                @if($count>0)
                                <!--code to display activity on the first row-->
                                @foreach($data2 as $dat)
                                <?php
                                    $cats=$value->department;
                                    $HS=$dat->HS;
                                    $color=null;
                                    $count=$value->count;
                                ?>
                                @if ($HS == "HS")
                                <?php $color="red";?>
                                @elseif($HS == "MS")
                                <?php $color="orange";?>
                                @else
                                <?php $color="#40ff00";?>
                                @endif
                                @if($dat->Eid==$value->Eid)
                                <?php
                                    //below line is to prevent aspect from not to display in next row which is already been displayed in first row
                                    $slno=$dat->slno;
                                ?>

                                <div class="dropdown">
                                    <td>
                                        <button type="button" class="btn register-action-menu" data-toggle="dropdown" aria-label="Aspect actions" aria-expanded="false"><i class="fas fa-ellipsis-v" aria-hidden="true"></i></button>
                                        <div class="dropdown-menu font-size-sm">
                                            @if($dat->status=='Reviewed' && in_array(Auth::user()->email, $hses->toArray()))
                                            <a class='dropdown-item' style="font-size:10px" href="{{ route('user.enviaspects.approve', ['id' => $rr]) }}"><i class="fas fa-check"></i> Approve Aspect</a>
                                            @endif
                                            @if(Gate::allows('edit-enviaspect') || Gate::allows('edit-all'))
                                            <a class='dropdown-item' style="font-size:10px" href="{{url('/user/enviaspects/newedit?val='.$rr)}}"><i class="fas fa-edit" style="font-size:10px;"></i> Edit</a>
                                            @endif
                                            <a class='dropdown-item' style="font-size:10px" href="{{url('/user/enviaspects/addaspect?val='.$rr)}}"><i class="si si-plus" style="font-size:10px;"></i> Add Aspects</a>

                                            @if(Auth::user()->email === $dat->useremail && $dat->status === 'Rejected')
                                                <a class="dropdown-item" href="{{ url('/user/enviaspects/resubmit?val='.$rr) }}">Resubmit aspects</a>
                                            @endif
                                            @if(Gate::allows('delete-enviaspect') || Gate::allows('delete-all') ||
                                                (Auth::user()->email === $dat->useremail && in_array($dat->status, ['Review Pending', 'Rejected'], true)))
                                                @if(in_array($dat->status, ['Review Pending', 'Rejected'], true))
                                                    <a class="dropdown-item" href="{{ url('/user/enviaspects/deleteaspect?val='.$rr) }}">Delete aspects</a>
                                                @endif
                                                @include('user.assessment.archive-form', ['archiveModule' => 'enviaspects', 'archiveId' => $rr])
                                            @endif

                                            @if($dat->status=='Reviewed' && Gate::allows('enviaspect-secondary-review'))
                                            <a class='dropdown-item' style="font-size:10px" href="{{url('/user/enviaspects/secondaryreview?val='.$rr)}}">
                                                <svg xmlns="http://www.w3.org/2000/svg" height="1em" viewBox="0 0 512 512">
                                                    <path d="M256 96c38.4 0 73.7 13.5 101.3 36.1l-32.6 32.6c-4.6 4.6-5.9 11.5-3.5 17.4s8.3 9.9 14.8 9.9H448c8.8 0 16-7.2 16-16V64c0-6.5-3.9-12.3-9.9-14.8s-12.9-1.1-17.4 3.5l-34 34C363.4 52.6 312.1 32 256 32c-10.9 0-21.5 .8-32 2.3V99.2c10.3-2.1 21-3.2 32-3.2zM132.1 154.7l32.6 32.6c4.6 4.6 11.5 5.9 17.4 3.5s9.9-8.3 9.9-14.8V64c0-8.8-7.2-16-16-16H64c-6.5 0-12.3 3.9-14.8 9.9s-1.1 12.9 3.5 17.4l34 34C52.6 148.6 32 199.9 32 256c0 10.9 .8 21.5 2.3 32H99.2c-2.1-10.3-3.2-21-3.2-32c0-38.4 13.5-73.7 36.1-101.3zM477.7 224H412.8c2.1 10.3 3.2 21 3.2 32c0 38.4-13.5 73.7-36.1 101.3l-32.6-32.6c-4.6-4.6-11.5-5.9-17.4-3.5s-9.9 8.3-9.9 14.8V448c0 8.8 7.2 16 16 16H448c6.5 0 12.3-3.9 14.8-9.9s1.1-12.9-3.5-17.4l-34-34C459.4 363.4 480 312.1 480 256c0-10.9-.8-21.5-2.3-32zM256 416c-38.4 0-73.7-13.5-101.3-36.1l32.6-32.6c4.6-4.6 5.9-11.5 3.5-17.4s-8.3-9.9-14.8-9.9H64c-8.8 0-16 7.2-16 16l0 112c0 6.5 3.9 12.3 9.9 14.8s12.9 1.1 17.4-3.5l34-34C148.6 459.4 199.9 480 256 480c10.9 0 21.5-.8 32-2.3V412.8c-10.3 2.1-21 3.2-32 3.2z" />
                                                </svg> Periodic Review
                                            </a>
                                            @endif

                                            @if($dat->status=='Review Pending')
                                            @foreach($hses as $h)
                                            @if(Auth::user()->email==$h)
                                            <a class='dropdown-item' style="font-size:10px" href="{{url('/user/enviaspects/review?val='.$rr)}}"><i class="fas fa-redo-alt" style="font-size:10px;"></i> Review</a>
                                            @endif
                                            @endforeach
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @include('user.assessment.preview-button', ['detailUrl' => request()->is('user/enviaspects/listofaspects/*') ? request()->fullUrlWithQuery(['layout' => null, 'assessment' => $value->Eid]) : url('user/enviaspects/all').'?assessment='.$value->Eid, 'previewItem' => null, 'previewLabel' => $value->activity])
                                    </td>
                                    @break
                                    @endif
                                    @endforeach
                                    @else

                                    <td>
                                        <button type="button" class="btn register-action-menu" data-toggle="dropdown" aria-label="Aspect actions" aria-expanded="false"><i class="fas fa-ellipsis-v" aria-hidden="true"></i></button>
                                        <div class="dropdown-menu font-size-sm">
                                            <a class='dropdown-item' style="font-size:10px" href="{{url('/user/enviaspects/newedit?val='.$rr)}}"><i class="fas fa-edit" style="font-size:10px;"></i> Edit</a>
                                            <a class='dropdown-item' style="font-size:10px;" href="{{url('/user/enviaspects/addaspect?val='.$rr)}}"><i class="si si-plus" style="font-size:10px;"></i> Add Aspects</a>
                                            @if(Auth::user()->email==$dat->useremail)
                                            @if($dat->status=='Rejected')
                                            <a class='dropdown-item' style="font-size:10px;" href="{{url('/user/enviaspects/resubmit?val='.$rr)}}"><i class="fas fa-paper-plane" style="font-size:10px;"></i> Resubmit Aspects</a>
                                            @endif
                                            @endif
                                            @if(Gate::allows('delete-enviaspect') || Gate::allows('delete-all') ||
                                                (Auth::user()->email === $dat->useremail && in_array($dat->status, ['Review Pending', 'Rejected'], true)))
                                                @if(in_array($dat->status, ['Review Pending', 'Rejected'], true))
                                                    <a class="dropdown-item" href="{{ url('/user/enviaspects/deleteaspect?val='.$rr) }}">Delete aspects</a>
                                                @endif
                                                @include('user.assessment.archive-form', ['archiveModule' => 'enviaspects', 'archiveId' => $rr])
                                            @endif
                                            @foreach($dep as $d)
                                            @if($dat->status=='Reviewed' && Gate::allows('enviaspect-secondary-review'))
                                            <a class='dropdown-item' style="font-size:10px;" href="{{url('/user/enviaspects/secondaryreview?val='.$rr)}}">
                                                <svg xmlns="http://www.w3.org/2000/svg" height="1em" viewBox="0 0 512 512">
                                                    <path d="M256 96c38.4 0 73.7 13.5 101.3 36.1l-32.6 32.6c-4.6 4.6-5.9 11.5-3.5 17.4s8.3 9.9 14.8 9.9H448c8.8 0 16-7.2 16-16V64c0-6.5-3.9-12.3-9.9-14.8s-12.9-1.1-17.4 3.5l-34 34C363.4 52.6 312.1 32 256 32c-10.9 0-21.5 .8-32 2.3V99.2c10.3-2.1 21-3.2 32-3.2zM132.1 154.7l32.6 32.6c4.6 4.6 11.5 5.9 17.4 3.5s9.9-8.3 9.9-14.8V64c0-8.8-7.2-16-16-16H64c-6.5 0-12.3 3.9-14.8 9.9s-1.1 12.9 3.5 17.4l34 34C52.6 148.6 32 199.9 32 256c0 10.9 .8 21.5 2.3 32H99.2c-2.1-10.3-3.2-21-3.2-32c0-38.4 13.5-73.7 36.1-101.3zM477.7 224H412.8c2.1 10.3 3.2 21 3.2 32c0 38.4-13.5 73.7-36.1 101.3l-32.6-32.6c-4.6-4.6-11.5-5.9-17.4-3.5s-9.9 8.3-9.9 14.8V448c0 8.8 7.2 16 16 16H448c6.5 0 12.3-3.9 14.8-9.9s1.1-12.9-3.5-17.4l-34-34C459.4 363.4 480 312.1 480 256c0-10.9-.8-21.5-2.3-32zM256 416c-38.4 0-73.7-13.5-101.3-36.1l32.6-32.6c4.6-4.6 5.9-11.5 3.5-17.4s-8.3-9.9-14.8-9.9H64c-8.8 0-16 7.2-16 16l0 112c0 6.5 3.9 12.3 9.9 14.8s12.9 1.1 17.4-3.5l34-34C148.6 459.4 199.9 480 256 480c10.9 0 21.5-.8 32-2.3V412.8c-10.3 2.1-21 3.2-32 3.2z" />
                                                </svg> Periodic Review
                                            </a>
                                            @endif
                                            @endforeach
                                            @if($dat->status=='Review Pending')
                                            @foreach($hses as $h)
                                            @if(Auth::user()->email==$h)
                                            <a class='dropdown-item' style="font-size:10px" href="{{url('/user/enviaspects/review?val='.$rr)}}"><i class="fas fa-redo-alt" style="font-size:10px;"></i> Review</a>
                                            @endif
                                            @endforeach
                                            @endif
                                        </div>
                                    </td>
                                    <td></td>
                                    @endif
                                    <!--end of code for displaying aspects in first row-->



                            </tr>
                            <tr>
                                <th style="position:sticky;top:-1;width: 15px;"></th>
                                <th class="text-center" style="font-size:10px;width: 75px;text-transform:capitalize;position:sticky;top:-1">Slno</th>
                                <th class="text-center" style="font-size:10px;width: 50px;text-transform:capitalize;position:sticky;top:-1"> ID</th>
                                <!-- <th class="text-center" style="font-size:10px;width: 75px;text-transform:capitalize;position:sticky;top:-1">Department</th> -->
                                <!-- <th class="text-center" style="font-size:10px;width: 75px;text-transform:capitalize;position:sticky;top:-1">Location</th>
                                                        <th class="text-center" style="font-size:10px;width: 100px;text-transform:capitalize;position:sticky;top:-1">Activity</th> -->
                                <th class="text-center" style="font-size:10px;width:  200px;text-transform:capitalize;position:sticky;top:-1">Environmental Aspects</th>
                                <th class="text-center" style="font-size:10px;width:  100px;text-transform:capitalize;position:sticky;top:-1">Potential<br> Impact</th>
                                <th class="text-center" style="font-size:10px;width: 100px;text-transform:capitalize;position:sticky;top:-1">Significance</th>
                                <th class="text-center" style="font-size:10px;width: 100px;text-transform:capitalize;position:sticky;top:-1">Process Stage</th>
                                <th class="text-center" style="font-size:10px;width: 100px;text-transform:capitalize;position:sticky;top:-1">Reviewed Date</th>
                                <th class="text-center" style="font-size:10px;width: 100px;text-transform:capitalize;position:sticky;top:-1">Actions</th>
                                <th class="text-center" style="font-size:10px;width: 75px;text-transform:capitalize;position:sticky;top:-1"></th>
                                <th class="text-center" style="font-size:10px;width: 75px;text-transform:capitalize;position:sticky;top:-1">View</th>
                            </tr>
                        </thead>


                        <tbody>
                            @foreach($data2 as $dat)

                            @php
                            $cats=$value->department;
                            $cat=$code;
                            $HS=$dat->HS;
                            $color=null;
                            $count=$value->count;
                            @endphp
                            @if ($HS == "HS")
                            <?php $color="red";?>
                            @elseif($HS == "MS")
                            <?php $color="orange";?>
                            @else
                            <?php $color="#40ff00";?>
                            @endif
                            @if( $dat->Eid==$value->Eid)


                            <tr style="background-color:white;">
                                <td><input type="checkbox" id="{{ $dat->slno}}" name="id[]"></td>
                                <td class="text-center " style="font-size:10px;width: 50px;">{{ $no=$no+1}}</td>
                                <td class="text-center " style="font-size:10px;width: 50px;color:black"><?=$cat?>@include('user.assessment.reference', ['environmentalReference' => true, 'itemReference' => true, 'referenceId' => $dat->slno])</td>
                                <!-- <td ></td> -->
                                <!-- <td ></td>
                                                                            <td>  </td> -->
                                <!--remove all $value-> to $dat->-->
                                <td class="text-center " style="font-size:10px;width: 50px;"><em class="text-muted" style="font-size:10px">{{ $dat->enviaspects }}</em></td>
                                <td class="text-center " style="font-size:10px;width: 50px;"><em class="text-muted" style="font-size:10px">{{ $dat->potential }}</em></td>
                                @if($dat->HS=="HS")
                                <td class="text-center " style="font-size:12px">

                                    <span class="status status-red">

                                        {{$dat->HS }}</span></td>
                                @elseif($dat->HS=="MS")
                                <td class="text-center " style="font-size:12px">

                                    <span class="status status-warning">
                                        {{$dat->HS}}</span></td>
                                @else

                                <td class="text-center " style="font-size:12px;">
                                    <span class="status status-success">
                                        {{$dat->HS}}</span></td>
                                @endif
                                <td class="text-center">@include('shared.tables.workflow-status', ['workflowStatus' => $dat->status])</td>
                                @if($dat->reviewed_at!=null)
                                <td class="text-center " style="font-size:10px;width: 50px;">{{date('d-m-Y h:i:s A', strtotime($dat->reviewed_at))}}</td>
                                @else
                                <td></td>
                                @endif
                                <td></td>
                                <td>
                                    {{-- @foreach($hses as $h) --}}
                                    {{-- @if(Auth::user()->email==$h)
                                    @if($flag=="1") --}}
                                    <a href="{{ route('user.enviaspect.action', ['id' => $dat->slno]) }}" class="btn btn-primary" style="font-size:10px;">Control&nbsp;&nbsp;Procedure</a>
                                    {{-- @endif
                                    @endif
                                    @endforeach --}}
                                </td>


                                <div class="dropdown">
                                    <td>

                                        @include('user.assessment.preview-button', ['detailUrl' => request()->is('user/enviaspects/listofaspects/*') ? request()->fullUrlWithQuery(['layout' => null, 'assessment' => $dat->Eid]) : url('user/enviaspects/all').'?assessment='.$dat->Eid, 'previewItem' => $dat->slno, 'previewLabel' => $dat->enviaspects])
                                    </td>
                                </div>


                            </tr>
                            <tr>
                            </tr>
                            @endif

                            @endforeach
                            <tr>
                                <td colspan="10"> </td>
                            </tr>

                        </tbody>



                        @endforeach

                        @else
                        <br><br><br>
                        <tr>
                            <center>
                                <h1>No Data</h1>
                            </center>
                        </tr>
                        @endif
                    </table>
                </div>
            </div>
            <!-- END Dynamic Table Full -->



            <!-- END Page Content -->
            <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>

            <!-- END Apps Modal -->
            <script>
                //javascript function for showing and hiding ohs risks
                function show_hide(id, bid, sid) {
                    //for display the hidden elements
                    if (document.getElementById(bid).value == "+") {
                        document.getElementById(bid).value = "-";
                        document.getElementById(sid).className = "fa fa-angle-down text-muted";
                        document.getElementById(id).style.display = "";
                    }
                    //for hide the tbody elements
                    else {
                        document.getElementById(bid).value = "+";
                        document.getElementById(sid).className = "fa fa-angle-right text-muted";
                        document.getElementById(id).style.display = "none";
                    }
                }

            </script>


            <script>
                @include('user.assessment.delete-selected-script', ['deleteButton' => '#del', 'deleteRoute' => 'deleteenviaspects'])
            </script>


            {{-----------edit button ------------}}

            <script>
                $("#editenvi").click(function() {
                    var dataArr = new Array();
                    var group = new Array();
                    var d;
                    var all;
                    if ($('input:checkbox:checked').length > 0) {
                        $('input:checkbox:checked').each(function() {
                            dataArr.push($(this).attr('id'));
                            //  console.log(dataArr);

                            all = "" + dataArr;
                            group.push(all); // push all checkbox values into an array
                            //  console.log(group);


                        });
                        $.ajax({
                            type: 'get'
                            , url: "{{route('editenvi')}}" + "?val=" + (all)
                            , success: function(response) {
                                // alert(response);

                                window.location.href = "{{route('editenvi')}}" + "?val=" + (all);
                                // console.log(response);

                            }
                            , error: function(response) {
                                alert(response.responseJSON && response.responseJSON.message || "The item could not be deleted.");
                            }
                        });

                    } else {
                        alert('No Record Selected');
                    }
                });

            </script>

            <!-- Apps Modal -->
            <!-- Opens from the modal toggle button in the header -->
            <div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps" aria-hidden="true">
                <div class="modal-dialog modal-sm" role="document">
                    <div class="modal-content assessment-dialog">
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
                                        <a class="block block-rounded block-link-shadow bg-body" href="/user/enviaspects/folder">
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
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/enviaspects/analysis">
                                            <div class="block-content text-center" style="height:130px">
                                                <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    <br> Analysis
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


            @section('sideitem')
            {{-- @foreach($mr as $mrs) --}}
            {{-- @if(Auth::user()->email==$mrs) --}}
            <div class="input-group input-group-sm ml-2">
                <button type="button" class="btn btn-sm btn-dual" id="editenvi" style="margin-left:490px;" value=id[]>
                    <i class="fa fa-1x fa-edit" style="color:grey;"></i>
                </button>
            </div>

            <div class="input-group input-group-sm ml-2">
                <button type="button" class="btn btn-sm btn-dual" id="del" value=id[]>
                    <i class="fas fa-1x fa-trash" style="color:red;"></i>
                </button>
            </div>
            {{-- @endif --}}
            {{-- @endforeach --}}
            @endsection
            <!--  -->
            @include('exporting.forenviaspects')
<script>
    function click1(x, l1, a2, l2) {
        document.getElementById('tabselected').value = x.id;
        x.style.backgroundColor = "#2F5597";
        x.style.color = "white";
        document.getElementById(a2).style.backgroundColor = "white";
        document.getElementById(a2).style.color = "black";
        document.getElementById(l1).className = "active";
        document.getElementById(l2).className = "";
    }

</script>


@endsection
