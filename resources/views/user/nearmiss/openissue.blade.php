@extends('pages.datatables')
@section('content')
<div class="content safety-workspace safety-register risk-module-page">
@include('user.safety.header', ['safetyModule' => 'nearmiss', 'safetyPage' => 'openissue', 'safetyTitle' => 'My open records'])



<style>
    body {
        overflow-y: hidden;
    }

</style>
<style>
    .header {
        margin-left: 7%;
        margin-bottom: -3.6%;
    }

</style>

    <?php
    $issues1=$issues=$issues3=[];
    ?>
    <input type="hidden" value="a3" id="tabselected">

    <!--Start of Change Log  -->
    <!-- Page Content -->
    <div class="tab-pane active" id="My_open" role="tabpanel" style="">
        <div class="content" style="width:100%">

            <!-- Dynamic Table Full -->
            <div class="block block-rounded" style="margin-left:-1%;">

                <div class="block-content block-content-full">

                    <!--shift header to white background-->

                    <div class="scrollable" id="content">



                        <!--end of shift header to white background-->


                        <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                        @include('user.safety.register-toolbar', ['safetyModule' => 'nearmiss', 'safetyPage' => 'openissue'])
                <table data-safety-register class="table table-bordered table-striped table-vcenter js-dataTable-full">
                            <thead>
                                <tr>
                                    <th scope="col" class="safety-selection-cell" data-orderable="false"><input type="checkbox" data-safety-select-all aria-label="Select records on this page"></th>
                                    <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 50px;text-transform:capitalize">Row number</th>
                                    <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 30px;text-transform:capitalize" data-safety-column="reference">Near Miss ID</th>
                                    <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 30px;text-transform:capitalize" data-safety-column="title">Title</th>
                                    {{-- <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 30px;text-transform:capitalize">Category</th> --}}
                                    <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 30px;text-transform:capitalize">Department</th>
                                    <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 30px;text-transform:capitalize" data-safety-column="rating">Type</th>
                                    <th data-safety-column="date" class="text-center" style="font-size:10px;position:sticky;top:-1;width: 30px;text-transform:capitalize">Due date</th>
                                    <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 30px;text-transform:capitalize" data-safety-column="stage">Process Stage</th>
                                    <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 50px;text-transform:capitalize">Action Status</th>
                                    <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 50px;text-transform:capitalize">Implementation Status</th>
                                    <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 30px;text-transform:capitalize">Actions</th>
                                    <th class="text-center" style="font-size:10px;position:sticky;top:-1;width: 20px;text-transform:capitalize"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no=0;?>
                                @foreach ($issues2 as $issue)
                                <?php $rr=$issue->id;
                                    $issuedocs=explode(',',$issue->file);
                                                $actiondocs=explode(',',$issue->action_file);
                                    ?>
                                <tr data-safety-record="{{ $issue->id }}" data-safety-reference="{{ $issue->register_reference }}"
                            data-safety-subject="{{ $issue->title }}" data-safety-rating="{{ $issue->type }}"
                            data-safety-stage="{{ $issue->processstage }}" data-safety-owner-assigned="{{ trim((string) $issue->responsibility) !== '' ? 'true' : 'false' }}">
                                    <td class="safety-selection-cell"><input type="checkbox" name="id[]"></td>
                                    <td class="text-center " style="font-size:10px;">{{ $no=$no+1}}</td>
                                    <td class="text-center" data-search="{{ $issue->register_reference }} {{ $issue->issueid }}">
                                        @include('user.safety.view-button', ['referenceTrigger' => true])
                                    </td>
                                    <td class=" font-w600 " style="font-size:10px;">
                                        <a href="{{ route('nearmiss.detail', $issue->id) }}">{{ $issue->title ?: $issue->register_reference }}</a>
                                    </td>
                                    <td class=" " style="font-size:10px;">
                                        <em class="text-muted" style="font-size:10px;">{{$issue->department}}</em>
                                    </td>
                                    <td class="" style="font-size:12px;">
                                        @include('user.safety.rating-badge', ['rating' => $issue->type])
                                    </td>

                                    @include('user.safety.due-date', ['dueDate' => $issue->targetdate])
                                    <td class="" style="font-size:12px;">
                                        @if($issue->processstage=='Awaiting actions')
                                        <span class="badge badge-secondary">{{$issue->processstage}}</span>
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
                                        @endif
                                    </td>
                                    <td class="safety-action-status-cell">
                                        @include('user.safety.action-status', ['useStageFallback' => true])
                                    </td>
                                    <div class="dropdown ">
                                        <td class="font-w600 " class="text-center " style="font-size:10px;">
                                            @if( $issue->processstage=='Action Reviewed, OK' )
                                            <button type="button" class="btn btn-primary dropdown-toggle" id="dropdown-default-primary" style="font-size:10px;width: 70px;height:30px;" data-toggle="dropdown">Update</button>
                                            <div class="dropdown-menu " aria-labelledby="dropdown-dropleft-outline-dark">
                                                <a href="{{ route('nearmiss.hundred', ["id" => $rr])}}" class="dropdown-item" style="font-size:10px;">Completed-100%</a>
                                                <a href="{{ route('nearmiss.five', ["id" => $rr])}}" class="dropdown-item" style="font-size:10px;">Partially Completed-50%</a>
                                                <a href="{{ route('nearmiss.two', ["id" => $rr])}}" class="dropdown-item" style="font-size:10px;">Progress-25%</a>
                                                <a href="{{ route('nearmiss.zero', ["id" => $rr])}}" class="dropdown-item" style="font-size:10px;">Not Started-0%</a>
                                            </div>
                                            @endif
                                        </td>
                                    </div>
                                    <td class="font-w600 " class="text-center " style="font-size:10px;">
                                        @if ($issue->processstage =='Awaiting actions' )
                                        <a class="btn btn-primary" style="font-size:10px;width: 120px;" href="{{ route('nearmiss.editopen', ["id" => $rr])}}">Propose Action</a>
                                        @elseif ($issue->processstage =='Action Reviewed, Not OK' || $issue->processstage =='Action Reviewed, OK' || $issue->processstage == 'Need More Action' || $issue->processstage == 'Actions Proposed')
                                        <a class="btn btn-primary" style="font-size:10px;width: 68px;" href="{{ route('nearmiss.editrespondedissue', ["id" => $rr])}}">Edit</a>
                                        @endif
                                    </td>
                                    <td>
                                        @include('user.safety.view-button')
                                        @include('user.safety.quick-view', ['safetyModule' => 'nearmiss'])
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
    <!-- END Page Content -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script>
        function autoResizeDiv(height) {
            document.getElementById('content').style.height = (height) + 'px';
        }
        window.onresize = autoResizeDiv;
        autoResizeDiv(window.innerHeight - 240);
    </script>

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
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="{{ route('nearmiss.openissue')}}">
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



    </div> <!-- END Apps Modal -->


</div>
@endsection
