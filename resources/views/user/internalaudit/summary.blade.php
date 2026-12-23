@extends('pages.datatables')

@section('content')
<div class="content risk-module-page audit-workspace risk-form-page" data-audit-legacy="summary">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.internalaudit.summary'])
<div class="audit-page-tools" aria-label="Audit page actions"><div class="audit-tools-group" data-audit-tools="exportadd">


<div class="input-group input-group-sm">
                            <a href="" class="btn btn-sm btn-dual" onclick="return fnCovertTable('print')">

                                <i class="fa fa-print  fa-1x"></i>

                            </a>
                            </div>
<div class="input-group input-group-sm">
<button type="button" class=" btn-sm btn-dual btn btn-default dropdown-toggle mr-0 mb-0" data-toggle="dropdown">
    <i class="fa fa-file-export fa-1x"></i>
</button>
<ul class="dropdown-menu" role="menu">
<li>
    <!--change route as below-->
        <form  class="" method="post" action="{{url('/user/convert/file/'.'tvalue1')}}">
            @csrf

            <button title="Pdf" onclick="return fnCovertTable('pdf')">Pdf</button>
            <!--change hidden input type id as below-->
            <input type="hidden"  id="tvalue1" name="tvalue1"/>
        </form>
    </li>
    <li><button title="Excel" onclick="fnCovertTable('excel')">Excel</button></li>
    <li><button title="Word" onclick="fnCovertTable('word')">Word </button></li>
</ul>
</div>


