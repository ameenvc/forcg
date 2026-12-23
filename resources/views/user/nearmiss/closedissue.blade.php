@extends('pages.datatables')
@section('content')
<div class="content safety-workspace safety-register safety-closed-register risk-module-page">
@include('user.safety.header', ['safetyModule' => 'nearmiss', 'safetyPage' => 'closedissue', 'safetyTitle' => 'Closed near miss records'])



    <?php
    $issues2=$issues=$issues3=[];
    ?>
    <input type="hidden" value="a2" id="tabselected">

    <!--Start of Change Log  -->
    <!-- Page Content -->
    <div class="tab-pane active" id="My_open" role="tabpanel" style="">
        <div class="content" style="width:100%">

            <!-- Dynamic Table Full -->
            <div class="block block-rounded">

                <div class="block-content block-content-full">

                    <!--shift header to white background-->
                    <div class="scrollable" id="content">


                        <!--end of shift header to white background-->
                        @include('user.safety.register-toolbar', ['safetyModule' => 'nearmiss', 'safetyPage' => 'closedissue'])
                <table data-safety-register data-safety-closed class="table table-bordered table-striped table-vcenter">
                            <thead>
                                <tr>
                                    <th scope="col" class="safety-selection-cell" data-orderable="false"><input type="checkbox" data-safety-select-all aria-label="Select records on this page"></th>
                                    <th class="text-center" style="font-size:10px;width: 50px;position:sticky;top:-1;text-transform:capitalize">Row number</th>
                                    <th class="text-center" style="font-size:10px;width: 100px;position:sticky;top:-1;text-transform:capitalize" data-safety-column="reference">Near Miss ID</th>
                                    <th class="text-center" style="font-size:10px;width: 30px;position:sticky;top:-1;text-transform:capitalize" data-safety-column="title">Title</th>
                                    <th class="text-center" style="font-size:10px;width: 30px;position:sticky;top:-1;text-transform:capitalize">Department</th>
                                    <th class="text-center" style="font-size:10px;width: 30px;position:sticky;top:-1;text-transform:capitalize" data-safety-column="rating">Type</th>
                                    <th data-safety-column="date" class="text-center" style="font-size:10px;width: 30px;position:sticky;top:-1;text-transform:capitalize">Due date</th>
                                    <th class="text-center" style="font-size:10px;width: 50px;position:sticky;top:-1;text-transform:capitalize" data-safety-column="stage">Status</th>
                                    <th class="text-center" style="font-size:10px;width: 20px;position:sticky;top:-1;text-transform:capitalize">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $no=0;@endphp
                                @foreach ($issues1 as $issue)
                                @php $rr=$issue->id;
                                $issuedocs=explode(',',$issue->file);
                                $actiondocs=explode(',',$issue->action_file);
                                @endphp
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
                                    <td class="" style="font-size:10px;">
                                        @include('user.safety.rating-badge', ['rating' => $issue->type])
                                    </td>

                                    @include('user.safety.due-date', ['dueDate' => $issue->targetdate])
                                    <td>
                                        @include('user.safety.closed-status', ['dueDate' => $issue->targetdate])
                                    </td>
                                    <td>
                                        <div class="btn-group safety-row-actions">
                                            @if($mr->contains(Auth::user()->email))
                                                <button type="button" class="btn module-row-icon register-action-menu" data-toggle="dropdown" data-display="static"
                                                    aria-expanded="false" aria-label="Actions for {{ $issue->register_reference }}" title="Actions" id="drop{{ $issue->id }}">
                                                    <i class="fa fa-fw fa-ellipsis-v" aria-hidden="true"></i>
                                                </button>
                                                <div class="dropdown-menu safety-row-menu" aria-labelledby="drop{{ $issue->id }}">
                                                    <a href="{{ route('nearmiss.reopen', $rr) }}" class="dropdown-item">
                                                        <i class="fa fa-fw fa-redo" aria-hidden="true"></i><span>Reopen</span>
                                                    </a>
                                                </div>
                                            @endif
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
    <!-- END Dynamic Table Full -->


    </div>
    <!-- END Page Content -->

    <!-- END Main Container -->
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
    </div>
    <!-- Page JS Plugins -->


</div>
@endsection
