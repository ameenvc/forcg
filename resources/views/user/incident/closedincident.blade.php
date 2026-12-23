@extends('pages.datatables')
@section('record-workflow-module', 'incident')
@section('record-workflow-title', 'Closed incidents')
@section('record-workflow-register', 'true')
@section('content')
<!doctype html>
<html lang="en">

<body>



    <!-- Page Content -->
    <div class="content" style="width:100%;">
        <!-- Dynamic Table Full -->
        <div class="block block-rounded">
            {{-- <div class="block-header">
                            <h3 class="block-title">Dynamic Table <small>Full</small></h3>
                        </div> --}}
            <div class="block-content block-content-full">
                <div class="scrollable" style="height:75vh; overflow-y:scroll;" id="content">
                    <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                        <table class="table table-bordered table-striped table-vcenter js-dataTable-full record-register-table" data-operational-register="incidents">
                            <thead>

                                <tr>
                                    <th data-orderable="false" data-searchable="false"></th>
                                    <th class="text-center" style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;" data-record-column="reference">Record ID</th>
                                    <th class="text-center" style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;" data-visible="false" data-record-legacy-reference>Report number</th>
                                    <th data-record-column="title">Incident title</th>
                                    <th style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;">Type</th>
                                    <th class="d-none d-sm-table-cell" style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;">Department</th>
                                    <th class="d-none d-sm-table-cell" style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;">&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbspArea&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp</th>

                                    <th style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;">Incident date</th>
                                    {{-- <th class="d-none d-sm-table-cell" style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;">Injured person</th> --}}
                                    <th class="d-none d-sm-table-cell" style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;">Added by</th>
                                    <th class="d-none d-sm-table-cell" style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;">Added on</th>
                                    <th class="d-none d-sm-table-cell" style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;">Status</th>
                                    <th class="d-none d-sm-table-cell" style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;">Investigation status</th>
                                    <th scope="col">Corrective actions</th>
                                    <th class="d-none d-sm-table-cell" style="font-size:10px;text-transform:capitalize; position:sticky;top:-1;" data-orderable="false" data-searchable="false">Actions</th>

                                </tr>
                            </thead>
                            <tbody>

                                @foreach($incidents as $incident)
                                <?php
                                    $injuredpersons=0;
                                    $today = Date("d/m/Y");
                                    $color = null ;
                                ?>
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
                                            @if(is_numeric($incident->department))
                                                @foreach($departments as $dep)
                                                @if($incident->department==$dep->id)
                                                    {{$dep->departmentname}}
                                                    @break
                                                @endif
                                                @endforeach
                                            @else
                                            {{$incident->department}}
                                            @endif
                                        </em>
                                    </td>
                                    <td class="" style="font-size:10px;">
                                        <em class="text-muted">{{$incident->area}}</em>
                                    </td>
                                    <td class="" style="font-size:10px;">
                                        <span class="record-date">{{ $incident->incidentdate ?: '—' }}</span>
                                    </td>
                                    {{-- <td class="" style="font-size:10px;">
                                           <em class="text-muted">{{$incident->injuredperson}}</em>
                                    </td> --}}
                                    <td class="" style="font-size:10px;">
                                        <em class="text-muted">{{$incident->addedby}}</em>
                                    </td>
                                    <td class="" style="font-size:10px;">
                                        <em class="text-muted">{{$incident->addeddate}}</em>
                                    </td>

                                    <td class="" style="font-size:12px;">
                                      <span class="badge badge-success">{{$incident->reviewed}}</span>
                                    </td>

                                    <td class="d-none d-sm-table-cell" style="font-size:12px;">
                                        @include('user.incident._quick-view-status', ['investigationOnly' => true])
                                    </td>

                                    <td>@include('user.incident._action-register-link')</td>
                                    <td class="register-row-actions">
                                        <button type="button" class="btn register-view-button" data-toggle="modal"
                                            data-id="{{ $incident->id }}" data-target="#viewModal{{ $incident->id }}"
                                            aria-haspopup="dialog" aria-label="View incident {{ $incident->report_no }}" title="View incident">
                                            <i class="far fa-eye" aria-hidden="true"></i>
                                        </button>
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