</div></div>
<div class="audit-legacy-content">





    <?php
    $issues2=$issues1=$issues3=[];
    ?>
      <input type="hidden" value="a1" id="tabselected">

      <div class="content">
        <div class="block block-rounded">
            <div class="block-content block-content-full">
                 <div class="scrollable" >

                 <table class="move">
                                    <tr>

                                    <th>
                                    <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                                            <ol class="breadcrumb breadcrumb-alt">
                                                <li class="breadcrumb-item">Audit Management</li>
                                                <li class="breadcrumb-item" aria-current="page">
                                                    <a class="link-fx" href="/user/action/issues" >Internal Audit Summary[{{$department}}-{{$year}}]</a>
                                                </li>
                                            </ol>
                                        </nav>
                                    </th>
                                    </tr>
                                    </table>

                    <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                    <table class="table table-bordered table-striped table-vcenter js-dataTable-full">
                        <thead>
                            <tr>
                                {{-- <th class="text-center"></th> --}}
                                <th class="text-center" >Slno</th>
                                <th class="text-center" >Id</th>
                                <th class="text-center">Category</th>
                                <th class="text-center">Department</th>
                                <th class="text-center">Type</th>
                                <th class="text-center">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Title&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</th>
                                <th class="text-center">Due Date</th>
                                <th class="text-center">Process Stage</th>
                                <th class="text-center">Action Status</th>
                                {{-- <th class="text-center">Actions</th> --}}
                                <th class="text-center">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no=0;?>
                            @foreach($issues as $issue)
                            <?php   $rr=$issue->id;
                                    $date = $issue->duedate;
                                    $today = Date("Y-m-d");
                            ?>
                            <tr>
                            {{-- <td><input class="checkbox" type="checkbox" id="{{ $issue->id}}" name="id[]" ></td> --}}
                            <td class="text-center ">{{ $no=$no+1}}</td>
                            @if($issue->category=="Internal Audit")
                                <td class="text-center ">{{$issue->issueid}}</td>
                            @elseif($issue->category=="External Audit")
                                <td class="text-center ">{{$issue->issueid}}</td>
                            @elseif($issue->category=="Management Review")
                                <td class="text-center ">{{$issue->issueid}}</td>
                            @elseif($issue->category=="Corrective Action")
                                <td class="text-center ">{{$issue->issueid}}</td>
                            @else
                                <td class="text-center ">{{$issue->issueid}}</td>
                            @endif
                            <td class="d-none d-sm-table-cell ">
                                <em class="text-muted">{{$issue->category}}</em>
                            </td>
                            <td class="d-none d-sm-table-cell ">
                                <em class="text-muted">{{$issue->department}}</em>
                            </td>
                            <td class="d-none d-sm-table-cell">
                                @if($issue->type=="Low")
                                    <span class="badge badge-success">{{$issue->type}}</span>
                                @elseif($issue->type=="Moderate")
                                    <span class="badge badge-warning">{{$issue->type}}</span>
                                @elseif($issue->type=="High")
                                    <span class="badge badge-danger">{{$issue->type}}</span>
                                @else
                                    <span class="badge badge-primary">{{$issue->type}}</span>
                                @endif
                            </td>
                            <td class=" font-w600 ">
                                <a href="#">{{$issue->title}}</a>
                            </td>

                            <td class="d-none d-sm-table-cell ">
                                <em class="text-muted">{{date('M/d/Y',strtotime($issue->duedate))}}</em>
                            </td>
                            <td class="d-none d-sm-table-cell">
                            @if ($issue->status =='open'  && $today <= $date)
                                <span class="badge badge-primary">{{$issue->processstage}}</span>
                            @elseif ($issue->status == 'open' && $today > $date)
                                <span class="badge badge-danger">{{$issue->processstage}}</span>
                            @elseif($issue->status == 'closed' && $issue->closed <= $date)
                                <span class="badge badge-warning">{{$issue->processstage}}</span>
                            @elseif($issue->status == 'closed' && $issue->closed > $date)
                                <span class="badge badge-warning">{{$issue->processstage}}</span>
                            @endif
                            </td>
                            <td class="d-none d-sm-table-cell ">
                                <em class="text-muted">{{$issue->impl_status}}</em>
                            </td>
                            {{-- <div class="dropdown font-size-sm">
                                <td class="font-w600 font-size-sm">
                                    <button type="button"class="btn btn-primary dropdown-toggle" id="dropdown-default-primary" data-toggle="dropdown">Actions</button>
                                    <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark">
                                        @foreach($auditors as $rep)
                                            @if(Auth::user()->email==$rep)
                                               <a  href="{{url('/user/actionsystem/editresp?val='.$rr)}}" class="dropdown-item">Responsibility change</a>

                                                @if( $issue->processstage=="Actions Proposed")
                                                    <a href="{{url('/user/actionsystem/reviewstatus?val='.$rr)}}" class="dropdown-item">Review Action</a>
                                                @elseif($issue->processstage=="Actions Completed" OR $issue->impl_status=="Completed-100%")
                                                    <a  href="{{url('/user/actionsystem/closure?val='.$rr)}}" class="dropdown-item" >Closure Review</a>
                                                @endif
                                            @endif
                                        @endforeach
                                        @foreach($mr as $mrep)
                                            @if(Auth::user()->email==$mrep && $issue->processstage=="Accomplished")
                                                <a  href="{{url('/user/actionsystem/reopen?val='.$rr)}}" class="dropdown-item" >Reopen</a>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </div> --}}

                            <td>
                                <a class="btn register-view-button audit-view-button" href="{{ route('user.actionsystem.detailopen',$issue->id) }}" data-audit-preview title="View details" aria-label="View details">@include('user.audit.shared.icon',['auditIcon'=>'eye'])</a>
                                <div id="viewModal{{ $issue->id }}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h2 class="modal-title">Detailed View</h2>
                                        </div>
                                        <table class="table table-striped">
                                        <tr>
                                                    <th>Issue id</th>
                                                    <td>{{$issue->issueid}}</td>
                                                </tr>
                                                <tr>
                                                    <th>Category</th>
                                                    <td>{{$issue->category}}</td>
                                                </tr>
                                                <tr>
                                                    <th>Department</th>
                                                    <td>{{$issue->department}}</td>
                                                </tr>

                                                <tr>
                                                    <th>Type</th>
                                                    <td class="d-none d-sm-table-cell">
                                                        @if($issue->type=="Low")
                                                            <span class="badge badge-success">{{$issue->type}}</span>
                                                        @elseif($issue->type=="Moderate")
                                                            <span class="badge badge-warning">{{$issue->type}}</span>
                                                        @elseif($issue->type=="High")
                                                            <span class="badge badge-danger">{{$issue->type}}</span>
                                                        @else
                                                            <span class="badge badge-primary">{{$issue->type}}</span>
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <th>Status</th>
                                                    <td class="d-none d-sm-table-cell">
                                                        @if ($issue->status =='open'  && $today <= $date)
                                                            <span class="badge badge-primary">{{$issue->processstage}}</span>
                                                        @elseif ($issue->status == 'open' && $today > $date)
                                                            <span class="badge badge-danger">{{$issue->processstage}}</span>
                                                        @elseif($issue->status == 'closed' && $issue->closed <= $date)
                                                            <span class="badge badge-warning">{{$issue->processstage}}</span>
                                                        @elseif($issue->status == 'closed' && $issue->closed > $date)
                                                            <span class="badge badge-warning">{{$issue->processstage}}</span>
                                                        @endif
                                                    </td>

                                                </tr>
                                                <tr>
                                                    <th>Title</th>
                                                    <td>{{$issue->title}}</td>
                                                </tr>

                                                <tr>
                                                    <th>Observation</th>
                                                        <td><?php echo nl2br($issue->observation )?></td>
                                                </tr>
                                                <tr>
                                                    <th>Responsibility</th>
                                                    <td>{{$issue->responsibility}}</td>
                                                </tr>

                                                <tr>
                                                    <th>Agreed action</th>
                                                    <td><?php echo nl2br($issue->agreedaction)?></td>
                                                </tr>

                                                    <tr>
                                                    <th>Due date</th>
                                                    <td>{{date('M/d/Y',strtotime($issue->duedate))}}</td>
                                                </tr>
                                                <tr>
                                                    <th>Correction</th>
                                                    <td><?php echo nl2br($issue->correction )?></td>
                                                </tr>
                                                <tr>
                                                    <th>Root cause</th>
                                                    <td><?php echo nl2br($issue->rootcause )?></td>
                                                </tr>

                                                <tr>
                                                    <th>Corrective action</th>
                                                    <td><?php echo nl2br($issue->correctiveaction )?></td>
                                                </tr>
                                                <tr>
                                                    <th>Attachments (issues)</th>
                                                    <td >
                                                        <div class="col-sm-8">
                                                            <button type="button" class="btn btn-secondary btn-small" data-toggle="modal" data-id="{{ $issue->id }}" data-target="#viewModal4{{$issue->id}}"><strong>View Attachments</strong> </button>
                                                            <div id="viewModal4{{$issue->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                                                <div class="modal-dialog modal-lg">
                                                                    <div class="modal-content">
                                                                        <div class="modal-header">
                                                                            <h3 class="modal-title">Attachments</h3>
                                                                        </div>
                                                                        <table class="table table-responsive table-hover table-bordered table-striped">
                                                                            <div class="row justify-content-center">
                                                                                <thead>
                                                                                    <tr class="table-secondary">
                                                                                        <th>S.No</th>
                                                                                        <th>Attachments</th>
                                                                                        <th></th>
                                                                                    </tr>
                                                                                </thead>
                                                                                <?php $sno=0; ?>

                                                                                @if( count($issuedocs) > 0 )
                                                                                    @foreach($issuedocs as $value1)
                                                                                        @if( $value1->id == $issue->id )
                                                                                        @if( $value1->issue_file!="NULL" )
                                                                                            <tbody>
                                                                                                <tr>
                                                                                                    <td>{{ $sno=$sno+1}}</td>
                                                                                                    <td>{{ $value1->issue_file}}</td>
                                                                                                    <td><a class="btn btn-success"  href="{{asset("storage/issue_files/" . rawurlencode($value1->issue_file))}}" download="{{$value1->issue_file}}" >Download</a></td>
                                                                                                </tr>
                                                                                            </tbody>
                                                                                        @endif
                                                                                        @endif
                                                                                    @endforeach
                                                                                @else
                                                                                    <div class="row justify-content-center">
                                                                                        <h2>No Files</h2>
                                                                                    </div>
                                                                                @endif
                                                                            </div>
                                                                        </table>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Attachments (action)</th>
                                                    <td >
                                                        <div class="col-sm-8">
                                                            <button type="button" class="btn btn-secondary btn-small" data-toggle="modal" data-id="{{ $issue->id }}" data-target="#viewModal6{{$issue->id}}"><strong>View Attachments</strong> </button>
                                                            <div id="viewModal6{{$issue->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                                                <div class="modal-dialog modal-lg">
                                                                    <div class="modal-content">
                                                                        <div class="modal-header">
                                                                            <h3 class="modal-title">Attachments</h3>
                                                                        </div>
                                                                        <table class="table table-responsive table-hover table-bordered table-striped">
                                                                            <div class="row justify-content-center">
                                                                                <thead>
                                                                                    <tr class="table-secondary">
                                                                                        <th>S.No</th>
                                                                                        <th>Attachments</th>
                                                                                        <th></th>
                                                                                    </tr>
                                                                                </thead>
                                                                                <?php $n=0; ?>

                                                                                @if( count($actiondocs) > 0 )
                                                                                    @foreach($actiondocs as $value2)
                                                                                        @if( $value2->id == $issue->id )
                                                                                        @if( $value2->action_file!="NULL" )
                                                                                            <tbody>
                                                                                                <tr>
                                                                                                    <td>{{ $n=$n+1}}</td>
                                                                                                    <td>{{ $value2->action_file}}</td>
                                                                                                    <td><a class="btn btn-success"  href="{{asset("storage/issue_files/" . rawurlencode($value2->action_file))}}" download="{{$value2->action_file}}" >Download</a></td>
                                                                                                </tr>
                                                                                            </tbody>
                                                                                        @endif
                                                                                        @endif
                                                                                    @endforeach
                                                                                @else
                                                                                    <div class="row justify-content-center">
                                                                                        <h2>No Files</h2>
                                                                                    </div>
                                                                                @endif
                                                                            </div>
                                                                        </table>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Remarks</th>
                                                    <td><?php echo nl2br($issue->remarks)?></td>
                                                </tr>
                                                <tr>
                                                    <th>Action review remarks</th>
                                                    <td><?php echo nl2br($issue->action_remarks)?></td>
                                                </tr>
                                                <tr>
                                                    <th>Posted by</th>
                                                    <td>{{$issue->postedby}}</td>
                                                </tr>
                                                <tr>
                                                    <th>Added date</th>
                                                    <td>{{$issue->postdate}}</td>
                                                    <!-- <td>{{date('M/d/Y',strtotime($issue->postdate))}}</td>                                                            -->
                                                </tr>
                                                <tr>
                                                    <th>Last reviewed</th>
                                                    <td >{{$issue->updated_at}}</td>
                                                </tr>
                                                <tr>
                                                    <th>Approved by</th>
                                                    <td >{{$issue->approvedby}}</td>
                                                </tr>
                                                <tr>
                                                    <th>Issue closed by</th>
                                                    <td >{{$issue->closedby}}</td>
                                                </tr>
                                            </table>
                                            <div class="modal-footer">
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
                    </div>



                </div>

            </div>

            </div>







    <!-- Apps Modal -->
    <!-- Opens from the modal toggle button in the header -->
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
                                        <!-- Products -->
                                        <a class="block block-rounded block-link-shadow bg-body" href="/user/auditmgmt">
                                            <div class="block-content text-center">
                                                <i class="far fa-list-alt fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Register
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Products -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Sales -->
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/actionsystem/folders">
                                            <div class="block-content text-center">
                                            <i class="fas fa-check-square fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                   Closed Issues
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Sales -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Sales -->
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/actionsystem/openissue">
                                            <div class="block-content text-center">
                                            <i class="fas fa-clone fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    My Open Issues
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Sales -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Sales -->
                                        <a class="block block-rounded block-link-shadow bg-body mb-2" href="/user/actionsystem/analysis">
                                            <div class="block-content text-center">
                                            <i class="fas fa-clone fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Analysis
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Sales -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Products -->
                                        <a class="block block-rounded block-link-shadow bg-body" href="/user/auditschedule">
                                            <div class="block-content text-center">
                                                <i class="far fa-list-alt fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Audit Schedule
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Products -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Sales -->
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/internalaudit/auditorslist">
                                            <div class="block-content text-center">
                                                <i class="fas fa-address-card fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                   <br> Auditors List
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Sales -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Payments -->
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/internalaudit/auditlog">
                                            <div class="block-content text-center">
                                                <i class="fas fa-calendar-check fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                   Audit Log
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Payments -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Sales -->
                                        <a class="block block-rounded block-link-shadow bg-body mb-2" href="/user/internalaudit/closedaudits">
                                            <div class="block-content text-center">
                                                <i class="fas fa-check-circle fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Closed Audits
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Sales -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Sales -->
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href='/user/internalaudit/analysis'>
                                            <div class="block-content text-center">
                                                <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                   Audit Schedule Analysis
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Sales -->
                                    </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    <!-- </div>-->



    </div>
    <!-- END Apps Modal -->




@include('exporting.foractionsystem')


</div>
</div>
@endsection