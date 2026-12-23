@extends('pages.datatables')
@section('content')


{{--<style>
    .header {
        margin-left: 7%;
        margin-bottom: -3.6%;
    }
</style>--}}

<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.3/css/responsive.bootstrap.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.3/js/dataTables.responsive.js">
<link rel="stylesheet" href="{{asset('js/plugins/select2/css/select2.min.css')}}">
<link rel="stylesheet" id="css-main" href="{{asset('css/oneui.min.css')}}">
<link rel="stylesheet" href="{{asset('css/style.css')}}">

<link rel="stylesheet" id="css-main" href="{{ mix('/css/oneui.css') }}">


<style>
    @media screen and (max-width: 760px),
    (min-device-width: 768px) and (max-device-width: 1366px) {
        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            overflow-y: auto;
        }

        table {
            border-collapse: collapse;
            border-spacing: 0;
            width: 100%;
        }

        .pb-1,
        .py-1 {
            /*padding-bottom: .25rem!important;*/
            bottom: 0;
            position: relative;
            display: inline-block;
            clear: both;
        }


    }
</style>
<?php 
    $data3=[]; 
    $data1Ids = $data1->pluck('id')->toArray();
    $data2 = $data2->whereIn('ohs_id', $data1Ids);    
?>
<input type="hidden" value="a1" id="tabselected">
<div class="tab-pane active" id="Register" role="tabpanel">
    <div class="tab-pane active" id="Register" role="tabpanel">
        <!-- Page Content -->

        <div class="content" style="width:100%;">
            <div class="assessment-connected-panel">
