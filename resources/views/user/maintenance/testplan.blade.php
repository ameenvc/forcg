@extends('pages.datatables')
@section('content')
@include('shared.forms.assets')
@include('shared.forms.field-feedback')
    <?php
    $data=[];
    $data1=[];
    $data3=[];
    ?>
    <input type="hidden" value="a3" id="tabselected">
    <div class="content cgbod-form risk-module-page module-form-workspace">
      <div class="assessment-connected-panel">
        @include('user.maintenance._workspace-header', ['maintenanceTitle' => 'Testing plans', 'maintenanceSection' => 'testing', 'maintenanceContext' => $dept])
        <div class="block block-rounded assessment-results-card">
            <div class="block-content block-content-full">
                @if(count($data2))
                    @include('shared.tables.legacy-register-export', ['exportField' => 'tvalue3'])
                @else
                    <p class="text-muted text-center py-3 mb-0">No records for this equipment type.</p>
                @endif
                <div class="module-register-scroll" id="content" @if(!count($data2)) hidden @endif>
                    <table class="table risk-module-table table-vcenter js-dataTable-full">

                        <thead>
                            <tr>
                                {{-- <th style="position:sticky;top:-1"></th> --}}
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1">S.No</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:10%;position:sticky;top:-1">Equipment&nbspID</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:10%;position:sticky;top:-1">Department</th>

                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 15%;position:sticky;top:-1">Equipment Type</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1">Location/area</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 15%;position:sticky;top:-1">Serial number</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Make/model</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Testing frequency</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:10%;position:sticky;top:-1">Status</th>

                                {{-- <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Actions</th> --}}
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no=0;?>
                            @foreach($data2 as $value)
                            <?php $rr=$value->id;?>
                            <tr>
                                {{-- <td><input class="checkbox" type="checkbox" id="{{ $value->id}}" name="id[]" ></td> --}}
                                <td class="text-center " style="font-size:10px;">{{$no=$no+1}}</td>
                                <td class="text-center " style="font-size:10px;">{{$value->equid }}</td>
                                <td class="text-center " style="font-size:10px;">{{$value->department }}</td>
                                <td class="font-w600" style="font-size:10px;">
                                    <a href="#" style="font-size:10px;">{{$value->type}}</a>
                                </td>
                                <td class="d-none d-sm-table-cell" style="font-size:10px;">
                                    <em class="text-muted" style="font-size:10px;">{{$value->location}}</em>
                                </td>
                                <td>
                                    <em class="text-center " style="font-size:10px;">{{$value->serial}}</em>
                                </td>
                                <td class="font-w600" style="font-size:10px;">
                                    <em class="text-center " style="font-size:10px;">{{$value->make}}</em>
                                </td>
                                <td>
                                    <em class="text-center " style="font-size:10px;">{{$value->testfreq}}</em>
                                </td>
                                <td class="d-none d-sm-table-cell" style="font-size:12px;">
                                    @if($value->teststatus=='Test Passed')
                                    @include('shared.tables.workflow-status', ['workflowStatus' => $value->teststatus, 'workflowTone' => 'success'])
                                    @elseif($value->teststatus=='Test Due')
                                    @include('shared.tables.workflow-status', ['workflowStatus' => $value->teststatus, 'workflowTone' => 'danger'])
                                    @elseif($value->teststatus=='Test Failed')
                                    @include('shared.tables.workflow-status', ['workflowStatus' => $value->teststatus, 'workflowTone' => 'active'])
                                    @elseif($value->teststatus=='Time for Test')
                                    @include('shared.tables.workflow-status', ['workflowStatus' => $value->teststatus, 'workflowTone' => 'warning'])
                                    @endif
                                </td>



                                {{-- <div class="dropdown ">
                                        <td class="font-w600 "class="text-center "style="font-size:10px;">



                                                        </td>

                                                        </div> --}}
                                <td>
                                    <button type="button" class="btn btn-primary" style="font-size:10px;width: 60px;" data-toggle="modal" data-id="{{ $value->id }}" data-target="#viewModal{{$value->id}}"><strong>View</strong> </button>
                                    <div id="viewModal{{$value->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h2 class="modal-title">Detailed View</h2>
                                                </div>
                                                <table class="table table-striped">
                                                    <tr>
                                                        <th style="width:70px">Equipment id</th>
                                                        <td>{{ $value->equid }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Department</th>
                                                        <td>{{ $value->department }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Equipment description</th>
                                                        <td><?php echo nl2br( $value->desc)?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Equipment type</th>
                                                        <td>{{ $value->type }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Location</th>
                                                        <td>{{ $value->location }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Serial number</th>
                                                        <td>{{ $value->serial }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Make/model</th>
                                                        <td>{{ $value->make}}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Testing frequency</th>
                                                        <td>{{$value->testfreq }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Tested by</th>
                                                        <td>{{ $value->testby}}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Last test date</th>
                                                        <td>{{ $value->lasttestdate }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Next test schedule</th>
                                                        <td>{{ $value->testschedule }}</td>
                                                    </tr>


                                                    <tr>
                                                        <th>Equipment condition</th>
                                                        <td>{{$value->testcondition }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Test report number</th>
                                                        <td>{{ $value->testno}}</td>
                                                    </tr>


                                                    <tr>
                                                        <th>Added by</th>
                                                        @if($value->addedby=='')
                                                        <td>admin</td>
                                                        @else
                                                        <td>{{$value->addedby}}</td>
                                                        @endif
                                                    </tr>
                                                    <tr>
                                                        <th>Added at</th>
                                                        <td>{{ $value->addedat}}</td>
                                                    </tr>
                                                </table>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-dark" style="font-size:10px;" data-dismiss="modal">Close</button>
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
        <!-- END Dynamic Table Full -->
    </div>
    <!--</div>
        </div> -->
    <!-- END Footer -->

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
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/maintenancemgmt">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="far fa-list-alt fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Total Equipment List
                                        </p>
                                    </div>
                                </a>
                                <!-- END Products -->
                            </div>
                            <div class="col-6">
                                <!-- Sales -->
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/maintenance/pmfolder">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="fas fa-address-card fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            PM Plan and Report
                                        </p>
                                    </div>
                                </a>
                                <!-- END Sales -->
                            </div>
                            <div class="col-6">
                                <!-- Payments -->
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/maintenance/testfolder">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="fas fa-calendar-check fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Test Plan
                                        </p>
                                    </div>
                                </a>
                                <!-- END Payments -->
                            </div>
                            <div class="col-6">
                                <!-- Sales -->
                                <a class="block block-rounded block-link-shadow bg-body mb-2" href="/user/maintenance/breakfolder">
                                    <div class="block-content text-center" style="height:130px">
                                        <i class="fas fa-check-circle fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Breakdown Maintenance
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
    </div>
    <!-- END Apps Modal -->
    @include('exporting.formaintenance')
@endsection
