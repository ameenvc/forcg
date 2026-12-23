@extends('pages.datatables')
@section('content')


@php($risksByAssessment = $data3->groupBy('ohs_id'))
<input type="hidden" value="a1" id="tabselected">
<div data-ohs-grouped>
        <!-- Page Content -->

        <div class="content" style="width:100%;">
            <div class="assessment-connected-panel">
@include('user.assessment.header', [
    'assessmentModule' => 'Health & Safety Risk',
    'assessmentTitle' => 'Grouped risk register',
    'assessmentIcon' => 'layers',
    'assessmentCreate' => route('addohsrisk', ['type' => $type]),
    'assessmentActive' => 'grouped',
])
            <!-- Dynamic Table Full -->
            <div class="block block-rounded assessment-grouped-card">
                {{-- <div class="block-header">
                            <h3 class="block-title">Dynamic Table <small>Full</small></h3>
                        </div> --}}
                <div class="block-content block-content-full">
                    <div class="assessment-grouped-controls">
                        <label class="register-search">
                            @include('user.audit.shared.icon', ['auditIcon' => 'search'])
                            <span class="sr-only">Search activities and hazards</span>
                            <input class="form-control" type="search" data-grouped-search placeholder="Search activities and hazards…">
                        </label>
                        <div class="assessment-grouped-tools">
                            @include('user.assessment.grouped-export-tools')
                            @include('user.assessment.matrix-toolbar', ['environmental' => false])
                        </div>
                    </div>
                    <div class="assessment-grouped-controls assessment-grouped-summary">
                        <div class="assessment-grouped-tools" aria-live="polite">
                            <span><strong data-grouped-total>{{ number_format($data1->count()) }}</strong> groups</span>
                            <span><strong data-grouped-risks>{{ number_format($data3->count()) }}</strong> risks</span>
                            <span class="assessment-rating assessment-rating-high"><strong data-grouped-high>{{ number_format($data3->where('category', 'High')->count()) }}</strong> high residual</span>
                        </div>
                        <label class="assessment-rows-label">Rows
                            <select class="form-control" data-grouped-limit><option>10</option><option selected>25</option><option>50</option><option>100</option></select>
                        </label>
                    </div>
                    <div class="table-responsive" tabindex="0" role="region" aria-label="Grouped risk register">
                            <table class="assessment-register assessment-grouped-table risk-module-page table table-vcenter">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1"><span class="sr-only">Expand risks</span></th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Reference</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Activity</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Department</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Hazard</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Original Risk</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Residual Risk</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Category</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Type of Risk</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">R/NR/EM</th>

                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Monitoring</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Review status</th>
                                        <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Action</th>
                                    </tr>
                                </thead>
                                    @foreach($data1 as $value)
                                    <?php $rr=$value->id;
                                ?>
                                @php($groupRisks = $risksByAssessment->get($value->id, collect()))
                                <tbody data-grouped-assessment>
                                    <tr class="assessment-group-parent">
                                        <td class="text-center">
                                            @if($groupRisks->isNotEmpty())
                                                <button type="button" class="btn btn-sm btn-outline-primary assessment-group-toggle" data-grouped-toggle aria-expanded="false" aria-label="Toggle risks for {{ $value->activity }}">
                                                    <span class="fa fa-chevron-right" aria-hidden="true"></span>
                                                </button>
                                            @endif
                                        </td>
                                        <td class="text-center " style="font-size:10px;color:primary">@include('user.assessment.reference', ['environmentalReference' => false, 'itemReference' => false, 'referenceId' => $value->id])</td>
                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            <a href="{{ request()->fullUrlWithQuery(['layout' => null, 'assessment' => $rr]) }}">{{ $value->activity }}</a>
                                        </td>
                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            <em class="text-muted" style="font-size:10px;">{{ $value->dept->departmentname ?? '—' }}</em>
                                        </td>

                                        <td colspan="7">
                                            <span class="assessment-group-count">{{ $groupRisks->count() }} {{ $groupRisks->count() === 1 ? 'risk' : 'risks' }}</span>
                                            @foreach(['High', 'Medium', 'Low'] as $band)
                                                @php($bandCount = $groupRisks->where('category', $band)->count())
                                                @if($bandCount)<span class="assessment-rating assessment-rating-{{ strtolower($band) }}">{{ $bandCount }} {{ strtolower($band) }}</span>@endif
                                            @endforeach
                                        </td>
                                        <td>@include('shared.tables.workflow-status', ['workflowStatus' => $value->risk_status])</td>
                                        <td class="text-center dropdown">
                                                <button type="button" class="btn register-action-menu" id="ohs-actions-{{ $rr }}" data-toggle="dropdown" aria-label="Actions for {{ $value->actid }}" aria-expanded="false"><i class="fas fa-ellipsis-v" aria-hidden="true"></i></button>
                                                <div class="dropdown-menu font-size-sm" aria-labelledby="ohs-actions-{{ $rr }}">
                                                    <a class='dropdown-item' href="{{ url('/user/ohsrisk/addmore?val='.$rr)}}" style="font-size:10px;">Add Risk</a>
                                                    @if(Auth::user()->employeeid==$value->postedby && $value->risk_status=='Rejected')
                                                    <a class='dropdown-item' href="{{url('/user/ohsrisk/resubmit?val='.$rr)}}" style="font-size:10px;">Resubmit </a>
                                                    @endif
                                                    @if(Gate::allows('delete-health') || Gate::allows('delete-all') || $hses->contains(Auth::user()->email) ||
                                                        (Auth::user()->employeeid && Auth::user()->employeeid == $value->postedby && in_array($value->risk_status, ['Review Pending', 'Rejected'], true)))
                                                        @include('user.assessment.archive-form', ['archiveModule' => 'ohsrisk', 'archiveId' => $rr])
                                                    @endif
                                                    @if($value->risk_status === 'Reviewed' && (Gate::allows('ohsrisk-secondary-review') || $managedDepartments->has($value->department) || $ownedAssessments->has($value->id)))
                                                        <a class="dropdown-item" href="{{ url('/user/ohsrisk/secondaryreview'.(in_array($type, ['divisional', 'subdivisional'], true) ? '/'.$type : '')).'?val='.$rr }}">Periodic review</a>
                                                    @endif
                                                    @if($value->risk_status=='Review Pending')
                                                    @foreach($hses as $h)
                                                    @if(Auth::user()->email==$h)
                                                    <a class='dropdown-item' href="{{url('/user/ohsrisk/review?val='.$rr)}}" style="font-size:10px;">Review</a>
                                                    @endif
                                                    @endforeach
                                                    @endif
                                                </div>
                                            </td>

                                    </tr>
                                    @foreach($groupRisks as $dat)
                                    <tr data-grouped-item data-grouped-rating="{{ $dat->category }}" hidden>
                                        <td class="text-center"><input class="checkbox" type="checkbox" id="{{ $dat->id}}" name="id[]"></td>
                                        <td>@include('user.assessment.reference', ['environmentalReference' => false, 'itemReference' => true, 'referenceId' => $dat->id])</td>
                                        <td colspan="2"></td>

                                        <td class="assessment-group-hazard">{{ $dat->hazards ?: '—' }}</td>
                                        @foreach([$dat->OrR, $dat->RR] as $score)
                                            <td class="text-center">
                                                @if((float) $score > 0)
                                                    @php($scoreBand = $score < 4 ? 'low' : ($score < 8 ? 'medium' : 'high'))
                                                    <span class="assessment-rating assessment-rating-{{ $scoreBand }}">{{ $score }}</span>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        @endforeach
                                        <td>@include('user.assessment.rating', ['rating' => $dat->category, 'ratingLabels' => []])</td>
                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            <em class="text-muted">{{ $dat->type}}</em>
                                        </td>
                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            <em class="text-muted">{{ $dat->R_NR_EM }}</em>
                                        </td>

                                        <td class="d-none d-sm-table-cell " style="font-size:10px;">
                                            <em class="text-muted">{{ $dat->monitor }}</em>
                                        </td>
                                        <td class="d-none d-sm-table-cell" style="font-size:12px;">
                                            @include('shared.tables.workflow-status', ['workflowStatus' => $dat->risk_status])
                                        </td>
                                        <td class="text-center">
                                            @include('user.assessment.preview-button', ['detailUrl' => request()->fullUrlWithQuery(['layout' => null, 'assessment' => $value->id]), 'previewItem' => $dat->id, 'previewLabel' => $dat->hazards])
                                        </td>

                                    </tr>
                                    @endforeach
                                </tbody>
                                @endforeach
                            </table>
                    </div>
                    <div class="assessment-results-bar assessment-page-footer">
                        <span data-grouped-count role="status"></span>
                        <nav class="pagination module-pagination" aria-label="Table pages">
                            <button type="button" class="page-link" data-grouped-previous>Previous</button>
                            <span class="module-page-position" data-grouped-page></span>
                            <button type="button" class="page-link" data-grouped-next>Next</button>
                        </nav>
                    </div>

                </div>
            </div>
            </div>
            <!-- END Dynamic Table Full -->
        </div>
    <script defer src="{{ asset('js/ohs-grouped-register.js') }}?v={{ filemtime(public_path('js/ohs-grouped-register.js')) }}"></script>
    <!-- END Page Content -->
    <!--Delete Button -->

    <!--Delete Button -->

    <!--End of Delete Button -->
    {{----------delete request button ----------}}

    @section('sideitem')
    @foreach($mr as $mrs)
    @if(Auth::user()->email==$mrs)
    <div class="input-group input-group-sm ml-2">
        <button type="button" id="editohs" value=id[] class="btn btn-sm btn-dual">
            <i class="fa fa-1x fa-edit" style="color:grey;"></i>
        </button>
    </div>
    <div class="input-group input-group-sm ml-2">
        <button type="button" id="deleteohs" value=id[] name="delete" data-name="" class="btn btn-sm btn-dual">
            <i class="fas fa-1x fa-trash" style="color:red;"></i>
        </button>
    </div>

    @endif
    @endforeach
    @endsection

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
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
    <div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps" aria-hidden="true">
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

                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/ohsrisk/folder">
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
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/ohsrisk/analysis">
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