@include('user.assessment.header', [
    'assessmentModule' => 'Health & Safety Risk',
    'assessmentTitle' => 'Activity risk register',
    'assessmentIcon' => 'layers',
    'assessmentActive' => 'grouped',
    'assessmentCreate' => route('addohsrisk', ['type' => $type]),
])
            <!-- Dynamic Table Full -->
            <div class="block block-rounded assessment-grouped-card">
                {{-- <div class="block-header">
                    <h3 class="block-title">Dynamic Table <small>Full</small></h3>
                </div> --}}
                <div class="block-content block-content-full" style="/*height:100vh;*/" id="main_div">
                    <div class="assessment-grouped-controls justify-content-end">
                        <div class="assessment-grouped-tools">
                            @include('user.assessment.grouped-export-tools')
                            @include('user.assessment.matrix-toolbar', ['environmental' => false])
                        </div>
                    </div>
                    <div class="table-responsive" tabindex="0" aria-label="Activity risk register" role="region">
                            <table class="assessment-register risk-module-page table table-bordered table-striped table-vcenter /*js-dataTable-full*/"
                                style="position:relative">
                                @foreach($data1 as $value)
                                <?php $no=0;?>

                                <?php $rr=$value->id;
                               //giving unique id to each + button
                               $btnid=$value->actid."1";
                               $spnid=$value->actid."2";
                               ?>
                                <!-- Normal Block Modal -->
                                <div class="modal" id="exampleModal{{$rr}}" role="dialog"
                                    aria-labelledby="modal-block-normal" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content assessment-dialog">
                                            <div class="block block-rounded block-themed block-transparent mb-0">
                                                <div class="block-header bg-primary-dark">
                                                    <h3 class="block-title">Change Risk owners</h3>
                                                    <div class="block-options">
                                                        <button type="button" class="btn-block-option"
                                                            data-dismiss="modal" aria-label="Close">
                                                            <i class="fa fa-fw fa-times"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="block-content font-size-sm">
                                                    <div class="alert alert-success" id="success{{ $rr }}" hidden>Risk owners updated.</div>
                                                    <div class="alert alert-danger" hidden>
                                                        <ul id="error{{ $rr }}"></ul>
                                                    </div>

                                                    @php
                                                    $ohs_riskowners = App\OhsRiskowner::where('ohs_id',
                                                    $rr)->pluck('user_id');
                                                    $logged_in_user = App\User::where('email',
                                                    auth()->user()->email)->first()->id;
                                                    @endphp
                                                    <select data-people-select class="form-control" id="owner{{ $rr }}"
                                                        style="font-size: 13px;" multiple required>
                                                        @foreach($users as $u)
                                                        <option value="{{$u->id}}" {{ ($ohs_riskowners->
                                                            contains($u->id)) ? 'selected':'' }}>{{$u->name}}</option>
                                                        @endforeach
                                                    </select>

                                                </div>
                                                <div class="block-content block-content-full text-right border-top">
                                                    <button type="button" class="btn btn-alt-primary mr-1"
                                                        data-dismiss="modal">Close</button>
                                                    <button type="button" class="btn btn-primary"
                                                        onclick="changeRiskowner({{$rr}})">Ok</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- END Normal Block Modal -->

                                <thead>
                                    <tr>

                                        <th colspan="11"
                                            style="font-size:10px;width: 75px;text-transform:capitalize;position:sticky;top:-1">
                                            <label style="font-size: 12px;font-weight:bold;">Activity:</label><label
                                                style="font-size:11px;color:gray;">{{ $value->activity }}</label> @include('user.assessment.reference', ['environmentalReference' => false, 'itemReference' => false, 'referenceId' => $value->id])
                                        </th>
                                        <div class="dropdown">
                                            <td class="text-center">
                                                <button type="button" class="btn register-action-menu" id="ohs-actions-{{ $rr }}"
                                                    data-toggle="dropdown" aria-label="Actions for {{ $value->actid }}" aria-expanded="false"><i class="fas fa-ellipsis-v" aria-hidden="true"></i></button>
                                                <div class="dropdown-menu font-size-sm"
                                                    aria-labelledby="ohs-actions-{{ $rr }}">
                                                    <a class='dropdown-item'
                                                        href="{{ url('/user/ohsrisk/addmore/'.$type.'/?val='.$rr)}}"
                                                        style="font-size:10px;">Add Risk</a>
                                                    {{-- <a class='dropdown-item' href="#"
                                                        style="font-size:10px;">Change Risk Owner</a> --}}
                                                    <button class='dropdown-item' style="font-size:10px;"
                                                        data-toggle="modal" data-target="#exampleModal{{$rr}}">Change
                                                        Risk Owner</button>

                                                    @if(Auth::user()->employeeid==$value->postedby &&
                                                    $value->risk_status=='Rejected')
                                                    <a class='dropdown-item'
                                                        href="{{url('/user/ohsrisk/resubmit/'.$type.'/?val='.$rr)}}"
                                                        style="font-size:10px;">Resubmit </a>
                                                    @endif
                                                    @if(Gate::allows('delete-health') || Gate::allows('delete-all') || $hses->contains(Auth::user()->email) ||
                                                        (Auth::user()->employeeid && Auth::user()->employeeid == $value->postedby && in_array($value->risk_status, ['Review Pending', 'Rejected'], true)))
                                                        @include('user.assessment.archive-form', ['archiveModule' => 'ohsrisk', 'archiveId' => $rr])
                                                    @endif
                                                    {{-- @foreach($dep as $d) --}}
                                                    @if(/*in_array($value->department, $dep) &&
                                                    */$value->risk_status=='Reviewed' && (in_array($logged_in_user,
                                                    $ohs_riskowners->toArray()) ||
                                                    Gate::allows('ohsrisk-secondary-review')))
                                                    <a class='dropdown-item'
                                                        href="{{url('/user/ohsrisk/secondaryreview/'.$type.'/?val='.$rr)}}"
                                                        style="font-size:10px;">Periodic Review</a>
                                                    @endif
                                                    {{-- @endforeach --}}
                                                    @if($value->risk_status=='Review Pending')
                                                    @foreach($hses as $h)
                                                    @if(Auth::user()->email==$h)
                                                    <a class='dropdown-item'
                                                        href="{{url('/user/ohsrisk/review/'. $type .'/?val='.$rr)}}"
                                                        style="font-size:10px;">Review</a>
                                                    @endif
                                                    @endforeach
                                                    @endif
                                                </div>
                                            </td>
                                            <th style="position:sticky;top:-1;width: 15px;">
                                                <div class="input-group input-group-sm">
                                                    <a type="button" href="{{ url('/user/ohsrisk/addmore?val='.$rr)}}"
                                                        class="btn btn-sm btn-dual" style="margin-left:8px;" style="">
                                                        <i class="fa fa-1x fa-plus" style="color:grey;"></i>
                                                    </a>
                                                </div>
                                            </th>
                                    </tr>



                                    <tr>
                                        <th style="position:sticky;top:-1;width: 15px;"></th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">S.No
                                        </th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">
                                            OHS&nbspRisk Id</th>
                                        <!-- <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1" >Activity</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1" >Department</th> -->
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">
                                            Hazard</th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">
                                            Original Risk</th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">
                                            Residual Risk</th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">
                                            Category</th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Type
                                            of Risk</th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">
                                            R/NR/EM</th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">
                                            Monitoring</th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">
                                            Process Stage</th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">
                                            Action</th>
                                        <th class="text-center"
                                            style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">
                                        </th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @foreach($data2 as $dat)
                                    <?php
                                             $cats=$value->department;
                                             $cat=strtoupper(substr($cats,0,3));
                                             //changed $value->HS to $dat->HS

                                             $count=$value->count;
                                      ?>
                                    @if( $dat->ohs_id==$value->id)
                                    <?php
                                            if( $dat->RR > 0 && $dat->RR < 4 ){
                                                $category = 'Low';
                                            }
                                            elseif( $dat->RR > 3 && $dat->RR < 7 )	{
                                                $category = 'Medium';
                                            }
                                            elseif( $dat->RR > 7 ){
                                                $category = 'High';
                                            }

                                          ?>
                                    @if ($category == "High" || $category == "Medium")
                                    <?php  $flag="1"; ?>
                                    @else
                                    <?php  $flag="0"; ?>
                                    @endif
                                    <tr style="background-color:white;">
                                        <td class="text-center"><input class="checkbox" type="checkbox"
                                                id="{{ $dat->id}}" name="id[]"></td>
                                        <td class="text-center " style="font-size:10px;">{{ $no=$no+1}}<b><button
                                                    style="font-weight:bold;color:blue;border:none;background:none;outline:none"
                                                    id="{{$btnid}}" value="+"
                                                    onclick="show_hide('{{$value->actid}}','{{$btnid}}','{{$spnid}}')"><span
                                                        id="{{$spnid}}"
                                                        class="fa fa-angle-right text-muted"></span></button></b></td>
                                        <td class="text-center " style="font-size:10px;color:primary">
                                            <?=$cat?>{{ $value->count }}/{{ $dat->riskid}}
                                        </td>
                                        <!-- <td ></td> -->


                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            <em class="text-muted" style="font-size:10px;">{{ $dat->hazards }}</em>
                                        </td>

                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            @if( $dat->OrR > 0 && $dat->OrR < 4 ) <span style="margin-left:30px;"
                                                class="badge badge-success">R: {{ $dat->OrR }}</span>
                                                @elseif( $dat->OrR > 3 && $dat->OrR < 7 ) <span
                                                    style="margin-left:30px;" class="badge badge-warning">R:{{ $dat->OrR
                                                    }}</span>
                                                    @elseif( $dat->OrR > 7 )
                                                    <span style="margin-left:30px;" class="badge badge-danger">R: {{
                                                        $dat->OrR }}</span>
                                                    @endif
                                        </td>

                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            @if( $dat->RR > 0 && $dat->RR < 4 ) <span style="margin-left:30px;"
                                                class="badge badge-success">R: {{ $dat->RR }}</span>
                                                @elseif( $dat->RR > 3 && $dat->RR < 7 ) <span style="margin-left:30px;"
                                                    class="badge badge-warning">R: {{ $dat->RR }}</span>
                                                    @elseif( $dat->RR > 7 )
                                                    <span style="margin-left:30px;" class="badge badge-danger">R: {{
                                                        $dat->RR }}</span>
                                                    @endif
                                        </td>

                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            <em class="text-muted">{{ $category }}</em>
                                        </td>
                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            <em class="text-muted">{{ $dat->type}}</em>
                                        </td>
                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            <em class="text-muted">{{ $dat->R_NR_EM }}</em>
                                        </td>

                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            <em class="text-muted" style="font-size:10px;">{{ $dat->monitor }}</em>
                                        </td>
                                        <td class="d-none d-sm-table-cell" style="font-size:12px;">
                                            @include('shared.tables.workflow-status', ['workflowStatus' => $dat->risk_status])
                                        </td>
                                        <td class="text-center">
                                            @include('user.assessment.preview-button', ['detailUrl' => request()->is('user/ohsrisk/list/*', 'user/ohsrisk/list2/*') ? request()->fullUrlWithQuery(['layout' => null, 'assessment' => $value->id]) : url('user/ohsrisk/masterlist').'?assessment='.$value->id, 'previewItem' => $dat->id, 'previewLabel' => $dat->hazards])
                                        </td>
                                        <td>
                                            @foreach($hses as $h)
                                            @if(Auth::user()->email==$h)
                                            @if($flag=="1")
                                            <a href="{{ url('/user/ohsrisk/action?val='.$dat->id)}}"
                                                class="btn btn-primary"
                                                style="font-size:10px;">Control&nbsp;&nbsp;Procedure</a>
                                            @endif
                                            @endif
                                            @endforeach
                                        </td>
                                    </tr>
                                    @endif
                                    @endforeach
                                    <tr>
                                        <td colspan="13"> </td>
                                    </tr>
                                </tbody>
                                {{-- <ul style="list-style-type: none">
                                    <li colspan="13"></li>
                                </ul> --}}
                                @endforeach
                            </table>
                    </div>

                </div>
            </div>
            </div>
            <!-- END Dynamic Table Full -->
        </div>
    </div>
    <!-- END Page Content -->
    <!--Delete Button -->

    <!--Delete Button -->

    <!--End of Delete Button -->
    {{----------delete request button ----------}}

    @section('sideitem')
    {{-- @foreach($mr as $mrs) --}}
    {{-- @if(Auth::user()->email==$mrs) --}}
    @if(Gate::allows('edit-health') || Gate::allows('edit-all'))
    <div class="input-group input-group-sm ml-2">
        <button type="button" id="editohs" value=id[] class="btn btn-sm btn-dual">
            <i class="fa fa-1x fa-edit" style="color:grey;"></i>
        </button>
    </div>
    @endif
    @if(Gate::allows('delete-health') || Gate::allows('delete-all'))
    <div class="input-group input-group-sm ml-2">
        <button type="button" id="deleteohs" value=id[] name="delete" data-name="" class="btn btn-sm btn-dual">
            <i class="fas fa-1x fa-trash" style="color:red;"></i>
        </button>
    </div>
    @endif
    {{-- @endif --}}
    {{-- @endforeach --}}
    @endsection

    <script src="{{ asset('js/jquery.min.js')}}"></script>
    <script src="{{asset('js/plugins/select2/js/select2.full.min.js')}}"></script>

    <script>
        let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
        let ids = "{{ $ids }}";
        ids = ids.split(",");
        for (var i = 0; i < ids.length; i++) {
            $("#owner" + ids[i]).select2({
                dropdownParent: $("#exampleModal" + ids[i])
                , width: '100%'
            , });

        }

        function changeRiskowner(id) {
            const errorList = $('#error' + id);
            const errorNotice = errorList.closest('.alert');
            const successNotice = $('#success' + id);
            $.ajax({
                type: 'post'
                , data: {
                    'ohs_id': id
                    , 'users': $('#owner' + id).val()
                    , '_token': CSRF_TOKEN
                }
                , url: "{{route('ohsriskowner.change')}}"
                , headers: {
                      'accept': 'application/json'
                }
                , success: function(response) {
                    successNotice.prop('hidden', false);
                    errorNotice.prop('hidden', true);
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                }
                , error: function(err) {
                    const errors = err.status === 422 ? Object.values(err.responseJSON?.errors || {}).flat() : [];
                    errorList.empty();
                    (errors.length ? errors : ['Risk owners could not be updated. Please try again.']).forEach(message => {
                        $('<li>').text(message).appendTo(errorList);
                    });
                    successNotice.prop('hidden', true);
                    errorNotice.prop('hidden', false);
                }
            });

        }

    </script>

    <script>
        @include('user.assessment.delete-selected-script', ['deleteButton' => '#deleteohs', 'deleteRoute' => 'deleteohs'])
    </script>



    {{-----------edit button ------------}}

    <script>
        $("#editohs").click(function() {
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
                    , url: "{{route('editohs')}}" + "?val=" + (all)
                    , success: function(response) {
                        // alert(response);

                        window.location.href = "{{route('editohs')}}" + "?val=" + (all);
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
    <!-- End of Interested Party register-->
    <div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content assessment-dialog">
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

                                <a class="block block-rounded block-link-shadow bg-body mb-0"
                                    href="/user/ohsrisk/folder">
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
                                <a class="block block-rounded block-link-shadow bg-body mb-0"
                                    href="/user/ohsrisk/analysis">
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
<!--  added for mouseover  -->
<script>
    $(".tiptext").mouseover(function() {
        $(this).children(".description").show();
    }).mouseout(function() {
        $(this).children(".description").hide();
    });

</script>




<!--  till here for mouseover  -->
@endsection
