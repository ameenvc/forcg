@extends('pages.datatables')
@section('content')
@include('shared.forms.assets')
@include('shared.forms.field-feedback')
    <?php
    $data1=[];
    $data2=[];
    $data3=[];
    ?>
    <input type="hidden" value="a1" id="tabselected">
    <div class="content cgbod-form risk-module-page module-form-workspace">
      <div class="assessment-connected-panel">
        @include('user.maintenance._workspace-header', ['maintenanceTitle' => 'Equipment register', 'maintenanceSection' => 'equipment'])
        <div class="block block-rounded assessment-results-card">
            <div class="block-content block-content-full">
                <a class="btn btn-primary mb-3" href="{{ url('/user/maintenance/addtotal') }}">Add equipment</a>
                @if(count($data))
                    @include('shared.tables.legacy-register-export')
                @else
                    <p class="text-muted text-center py-3 mb-0">No equipment registered yet.</p>
                @endif
                <div class="module-register-scroll" id="content" @if(!count($data)) hidden @endif>
                    @if(session('msg'))<p class="alert alert-success" role="status">{{ session('msg') }}</p>@endif
                    <table class="table risk-module-table table-vcenter js-dataTable-full">

                        <thead>
                            <tr>
                                <th style="position:sticky;top:-1"></th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1">S.No</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:10%;position:sticky;top:-1">Equipment&nbspID</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:10%;position:sticky;top:-1">Department</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 20%;position:sticky;top:-1">Equipment Type</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1">Location/area</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1">Serial number</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1">Make/model</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1">Testing frequency</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 10%;position:sticky;top:-1">Preventive maintenance frequency</th>


                                {{-- <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Actions</th> --}}
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width: 5%;position:sticky;top:-1">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no=0;?>
                            @foreach($data as $value)
                            <?php $rr=$value->id;?>
                            <tr>
                                <td><input class="checkbox" type="checkbox" id="{{ $value->id}}" name="id[]"></td>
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
                                <td>
                                    <em class="text-center " style="font-size:10px;">{{$value->freq}}</em>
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
                                                    @if($value->readfreq!=NULL)
                                                    <tr>
                                                        <th>Reading frequency</th>
                                                        <td>{{$value->readfreq }}</td>
                                                    </tr>
                                                    @endif
                                                    @if($value->testfreq!=NULL)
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
                                                    @endif
                                                    @if($value->freq!=NULL)
                                                    <tr>
                                                        <th>Preventive maintenance frequency</th>
                                                        <td>{{$value->freq }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>PM by</th>
                                                        <td>{{ $value->pmby}}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Last PM date</th>
                                                        <td>{{ $value->pmdate }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Next PM schedule</th>
                                                        <td>{{ $value->schedule }}</td>
                                                    </tr>


                                                    <tr>
                                                        <th>Equipment condition</th>
                                                        <td> {{$value->condition }}</td>
                                                    </tr>
                                                    @endif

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
    @section('sideitem')

    <div class="input-group input-group-sm">
        <button type="button" class=" btn-sm btn-dual btn btn-default dropdown-toggle mr-0 mb-0" style="margin-left:390px; " data-toggle="dropdown">
            <i class="fa fa-file-alt fa-1x" style="color:grey;"></i>
        </button>
        <ul class="dropdown-menu" role="menu" style="width:20px;text-align:center;">
            <li> <button id="req" value=id[] style="width:150px;  font-size:10px;border:none;background-color:white;">Maintenance Request</button></li>

        </ul>
    </div>
    {{-- @foreach($mrs as $r) --}}
    {{-- @if(Auth::user()->email==$r) --}}
    @if(Gate::allows('edit-maintenance') || Gate::allows('edit-all'))
    <div class="input-group input-group-sm ml-2">
        <button type="button" class="btn btn-sm btn-dual" id="edit" value=id[]>
            <i class="fa fa-1x fa-edit" style="color:grey;"></i>
        </button>
    </div>
    @endif
    @if(Gate::allows('delete-maintenance') || Gate::allows('delete-all'))
    <div class="input-group input-group-sm ml-2">
        <button type="button" class="btn btn-sm btn-dual" id="del" value=id[]>
            <i class="fas fa-1x fa-trash" style="color:red;"></i>
        </button>
    </div>
    @endif
    {{-- @endif --}}
    {{-- @endforeach --}}
    @endsection
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <script>
        $("#req").click(function() {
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
                    , url: "{{route('maintenance')}}" + "?val=" + (all)
                    , success: function(response) {
                        // alert(response);

                        window.location.href = "{{route('maintenance')}}" + "?val=" + (all);
                        // console.log(response);

                    }
                    , error: function(response) {
                        alert(errResponse);
                    }
                });

            } else {
                alert('No Record Selected');
            }
        });

    </script>

    <script>
        $("#del").click(function() {
            var dataArr = new Array();
            if ($('input:checkbox:checked').length > 0) {
                $('input:checkbox:checked').each(function() {
                    dataArr.push($(this).attr('id'));
                    // console.log(dataArr);
                    $.ajax({
                        type: 'get'
                        , url: "{{route('deletemaintenance')}}" + "?val=" + $(this).attr('id')
                        , success: function(response) {
                            // alert(response);
                            window.location.href = "{{url('/user/maintenancemgmt')}}";
                            //  redirect('/user/doc/masterlist')->withData($data);
                        }
                        , error: function(response) {
                            alert(errResponse);
                        }
                    });
                });

            } else {
                alert('No Record Selected');
            }
        });

    </script>
    {{-- --------edit  button ------------}}
    <script>
        $("#edit").click(function() {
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
                    , url: "{{route('editmaintenance')}}" + "?val=" + (all)
                    , success: function(response) {
                        // alert(response);

                        window.location.href = "{{route('editmaintenance')}}" + "?val=" + (all);
                        // console.log(response);

                    }
                    , error: function(response) {
                        alert(errResponse);
                    }
                });

            } else {
                alert('No Record Selected');
            }
        });

    </script>




@endsection
