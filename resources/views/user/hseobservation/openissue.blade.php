@extends('pages.datatables')
@section('content')
<div class="content safety-workspace safety-register risk-module-page">
@include('user.safety.header', ['safetyModule' => 'hseobservation', 'safetyPage' => 'openissue', 'safetyTitle' => 'My open records'])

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
<?php $issues1=$issues=$issues3=[]; ?>
<input type="hidden" value="a3" id="tabselected">
<div class="content" style="width:100%">
    <!-- Dynamic Table Full -->
    <div class="block block-rounded">

        <div class="block-content block-content-full">
            <div class="table-responsive scrollable" id="content">
                <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                @include('user.safety.register-toolbar', ['safetyModule' => 'hseobservation', 'safetyPage' => 'openissue'])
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
                            <th scope="col" id="types101" data-safety-column="rating" class="text-center titleheading bg-white" data-orderable="false"></th>
                            <th data-safety-column="date" scope="col" id="duedates101" class="titleheading text-center bg-white" data-orderable="false">Due date</th>
                            <th scope="col" id="processstageshead101" data-safety-column="stage" data-orderable="false" class="text-center titleheading bg-white"></th>
                            <th scope="col" class="text-center titleheading bg-white" data-orderable="false">Action Status</th>
                            <th scope="col" class="text-center titleheading bg-white" data-orderable="false">Implementation Status</th>
                            <th scope="col" class="text-center bg-white titleheading" style="font-size:10px;font-weight:bold !important;min-width:fit-content !important;" data-orderable="false">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=0;?>
                        @foreach ($issues2 as $issue)
                        <?php $rr=$issue->id;
                            ?>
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
                            <td class="text-center" style="font-size:12px;">
                                @include('user.safety.rating-badge', ['rating' => $hsetypes[$issue->type] ?? ''])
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
                            <td class="font-w600 text-center " style="font-size:10px;">
                                    <div class="dropdown ">
                                        @if( $issue->processstage=='Action Reviewed, OK' )
                                        <button type="button" class="btn btn-primary dropdown-toggle" id="dropdown-default-primary" style="font-size:10px;width: 70px;height:30px;" data-toggle="dropdown">Update</button>
                                        <div class="dropdown-menu " aria-labelledby="dropdown-dropleft-outline-dark">
                                            <a href="{{ url('/user/hseobservation/hundred?val='.$rr)}}" class="dropdown-item" style="font-size:10px;">Completed-100%</a>
                                            <a href="{{ url('/user/hseobservation/five?val='.$rr)}}" class="dropdown-item" style="font-size:10px;">Partially Completed-50%</a>
                                            <a href="{{ url('/user/hseobservation/two?val='.$rr)}}" class="dropdown-item" style="font-size:10px;">Progress-25%</a>
                                            <a href="{{ url('/user/hseobservation/zero?val='.$rr)}}" class="dropdown-item" style="font-size:10px;">Not Started-0%</a>
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="font-w600 font-size-sm text-center">
                                <div class="btn-group safety-row-actions">
                                    <button type="button" class="btn module-row-icon register-action-menu" data-toggle="dropdown" data-display="static" aria-expanded="false" aria-label="Actions for {{ $issue->register_reference }}" title="Actions" id="drop{{ $issue->id }}">
                                        <i class="fa fa-fw fa-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu safety-row-menu" aria-labelledby="drop{{ $issue->id }}" id="dropdownMenu{{ $issue->id }}">
                                        @if($issue->processstage =='Awaiting actions')
                                            <a href="{{url('/user/hseobservation/editopen?val='.$rr)}}" class="dropdown-item"><i class="fa fa-fw fa-plus" aria-hidden="true"></i><span>Propose Action</span></a>
                                        @elseif ($issue->processstage =='Action Reviewed, Not OK' || $issue->processstage =='Action Reviewed, OK' || $issue->processstage == 'Need More Action' || $issue->processstage == 'Actions Proposed')
                                            <a class="dropdown-item" href="{{url('/user/hseobservation/editrespondedissue?val='.$rr)}}"><i class="fa fa-fw fa-pen" aria-hidden="true"></i><span>Edit</span></a>
                                        @endif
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
    <!-- END Dynamic Table Full -->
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
                        <!-- <div class="col-6">

                                <a class="block block-rounded block-link-shadow bg-body" href="/user/actionsystem/addissue">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="fas fa-plus-circle fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Add Issue
                                        </p>
                                    </div>
                                </a>

                            </div> -->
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
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/hseobservation/analysis">
                                <div class="block-content text-center" style="height:130px">
                                    <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Analysis
                                    </p>
                                </div>
                            </a>
                        </div>
                        <!-- <div class="col-6">

                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/actionsystem/analysis" style="margin-top:6px">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Analysis
                                        </p>
                                    </div>
                                </a>

                            </div>   -->

                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- </div>-->



</div> 
<!-- END Apps Modal -->
<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/datatable_extension_for_complaint.js') }}"></script>
<script>
    function autoResizeDiv(height) {
        document.getElementById('content').style.height = (height) + 'px';
    }
    window.onresize = autoResizeDiv;
    autoResizeDiv(window.innerHeight - 100);

</script>

</div>
@endsection
