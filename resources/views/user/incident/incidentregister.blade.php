@extends('pages.datatables')
@section('record-workflow-module', 'incident')
@section('record-workflow-title', 'Incident register')
@section('record-workflow-register', 'true')
@section('exportadd')



<div class="input-group input-group-sm">
    <a type="button" href="{{url('/user/report/add')}}" class="btn btn-primary register-add risk-header-button">
        <i class="fa fa-plus" aria-hidden="true"></i> Report incident
    </a>
</div>
@endsection
@section('content')
<!doctype html>
<html lang="en">
<style>
    body {
        overflow-y: auto;
    }

    .status{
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

  .status-blue{
      color: #25499c;
      background-color: #d9e2f6;
      border-color: #d9e2f6;
  }

  .status-red{
      color: #af1e1e;
      background-color: #f8d4d4;
      border-color: #fbeaea;
  }
  .status-warning{
      color: #af6f1e;
      background-color: #fbdece;
      border-color: #fbf4ea;
  }
  .status-secondary{
      color: #343a40;
      background-color: #E5E4E2;
      border-color: #edf0f2;
  }
  .status-success{
      color: #176044;
      background-color: #e0edcf;
      border-color: #bff0dd;
  }

</style>
<body>



    @if(request()->query('scope') === 'investigations-in-progress')
        <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between">
            <strong>Investigations in progress</strong>
            <a href="{{ route('incidentregister') }}">Show all open incidents</a>
        </div>
    @endif

    <!-- Page Content -->
    <div class="content" style="width:100%;">
        <!-- Dynamic Table Full -->
        <div class="block block-rounded">

            <div class="block-content block-content-full">
                <div class="scrollable" style="overflow-y:scroll;" id="content">
                    @if(Session::has('msg'))
                        <div class="alert alert-primary">
                            <a class="close" data-dismiss="alert">×</a>
                            {!!Session::get('msg')!!}
                        </div>
                        @endif
                        <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                        <table class="table table-bordered table-striped table-vcenter js-dataTable-full record-register-table incident-register-table" data-operational-register="incidents">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width:1%; position:sticky;top:-1;z-index: 1" data-orderable="false" data-searchable="false"></th>
                                    <th class="text-center" style="font-size:10px;text-transform:capitalize;width:1%; position:sticky;top:-1;" data-record-column="reference">Record ID</th>
                                    <th class="text-center" style="font-size:10px;text-transform:capitalize; width:7%;position:sticky;top:-1;" data-visible="false" data-record-legacy-reference>Report number</th>
                                    <th data-record-column="title">Incident title</th>
                                    <th style="font-size:10px;text-transform:capitalize;width:10%; position:sticky;top:-1;" >Type</th>
                                    <th class="" style="font-size:10px;text-transform:capitalize; width:10%;position:sticky;top:-1;">Department</th>
                                    <th class="" style="font-size:10px;text-transform:capitalize;width:10%; position:sticky;top:-1;" data-record-ai-column="owner">Investigation lead</th>
                                    <th style="font-size:10px;text-transform:capitalize; width:10%;position:sticky;top:-1;">Incident date</th>
                                    <th class=" text-center" style="font-size:10px;text-transform:capitalize;width:10%; position:sticky;top:-1;">Status</th>
                                    <th class="" style="font-size:10px;text-transform:capitalize;width:10%; position:sticky;top:-1;">Corrective actions</th>
                                    <th class="" style="font-size:10px;text-transform:capitalize;width:4%; position:sticky;top:-1;z-index: 1" data-orderable="false" data-searchable="false" data-record-row-actions>Actions</th>
                                </tr>
                            </thead>
                            <tbody>

                                @foreach($incidents as $incident)
                                @php
                                $injuredpersons=0;
                                $today = Date("Y-m-d");
                                $color = null ;
                                @endphp
                                <tr>
                                    <td><input class="checkbox" type="checkbox" id="{{$incident->report_no}}" name="id[]"></td>
                                    <td class="text-center" style="font-size:10px;"><span class="module-record-reference">{{ sprintf('INC-%06d', $incident->id) }}</span></td>
                                    <td class="text-center" style="font-size:10px;"><span class="module-record-reference">{{$incident->report_no}}</span></td>
                                    <td class="module-col-title">
                                        <a href="{{ route('operational.detail', ['module' => 'incident', 'id' => $incident->id]) }}">{{ $incident->title ?? \App\Services\IncidentTitles::fromReport($incident) }}</a>
                                    </td>
                                    <td>
                                        <em class="text-mute" style="font-size:10px;">{{$incident->incident_type}}</em>
                                    </td>
                                    <td class="" style="font-size:10px;">
                                        <em class="text-muted">
                                            {{ $incident->departmentOfIncident ? $incident->departmentOfIncident->departmentname : '' }}
                                        </em>
                                    </td>
                                    <td style="font-size:10px;" align="center">
                                        @php
                                            $investigationLead = optional($incident->investigator)->user;
                                        @endphp
                                        {{ $investigationLead ? $investigationLead->name : 'Unassigned' }}
                                    </td>
                                    <td class="" style="font-size:10px;">
                                        <span class="record-date">{{ $incident->incidentdate ?: '—' }}</span>
                                    </td>

                                    <td style="font-size:13px;" align="center">
                                        @include('user.incident._quick-view-status')

                                    </td>

                                    <td style="font-size:11px" class="text-center">
                                        @include('user.incident._action-register-link')
                                    </td>
                                    <?php
                                        $rand = rand(999,1);
                                        $cnt = 0;
                                    ?>
                                <td class="register-row-actions">
                                <div class="btn-group">
                                        <a href="#" class="btn btn-sm btn-alt-primary register-action-menu" data-toggle="dropdown" data-placement="top" title="Actions" aria-label="Actions" id="drop{{$incident->id}}">
                                            <i class="fa fa-fw fa-ellipsis-v" style="font-size:10px;cursor:pointer"></i>
                                        </a>
                                            <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark" id="dropdownMenu{{ $incident->id }}">

                                            @if($incident->adder_email==Auth::user()->email && $incident->reviewed=='Under review')
                                                <a class='dropdown-item' onclick="return confirm('Do you really want to delete this Incident Report')"
                                                   href="{{url('/user/incident/report/deleteincident/'.$incident->id.'/'.$rand)}}" style="font-size:10px;">
                                                   <i class="far fa-window-close text-danger" style="font-size:10px;"></i>&nbsp;&nbsp; Delete
                                                </a>
                                            @endif
                                            @if($incident->adder_email == Auth::user()->email && $incident->reviewed == 'Need Improvement')
                                                <a class='dropdown-item' href="{{url('/user/incident/report/update/'.$incident->id.'/'.$rand)}}"
                                                   style="font-size:10px;">
                                                   <i class="far fa-edit" style="font-size:10px;"></i> &nbsp;&nbsp;Update Incident Report
                                                </a>
                                            @endif

                                            @if(Auth::user()->email == $incident->reviewer_email
                                                && ($incident->reviewed == 'Under review' || $incident->reviewed == 'Rejected')
                                            )
                                                <a class='dropdown-item' href="{{url('/user/incident/review/'.$incident->id.'/'.$rand)}}"
                                                   style="font-size:10px;">
                                                    <i class="far fa-calendar-check" style="font-size:10px;"></i>&nbsp;&nbsp; Review
                                                </a>
                                            @endif

                                            @if(($incident->reviewed=='Under review' || $incident->reviewed=='Rejected') && Gate::allows('change-incident-reviewer-approver'))
                                                <a href="{{url('/user/incident/changereviewer/'.$incident->id)}}" class="dropdown-item"
                                                   style="font-size:10px;">
                                                    <i class="fa fa-exchange-alt" style="font-size:10px;"></i>&nbsp;&nbsp;Change Reviewer
                                                </a>
                                            @endif

                                            @if(count($investigators) > 0)
                                                @foreach($investigators as $investigator)
                                                    @if($investigator->report_no === $incident->report_no)
                                                        @php $cnt+=1; @endphp
                                                    @endif
                                                @endforeach
                                            @endif

                                            @if($incident->canAddCorrective(Auth::user()))
                                                <a class="dropdown-item" href="{{ route('incident.corrective.create', [$incident->id, 1]) }}">
                                                    <i class="far fa-calendar-plus" aria-hidden="true"></i> Add corrective action
                                                </a>
                                            @endif
                                                <!-- below button is to allow reviewer to  change investigation team -->
                                            @if( $cnt > 0)
                                                @if(
                                                    (Auth::user()->email==$incident->reviewer_email)
                                                    && ($incident->investigation_status!='Approved')
                                                    && ($incident->reviewed!='Closed')
                                                )
                                                    <a class='dropdown-item' href="{{url('/user/incident/change/investigators/'.$incident->id.'/'.$rand)}}"
                                                       style="font-size:10px;">
                                                      <i class="far fa-share-square" style="font-size:10px;"></i>&nbsp;&nbsp;Change Investigators
                                                    </a>
                                                @endif
                                            @endif
                                            <!-- below is to display updated investigation result once the innitial review is done by reviewer -->
                                            @if($incident->investigator && Auth::user()->email== $incident->investigator->tleader)
                                                @if($incident->investigation_status == 'Under Investigation')
                                                    <a class='dropdown-item' href="{{url('/user/update/incident/report/'.$incident->id.'/'.$rand)}}"
                                                       style="font-size:10px;">
                                                        <i class="far fa-list-alt" style="font-size:10px;"></i>&nbsp;&nbsp;Add Investigation Results
                                                    </a>
                                                @endif
                                                <!-- if investigation completed then allowing investigation leader to update the report again -->
                                                @if(
                                                    ($incident->investigation_status=='Need Improvement' || $incident->investigation_status=='Rejected')
                                                     && ($incident->reviewed!='Closed')
                                                )
                                                    <a class='dropdown-item' href="{{url('/user/updatesecond/incident/report/'.$incident->id.'/'.$rand)}}"
                                                       style="font-size:10px;">
                                                        <i class="fa fa-edit" style="font-size:10px;"></i>&nbsp;&nbsp;Update Investigation Results
                                                    </a>
                                                @endif
                                            @endif
                                            <!-- if investigation is completed then provide reviewer to review and approve -->
                                            @if(($incident->investigation_status=='Investigation Completed') && ($incident->reviewed!='Closed'))
                                                @if(Auth::user()->email==$incident->reviewer_email)
                                                    <a class='dropdown-item' href="{{url('/user/review/approve/investigation/'.$incident->id.'/'.$rand)}}"
                                                       style="font-size:10px;">
                                                      <i class="far fa-sticky-note" style="font-size:10px;"></i>&nbsp;&nbsp;Review Investigation
                                                    </a>
                                                @endif
                                            @endif

                                            @if(($incident->investigation_status=='Reviewed') && ($incident->reviewed!='Closed'))
                                                @if(Auth::user()->email==$incident->approver_email)
                                                    <a class='dropdown-item' href="{{url('/user/review/approve/investigation/report/'.$incident->id.'/'.$rand)}}"
                                                       style="font-size:10px;">
                                                       <i class="far fa-check-square" style="font-size:10px;"></i>&nbsp;&nbsp;Approve Investigation
                                                    </a>
                                                @endif
                                            @endif

                                            @if(
                                                ($incident->investigation_status=='Reviewed' || $incident->investigation_status=='Not Needed')
                                                 && ($incident->reviewed!='Closed')
                                            )
                                                @if(Gate::allows('change-incident-reviewer-approver'))
                                                    <a href="{{url('/user/incident/changeapprover/'.$incident->id)}}" class="dropdown-item"
                                                       style="font-size:10px;">
                                                      <i class="fa fa-exchange-alt" style="font-size:10px;"></i>&nbsp;&nbsp;Change Approver
                                                    </a>
                                                @endif
                                            @endif

                                            @if(
                                                ($incident->reviewed=='Reviewed' || $incident->reviewed=='Approved')
                                                && $incident->investigation_status=='Not Needed'
                                            )
                                                @if(Auth::user()->email==$incident->approver_email)
                                                    <a href="{{url('/user/incident/closurereview/'.$incident->id)}}"
                                                       class="dropdown-item" style="font-size:10px;">
                                                      <i class="far fa-calendar-check" style="font-size:10px;"></i>&nbsp;&nbsp;Closure Review
                                                    </a>
                                                @endif
                                            @endif

                                            @if($incident->reviewed=='Under Secondary Review')
                                                @if(Gate::allows('change-incident-reviewer-approver'))
                                                    <a href="{{url('/user/incident/changeinvestigationreviewer/'.$incident->id)}}" class="dropdown-item" style="font-size:10px;">
                                                      <i class="fa fa-user-edit" style="font-size:10px;"></i>&nbsp;&nbsp;Change Investigation Reviewer
                                                    </a>
                                                @endif
                                            @endif

                                            @if(($incident->reviewed=='Reviewed' || $incident->reviewed=='Approved') && $incident->investigation_status=='Reviewed')
                                                @if(Gate::allows('change-incident-reviewer-approver'))
                                                    <a href="{{url('/user/incident/changeinvestigationapprover/'.$incident->id)}}" class="dropdown-item" style="font-size:10px;">
                                                       <i class="fa fa-user-edit" style="font-size:10px;"></i>&nbsp;&nbsp;Change Investigation Approver
                                                    </a>
                                                @endif
                                            @endif

                                            </div>

                                        <button type="button" class="btn register-view-button"
                                                data-id="{{ $incident->id }}" data-toggle="modal" data-target="#viewModal{{ $incident->id }}"
                                                aria-haspopup="dialog" aria-label="View incident {{ $incident->report_no }}" title="View incident">
                                            <i class="far fa-eye" aria-hidden="true"></i>
                                        </button>
                                    </div>

                                        <div id="viewModal{{$incident->id}}" class="modal fade risk-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="incident-quick-title-{{ $incident->id }}">
                                            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                                <div class="modal-content">
                                                    @include('user.incident._incident-quick-view')
                                                    </div>
                                                </div>
                                            </div>
                                </td>
                    </tr>
            @endforeach

            </tbody>
            </table>
            <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
            <script>
                $("#del").click(async function() {
                    const selection = window.operationalSelectedRows('.incident-register-table');
                    if (!selection.length) {
                        alert('Select at least one incident report.');
                        return;
                    }
                    if (!confirm('Delete ' + selection.length + ' selected incident report(s)?')) return;
                    this.disabled = true;
                    const failures = [];
                    for (const row of selection) {
                        try {
                            await $.ajax({
                                type: 'POST',
                                url: "{{ route('deleteIncidentReport') }}",
                                data: {val: row.id, _token: $('meta[name="csrf-token"]').attr('content')}
                            });
                        } catch (error) {
                            failures.push(row.id);
                        }
                    }
                    if (failures.length) alert('Could not delete: ' + failures.join(', '));
                    window.location.reload();
                });

                $("#edit").click(function() {
                    const ids = window.operationalSelectedRows('.incident-register-table').map(row => row.id);
                    if (!ids.length) {
                        alert('Select at least one incident report.');
                        return;
                    }
                    const url = new URL("{{ route('editincident') }}", location.href);
                    url.searchParams.set('val', ids.join(','));
                    location.assign(url);
                });

                function autoResizeDiv(height) {
                    document.getElementById('content').style.height = (height) + 'px';
                }
                window.onresize = autoResizeDiv;
                autoResizeDiv(window.innerHeight - 100);

            </script>

        </div>
    </div>
    <!-- END Dynamic Table Full -->


    </div>
    <!-- END Page Content -->
    {{-- </main> --}}
    <!-- END Main Container -->


    <!-- END Footer -->

    <!-- Apps Modal -->
    <!-- Opens from the modal toggle button in the header -->
    <div class="modal fade" id="one-modal-apps" tabindex="-1" role="dialog" aria-labelledby="one-modal-apps" aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <div class="block block-rounded block-themed block-transparent mb-0">
                    <div class="block-header bg-primary-dark">
                        <h3 class="block-title">More</h3>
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
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/incidents/register">
                                    <div class="block-content text-center">
                                        <i class="far fa-list-alt fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Incident Register
                                        </p>
                                    </div>
                                </a>
                                <!-- END Products -->
                            </div>
                            <div class="col-6">
                                <!-- Products -->
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/incidents/closed/incidents">
                                    <div class="block-content text-center">
                                        <i class="far fa-list-alt fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Closed Incident
                                        </p>
                                    </div>
                                </a>
                                <!-- END Products -->
                            </div>
                            <div class="col-6">

                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/incident/correactions">
                                    <div class="block-content text-center">
                                        <i class="fas fa-clone fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Open Corrective Actions
                                        </p>
                                    </div>
                                </a>

                            </div>
                            <!--
                                    <div class="col-6">

                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/risks/analysis">
                                            <div class="block-content text-center">
                                                <i class="si si-wallet fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Analysis
                                                </p>
                                            </div>
                                        </a>

                                    </div>-->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- END Apps Modal -->


</body>
</html>
@endsection


@section('sideitem')
{{-- @foreach($mr as $mrs) --}}
{{-- @if(Auth::user()->email==$mrs) --}}
@if(Gate::allows('edit-incident') || Gate::allows('edit-all'))
<div class="input-group input-group-sm ml-2">
    <button type="button" class="btn btn-sm btn-dual" id="edit" value="id[]">
        <i class="fa fa-1x fa-edit" style="color:grey;"></i>
    </button>
</div>
@endif
@if(Gate::allows('delete-incident') || Gate::allows('delete-all'))
<div class="input-group input-group-sm ml-2">
    <button type="button" id="del" value="id[]" class="btn btn-sm btn-dual">
        <i class="fas fa-1x fa-trash" style="color:red;"></i>
    </button>
</div>
@endif
{{-- @endif --}}
{{-- @endforeach --}}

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

            @foreach($incidents as $incident)
            <?php
                $today = Date("d/m/Y");
               ?>
            @if($incident->department==Auth::user()->deptid)
            @if($incident->reviewed=="Under review" && $incident->addeddate==$today)
            <li>
                <a class="text-dark media py-2">
                    <div class="mr-2 ml-3">
                        <i class="fa fa-fw fa-check-circle text-success"></i>
                    </div>
                    <div class="media-body pr-2">
                        <div class="font-w600">A new Incident Report Added</div>
                        <span class="font-w500 text-muted">An new Incident Report added in {{$incident->department}} department with Report ID {{$incident->report_no}}</span>
                    </div>
                </a>
            </li>
            @endif

            @if($incident->reviewed == 'Under review' && $incident->addeddate<$today) <li>
                <a class="text-dark media py-2">
                    <div class="mr-2 ml-3">
                        <i class="fa fa-fw fa-times-circle text-danger"></i>
                    </div>
                    <div class="media-body pr-2">
                        <div class="font-w600">Pending Actions</div>
                        <span class="font-w500 text-muted">Primary Review is Pending for Incident Report {{$incident->report_no}}</span>
                    </div>
                </a>
                </li>
                @endif

                @if($incident->reviewed == 'Under Secondary Review' || $incident->investigation_status=="Under Investigation" || $incident->investigation_status=="Need Improvement" || $incident->investigation_status=="Reviewed" )
                @foreach($investigators as $inv)
                @if($inv->report_no == $incident->report_no)
                @if($inv->targetdate < $today) <li>
                    <a class="text-dark media py-2">
                        <div class="mr-2 ml-3">
                            <i class="fa fa-fw fa-times-circle text-danger"></i>
                        </div>
                        <div class="media-body pr-2">
                            <div class="font-w600">Due</div>
                            <span class="font-w500 text-muted">Due on {{$incident->report_no}} </span>
                        </div>
                    </a>
                    </li>
                    @endif
                    @endif
                    @endforeach
                    @endif
                    @if($incident->investigation_status=="Under Investigation" || $incident->investigation_status=="Need Improvement")
                    <li>
                        <a class="text-dark media py-2">
                            <div class="mr-2 ml-3">
                                <i class="fa fa-fw fa-plus-circle text-primary"></i>
                            </div>
                            <div class="media-body pr-2">
                                <div class="font-w600">Pending Actions</div>
                                <span class="font-w500 text-muted">Investigation is Pending for Incident Report {{$incident->report_no}}</span>
                            </div>
                        </a>
                    </li>
                    @endif

                    @if($incident->investigation_status=="Reviewed")
                    <li>
                        <a class="text-dark media py-2">
                            <div class="mr-2 ml-3">
                                <i class="fa fa-fw fa-plus-circle text-primary"></i>
                            </div>
                            <div class="media-body pr-2">
                                <div class="font-w600">Pending Actions</div>
                                <span class="font-w500 text-muted">Approval is Pending for Incident Report {{$incident->report_no}}</span>
                            </div>
                        </a>
                    </li>
                    @endif

                    @if($incident->investigation_status=="Investigation Completed")
                    <li>
                        <a class="text-dark media py-2">
                            <div class="mr-2 ml-3">
                                <i class="fa fa-fw fa-plus-circle text-primary"></i>
                            </div>
                            <div class="media-body pr-2">
                                <div class="font-w600">Pending Actions</div>
                                <span class="font-w500 text-muted">Secondary Review is Pending for Incident Report {{$incident->report_no}}</span>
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

@endsection
