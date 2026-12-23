@extends('pages.datatables')
@section('content')
<div class="content safety-workspace safety-register risk-module-page">
@include('user.safety.header', ['safetyModule' => 'hseobservation', 'safetyPage' => 'index', 'safetyTitle' => 'HSE Observation Register'])
@include('user.safety.attachment-dialog')

<link rel="stylesheet" href="{{ asset('css/register_filter.css') }}">
<style>
    body {
        overflow-y: auto;
    }
    .headingselect {
        white-space: break-spaces;
        line-height: 1rem;
    }
    .border-3 {
        border-width: 3px !important;
    }

    .font-15{
        font-size:12px !important;
    }
    .breadcrumb>li+li:before {
        display: none !important;
    }
    .select2-results__options{
        font-size:12px !important;
    }
    .breadcrumb {
        font-size: 15px;
        padding: 0.75rem 1.25rem;
        background: #F6F7F9;
        border-bottom-right-radius: 0;
        border-bottom-left-radius: 0;
    } 
    .titleheading {
        font-size: 10px !important;
        text-transform: capitalize !important;
        position: sticky !important;
        position: relative !important;
        font-weight:bold !important;
        min-width: 120px !important;
    }
    .scrollable {
        height: 100%;
        overflow-x: scroll;
        overflow-y: scroll;
    }
    @media (max-width: 1800px) {
        #content {
            height: calc(100vh - 220px) !important;
            max-height: 900px !important;
        }
    }
    @media (max-width: 1200px) {
        #content {
            max-height: 600px !important;
        }
    }
    #content{
        height:calc(100vh - 220px); max-height:900px;
    }
</style>
@php
$issues2=$issues1=$issues3=[];
@endphp

<input type="hidden" value="a1" id="tabselected">

<div class="content" style="width:100%">
    <!-- heading part starts -->
    <div class="block block-rounded">

        <div class="block-content block-content-full">
            <div class="table-responsive scrollable" id="content">    
                <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                @include('user.safety.register-toolbar', ['safetyModule' => 'hseobservation', 'safetyPage' => 'index'])
                @php
                    $safetyIssueFiles = collect($issuedocs ?? [])->groupBy('id');
                    $safetyActionFiles = collect($actiondocs ?? [])->groupBy('id');
                @endphp
                <table data-safety-register class="table table-bordered table-striped table-vcenter js-dataTable-full" id="tabledata">
                    <thead>
                        <tr style="position: sticky; top: -2px; z-index: 5;">
                            <th scope="col" class="safety-selection-cell" data-orderable="false"><input type="checkbox" data-safety-select-all aria-label="Select records on this page"></th>
                            <th scope="col" class="text-center bg-white titleheading" style="font-size:10px;font-weight:bold !important;min-width:50px !important;" data-orderable="false">Row number</th>
                            <th scope="col" class="text-center titleheading bg-white" data-safety-column="reference">Observation ID</th>
                            <th scope="col" class="text-center titleheading bg-white" data-safety-column="title">Title</th>
                            <th scope="col" id="categories101" class="text-center titleheading bg-white" data-orderable="false"></th>
                            <th scope="col" id="departments101" class="text-center titleheading bg-white" data-orderable="false"></th>
                            <th scope="col" class="text-center titleheading bg-white" data-orderable="false" data-safety-default-hidden>Area</th>
                            <th scope="col" id="types101" data-safety-column="rating" class="text-center titleheading bg-white" data-orderable="false"></th>
                            <th scope="col" id="responsibilities101" class="text-center titleheading bg-white" data-orderable="false"></th>
                            <th data-safety-column="date" scope="col" id="duedates101" class="titleheading text-center bg-white" data-orderable="false">Due date</th>
                            <th scope="col" id="processstageshead101" data-safety-column="stage" data-orderable="false" class="text-center titleheading bg-white"></th>
                            <th scope="col" class="text-center titleheading bg-white" data-orderable="false">Action Status</th>
                            <th scope="col" class="text-center bg-white titleheading" style="font-size:10px;font-weight:bold !important;min-width:fit-content !important;" data-orderable="false">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no=0;@endphp
                        @foreach($issues as $issue)
                        @php 
                            $rr=$issue->id;
                            @endphp
                        <tr data-safety-record="{{ $issue->id }}" data-safety-reference="{{ $issue->register_reference }}"
                            data-safety-subject="{{ $issue->title }}" data-safety-rating="{{ $hsetypes[$issue->type] ?? '' }}"
                            data-safety-stage="{{ $issue->processstage }}" data-safety-owner-assigned="{{ trim((string) $issue->responsibility) !== '' ? 'true' : 'false' }}">
                            <td class="text-center"><input class="checkbox" type="checkbox" id="{{ $issue->id}}" name="id[]"></td>
                            <td class="text-center " style="font-size:10px;">{{ $no=$no+1}}</td>
                            <td class="text-center" data-search="{{ $issue->register_reference }} {{ $issue->issueid }}">
                                @include('user.safety.view-button', ['referenceTrigger' => true])
                            </td>
                            <td class="text-center font-w600 " style="font-size:10px;">
                                <a href="{{ route('hseobservation.detail', $issue->id) }}">{{ $issue->title ?: $issue->register_reference }}</a>
                            </td>
                            <td class="text-center" style="font-size:10px;color:black">
                                {{$issue->categoryName}}
                            </td>
                            <td class="text-center" style="font-size:10px;">
                                {{$issue->departmentHse ? $issue->departmentHse->departmentname : $issue->department}}
                            </td>
                            <td class="text-center" style="font-size:10px;">
                                <em class="text-muted">{{$issue->area}}</em>
                            </td>
                            <td class="text-center" style="font-size:12px;">
                                @include('user.safety.rating-badge', ['rating' => $hsetypes[$issue->type] ?? ''])
                            </td>
                            
                            <td class="text-center" style="font-size:10px;">
                                @include('user.safety.owner', ['owner' => $issue->responsible])
                            </td>
                            @include('user.safety.due-date', ['dueDate' => $issue->duedate, 'showOverdue' => $issue->status === 'open'])
                            <td class="text-center" style="font-size:12px;">
                                @if($issue->processstage=='Awaiting actions')
                                <span class="badge badge-secondary">{{$issue->processstage}}</span>
                                @elseif($issue->processstage=='Actions Proposed')
                                <span class="badge badge bg-flat" style="color:white">{{$issue->processstage}}</span>
                                @elseif($issue->processstage=='Action Reviewed, OK')
                                <span class="badge badge-success">{{ \App\Helpers\SafetyDisplay::stage($issue->processstage) }}</span>
                                @elseif($issue->processstage=='Action Reviewed, Not OK')
                                <span class="badge badge-danger">{{ \App\Helpers\SafetyDisplay::stage($issue->processstage) }}</span>
                                @elseif($issue->processstage=='Need More Action')
                                <span class="badge badge-warning">{{$issue->processstage}}</span>
                                @elseif($issue->processstage=='Actions Completed')
                                <span class="badge badge-info">{{$issue->processstage}}</span>
                                @endif
                            </td>
                            <td class="safety-action-status-cell">
                                @include('user.safety.action-status')
                            </td>
                            <td class="font-w600 font-size-sm text-center">
                                <div class="btn-group safety-row-actions">
                                    <button type="button" class="btn module-row-icon register-action-menu" data-toggle="dropdown" data-display="static" aria-expanded="false" aria-label="Actions for {{ $issue->register_reference }}" title="Actions" id="drop{{ $issue->id }}">
                                        <i class="fa fa-fw fa-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu safety-row-menu" aria-labelledby="drop{{ $issue->id }}" id="dropdownMenu{{ $issue->id }}">
                                        <form method="post" action="{{ route('hseobservation.export', ['format' => 'pdf']) }}">
                                            @csrf
                                            <input type="hidden" name="ids" value="{{ json_encode([(int) $issue->id]) }}">
                                            <input type="hidden" name="scope" value="index">
                                            <input type="hidden" name="record_detail" value="1">
                                            <button type="submit" class="dropdown-item"><i class="fa fa-fw fa-file-pdf" aria-hidden="true"></i><span>Export record as PDF</span></button>
                                        </form>
                                        <button type="button" class="dropdown-item" data-safety-attachment-url="{{ route('hse.saveActionAttachment', ['id' => $issue->id], false) }}"><i class="fa fa-fw fa-paperclip" aria-hidden="true"></i><span>Add attachment</span></button>
                                        @if(Gate::allows('hse-responsibility-change'))
                                            <a href="{{ route('hseobservation.editresp', ["id" => $rr])}}" class="dropdown-item"><i class="fa fa-fw fa-users" aria-hidden="true"></i><span>Responsibility change</span></a>
                                        @endif
                    
                                        @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->safety($issue, 'hseobservation'), 'workflowActionClass' => 'dropdown-item'])
                                    </div>
                                    @include('user.safety.view-button')
                                </div>



                                @include('user.safety.quick-view', ['safetyModule' => 'hseobservation'])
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
<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/datatable_extension_for_complaint.js') }}"></script>
<script>

    function autoResizeDiv(height) {
        document.getElementById('content').style.height = (height) + 'px';
    }
    window.onresize = autoResizeDiv;
    autoResizeDiv(window.innerHeight - 100);

