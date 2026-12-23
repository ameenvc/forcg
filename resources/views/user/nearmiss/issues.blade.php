@extends('pages.datatables')

@section('content')
<div class="content safety-workspace safety-register risk-module-page">
@include('user.safety.header', ['safetyModule' => 'nearmiss', 'safetyPage' => 'index', 'safetyTitle' => 'Near Miss Register'])
@include('user.safety.attachment-dialog')





    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.3/css/responsive.bootstrap.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.3/js/dataTables.responsive.js">
    <link rel="stylesheet" href="{{asset('css/style.css')}}">
    <link rel="stylesheet" href="{{ asset('css/register_filter.css') }}">
    <style>
        .headingselect {
            white-space: break-spaces;
            line-height: 1rem;
        }

    </style>



    @php
    $issues2=$issues1=$issues3=[];
    @endphp
    <input type="hidden" value="a1" id="tabselected">

    <div class="content" style="width:100%; height:100vh;">
        <div class="block block-rounded">
            <div class="block-content block-content-full">
                <div class="scrollable" id="content">



                    <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                    @include('user.safety.register-toolbar', ['safetyModule' => 'nearmiss', 'safetyPage' => 'index'])
                <table data-safety-register class="table table-bordered table-striped table-vcenter js-dataTable-full" id="tabledata">
                        <thead>
                            <tr>
                                <th scope="col" class="safety-selection-cell" data-orderable="false"><input type="checkbox" data-safety-select-all aria-label="Select records on this page"></th>
                                <th scope="col" class="text-center titleheading" style="width:5%;">Row number</th>
                                <th scope="col" class="text-center titleheading" style="width:5%;" data-safety-column="reference">Near Miss ID</th>
                                <th scope="col" class="text-center titleheading" style="width:22%;" data-safety-column="title">Title</th>
                                <th scope="col" id="deptselectdata" data-orderable="false" style="width:10%;text-transform:capitalize;position:sticky;"></th>
                                <th scope="col" class="text-center titleheading" style="width:30px;">Area</th>
                                <th scope="col" id="typeselectdata" data-safety-column="rating" data-orderable="false" style="width:7%;text-transform:capitalize;"></th>
                                <th scope="col" id ="responsibleselectdata" data-orderable="false" style="width:10%;text-transform:capitalize;"></th>
                                <th data-safety-column="date" scope="col" id="duedateselectdata" data-orderable="false" style="width: 30px;text-transform:capitalize;position:sticky;">Due date</th>
                                <th scope="col" id ="stageselectdata" data-safety-column="stage" data-orderable="false" class="text-center" style="width:5%;text-transform:capitalize;position:sticky;"></th>
                                <th scope="col" class="text-center titleheading" style="width:7%;">Action Status</th>
                                <th scope="col" class="text-center titleheading" style="width:10%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $no=0; @endphp
                            @foreach($issues as $issue)
                                @php
                                    $rr=$issue->id;
                                    $issuedocs=explode(',',$issue->file);
                                    $actiondocs=explode(',',$issue->action_file);
                                @endphp
                                <tr data-safety-record="{{ $issue->id }}" data-safety-reference="{{ $issue->register_reference }}"
                            data-safety-subject="{{ $issue->title }}" data-safety-rating="{{ $issue->type }}"
                            data-safety-stage="{{ $issue->processstage }}" data-safety-owner-assigned="{{ trim((string) $issue->responsibility) !== '' ? 'true' : 'false' }}">
                                    <td><input class="checkbox" type="checkbox" id="{{ $issue->id}}" name="id[]"></td>
                                    <td class="text-center " style="font-size:10px;">{{ $no=$no+1}}</td>
                                    <td class="text-center" data-search="{{ $issue->register_reference }} {{ $issue->issueid }}">
                                        @include('user.safety.view-button', ['referenceTrigger' => true])
                                    </td>
                                    <td class=" font-w600 " style="font-size:10px;">
                                        <a href="{{ route('nearmiss.detail', $issue->id) }}">{{ $issue->title ?: $issue->register_reference }}</a>
                                    </td>
                                    <td class="text-center" style="font-size:10px;">
                                        {{$issue->department}}
                                    </td>
                                    <td class=" " style="font-size:10px;">
                                        <em class="text-muted">{{$issue->area}}</em>
                                    </td>
                                    <td class="text-center" style="font-size:12px;">
                                        @include('user.safety.rating-badge', ['rating' => $issue->type])
                                    </td>
                                    <td class="text-center" style="font-size:10px;">
                                        @include('user.safety.owner', ['owner' => $issue->responsible])
                                    </td>

                                    @include('user.safety.due-date', ['dueDate' => $issue->targetdate])
                                    <td class="" style="font-size:12px;">
                                        @if($issue->processstage=='Awaiting actions')
                                        <span class="badge badge-secondary">{{$issue->processstage}}</span>
                                        @elseif($issue->processstage=='Guest Submitted')
                                        <span class="badge" style="background-color:#6f42c1;color:white;">{{$issue->processstage}}</span>
                                        @elseif($issue->processstage=='Actions Proposed')
                                        <span class="badge badge bg-flat" style="color:white">{{$issue->processstage}}</span>
                                        @elseif($issue->processstage=='Action Reviewed, OK')
                                        <span class="badge badge-success">Action Approved</span>
                                        @elseif($issue->processstage=='Action Reviewed, Not OK')
                                        <span class="badge badge-danger">Action Rejected</span>
                                        @elseif($issue->processstage=='Need More Action')
                                        <span class="badge badge-warning">{{$issue->processstage}}</span>
                                        @elseif($issue->processstage=='Actions Completed')
                                        <span class="badge badge-info">{{$issue->processstage}}</span>
                                        @elseif($issue->processstage=='Entry Rejected')
                                        <span class="badge badge-danger">{{$issue->processstage}}</span>
                                        @endif

                                    </td>
                                    <td class="safety-action-status-cell">
                                        @include('user.safety.action-status', ['useStageFallback' => true])
                                    </td>
                                    <td>
                                        <div class="btn-group safety-row-actions">
                                            <button type="button" class="btn module-row-icon register-action-menu" data-toggle="dropdown" data-display="static" aria-expanded="false" aria-label="Actions for {{ $issue->register_reference }}" title="Actions" id="drop{{ $issue->id }}">
                                                <i class="fa fa-fw fa-ellipsis-v" aria-hidden="true"></i>
                                            </button>
                                            <div class="dropdown-menu safety-row-menu" aria-labelledby="drop{{ $issue->id }}" id="dropdownMenu{{ $issue->id }}">
                                                @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->safety($issue, 'nearmiss', in_array(Auth::user()->email, $reviewers, true)), 'workflowActionClass' => 'dropdown-item'])
                                                @if($issue->processstage!="Guest Submitted" && $issue->processstage!="Entry Rejected")
                                                    <button type="button" class="dropdown-item" data-safety-attachment-url="{{ route('nearmiss.saveActionAttachment', ['id' => $issue->id], false) }}"><i class="fa fa-fw fa-paperclip" aria-hidden="true"></i><span>Add attachment</span></button>
                                                    @if(Gate::allows('nearmiss-responsibility-change'))
                                                    <a href="{{ route('nearmiss.editresp', ["id" => $rr])}}" class="dropdown-item"><i class="fa fa-fw fa-users" aria-hidden="true"></i><span>Responsibility change</span></a>
                                                    @endif
                                                @endif
                                            </div>
                                            @include('user.safety.view-button')
                                        </div>
                                        @include('user.safety.quick-view', ['safetyModule' => 'nearmiss'])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    {{----------delete request button for doc controllers --}}
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
        <script>
        var route_nearmiss_index = "{{ route('nearmiss.index') }}";

        function autoResizeDiv(height) {
            document.getElementById('content').style.height = (height) + 'px';
        }
        window.onresize = autoResizeDiv;
        autoResizeDiv(window.innerHeight - 100);

    </script>
        <script src="{{ asset('js/nearmiss/issues_script.js') }}"></script>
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
                                <a class="block block-rounded block-link-shadow bg-body" href="{{ route('nearmiss.index')}}">
                                    <div class="block-content text-center" style="height:130px">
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
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="{{ route('nearmiss.closedissue')}}">
                                    <div class="block-content text-center" style="height:130px">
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
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="{{ route('nearmiss.openissue') }}">
                                    <div class="block-content text-center" style="height:130px">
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
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="{{ route('nearmiss.analysis')}}">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="fas fa-clone fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Analysis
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

    @section('sideitem')
    {{-- @foreach($mr as $mrs) --}}
    {{-- @if(Auth::user()->email==$mrs) --}}
    @if(Gate::allows('edit-nearmiss') || Gate::allows('edit-all'))
    <div class="input-group input-group-sm ml-2">
        <button type="button" class="btn btn-sm btn-dual" id="edit" value=id[]>
            <i class="fa fa-1x fa-edit" style="color:grey;"></i>
        </button>
    </div>
    @endif
    @if(Gate::allows('delete-nearmiss') || Gate::allows('delete-all'))
    <div class="input-group input-group-sm ml-2">
        <button type="button" class="btn btn-sm btn-dual" id="del" value=id[]>
            <i class="fas fa-1x fa-trash" style="color:red;"></i>
        </button>
    </div>
    @endif
    {{-- @endif --}}
    {{-- @endforeach --}}
    @endsection
    @section('notification')
    <div class="dropdown d-inline-block ml-2">
        <button type="button" class="btn btn-sm btn-dual" id="page-header-notifications-dropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fa fa-fw fa-bell"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right p-0 border-0 font-size-sm" aria-labelledby="page-header-notifications-dropdown">
            <div class="p-2 bg-primary-dark text-center rounded-top">
                <h5 class="dropdown-header text-uppercase text-white">Notifications</h5>
            </div>
            <ul class="nav-items mb-0">

                @foreach($issues as $issue)
                @php $today = date('d-m-Y');
                $postdate =$issue->created_at;
                $date=date('d-m-Y',strtotime($postdate));
                $t = Date("Y-m-d");
                @endphp
                @if($issue->department==Auth::user()->deptid)
                @if($issue->processstage=="Awaiting actions" && $today==$date)
                <li>
                    <a class="text-dark media py-2">
                        <div class="mr-2 ml-3">
                            <i class="fa fa-fw fa-check-circle text-success"></i>
                        </div>
                        <div class="media-body pr-2">
                            <div class="font-w600">A new issue raised</div>
                            <span class="font-w500 text-muted">An issue raised in {{$issue->department}} department with id {{$issue->issueid}}</span>
                        </div>
                    </a>
                </li>
                @endif
                @if($issue->status == 'open' && $t > $issue->targetdate)
                <li>
                    <a class="text-dark media py-2">
                        <div class="mr-2 ml-3">
                            <i class="fa fa-fw fa-times-circle text-danger"></i>
                        </div>
                        <div class="media-body pr-2">
                            <div class="font-w600">Due</div>
                            <span class="font-w500 text-muted">Due on {{$issue->issueid}} </span>
                        </div>
                    </a>
                </li>
                @endif
                @if($issue->impl_status!="Completed-100%")
                <li>
                    <a class="text-dark media py-2">
                        <div class="mr-2 ml-3">
                            <i class="fa fa-fw fa-plus-circle text-primary"></i>
                        </div>
                        <div class="media-body pr-2">
                            <div class="font-w600">Pending Actions</div>
                            <span class="font-w500 text-muted">Actions pending in {{$issue->issueid}}</span>
                        </div>
                    </a>
                </li>
                @endif
                @endif
                @endforeach
            </ul>

        </div>
    </div>
    @endsection





</div>
@endsection