</script>
<!-- END Dynamic Table Full -->
<script>
    var route_hseobservation_index = "{{ route('hseobservation.index') }}";
</script>
<script src="{{ asset('js/hse/hse_script.js') }}"></script>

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
                            <a class="block block-rounded block-link-shadow bg-body" href="/user/hseobservation/issues">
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
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/hseobservation/closedissue">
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
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/hseobservation/openissue">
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
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/hseobservation/analysis">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="fas fa-chart-bar fa-2x text-primary"></i>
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
@if(Gate::allows('edit-hse') || Gate::allows('edit-all'))
<div class="input-group input-group-sm ml-2">
    <button type="button" class="btn btn-sm btn-dual" id="edit" value=id[]>
        <i class="fa fa-1x fa-edit" style="color:grey;"></i>
    </button>
</div>
@endif
@if(Gate::allows('delete-hse') || Gate::allows('delete-all'))
<div class="input-group input-group-sm ml-2">
    <button type="button" class="btn btn-sm btn-dual" id="del" value=id[]>
        <i class="fas fa-1x fa-trash" style="color:red;"></i>
    </button>
</div>
@endif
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
            $postdate =$issue->postdate;
            $date=date('d-m-Y',strtotime($postdate));
            $t = Date("Y-m-d");
            $dep = $issue->departmentHse ? $issue->departmentHse->departmentname : $issue->department;
            @endphp
            @if($dep==Auth::user()->deptid)
            @if($issue->processstage=="Awaiting actions" && $today==$date)
            <li>
                <a class="text-dark media py-2">
                    <div class="mr-2 ml-3">
                        <i class="fa fa-fw fa-check-circle text-success"></i>
                    </div>
                    <div class="media-body pr-2">
                        <div class="font-w600">A new issue raised</div>
                        <span class="font-w500 text-muted">An issue raised in {{$issue->departmentHse ? $issue->departmentHse->departmentname : $issue->department}} department with id {{$issue->issueid}}</span>
                    </div>
                </a>
            </li>
            @endif
            @if($issue->status == 'open' && $t > $issue->duedate)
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