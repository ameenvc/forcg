@extends('pages.datatables')
@section('content')
@include('shared.forms.assets')
@include('shared.forms.field-feedback')

    <input type="hidden" value="a1" id="tabselected">
    <!-- Page Content -->

    <div class="content cgbod-form risk-module-page module-form-workspace">
      <div class="assessment-connected-panel">
        @include('user.waste._workspace-header', ['wasteTitle' => 'Waste register', 'wasteSection' => 'register'])
        <!-- Dynamic Table Full -->
        <div class="block block-rounded assessment-results-card">
            <div class="block-content block-content-full">
                <a class="btn btn-primary mb-3" href="{{ url('/user/waste/addwastemaster') }}">Add waste item</a>
                @if(count($data))
                    @include('shared.tables.legacy-register-export')
                    <script defer src="{{ versionedCache('js/waste-register-export.js') }}"></script>
                @endif
                <div class="module-register-scroll" id="content">
                        @if(Session::has('msg'))
                            <div class="alert alert-success">
                                <a class="close" data-dismiss="alert">×</a>
                                {!!Session::get('msg')!!}
                            </div>
                        @endif
                        <!-- DataTables init on table by adding .js-dataTable-full class, functionality is initialized in js/pages/be_tables_datatables.min.js which was auto compiled from _es6/pages/be_tables_datatables.js -->
                        <table class="table risk-module-table table-vcenter js-dataTable-full">
                            <thead>
                                <tr>
                                    <th style="width: 5%;position:sticky;top:-1"></th>
                                    <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">S.No</th>
                                    <th class="text-center" style="font-size:10px;width:10%;text-transform:capitalize;position:sticky;top:-1">Item Code</th>
                                    <th class="text-center" style="font-size:10px;width:20%;text-transform:capitalize;position:sticky;top:-1">Item Name</th>
                                    {{-- <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Department</th> --}}
                                    {{-- <th class="text-center" style="font-size:10px;width:10%;text-transform:capitalize;position:sticky;top:-1">Responsibility</th> --}}
                                    <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1;width:10%;">Type</th>
                                    <th class="text-center" style="font-size:10px;width:5%;text-transform:capitalize;position:sticky;top:-1">Monthly Expected Quantity</th>
                                    <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Unit</th>
                                    <th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1;width:15%;">Disposal Method</th>
                                    <th class="text-center" style="font-size:10px;width:10%;text-transform:capitalize;position:sticky;top:-1">Agency</th>
                                    <!--<th class="text-center" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Posted By</th>-->
                                    <th class="d-none d-sm-table-cell" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">Actions</th>
                                    <th class="d-none d-sm-table-cell" style="font-size:10px;text-transform:capitalize;position:sticky;top:-1">View</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no=0;?>

                                @foreach($data as $value)
                                <?php $rr=$value->id; ?>
                                <tr>
                                    <td><input class="text-center font-size-sm" type="checkbox" id="{{ $value->id}}" name="id[]"></td>
                                    <td class="text-center " style="font-size:10px;height:30px;">{{$no=$no+1}}</td>
                                    <td class="text-center " style="font-size:10px;">{{ $value->waste_code}}</td>
                                    <td class="text-center " style="font-size:10px;">{{ $value->waste_name }}</td>
                                    {{-- <td class="text-center " style="font-size:10px;">
                                        @if(is_numeric($value->department))
                                         @foreach($departments as $dep)
                                             @if($value->department==$dep->id)
                                                 {{$dep->departmentname}}
                                                 @break
                                             @endif
                                         @endforeach
                                         @else
                                           {{ $value->department }}
                                         @endif
                                     </td>
                                     <td class="text-center " style="font-size:10px;">
                                     @if($value->responsibility==NULL)
                                       &nbsp;&nbsp;
                                     @else
                                         {{ $value->responsibility }}
                                     @endif
                                     </td> --}}
                                    <td class="text-center " style="font-size:10px;">{{ $value->waste_type }}</td>
                                    <td class="text-center " style="font-size:10px;">{{ $value->monthly_expected_qty }}</td>
                                    <td class="text-center " style="font-size:10px;">
                                    @if($value->unit=="Other")
                                      {{$value->unit_other}}
                                    @else
                                       {{$value->unit}}
                                    @endif
                                    </td>
                                    <td class="text-center " style="font-size:10px;">{{ $value->disposalMethod ? $value->disposalMethod->value : '-' }}</td>
                                    <td class="text-center " style="font-size:10px;">
                                    @if($value->agency==NULL)
                                    &nbsp;&nbsp;
                                    @else
                                       {{ $value->agency }}
                                    @endif
                                    </td>
                                   <!-- <td class="text-center" style="font-size:10px;">{{ $value->posted_by }}</td>-->


                                    <div class="dropdown font-size-sm">
                                        <td class="font-w600 font-size-sm">

                                            <button type="button" class="btn btn-primary dropdown-toggle" id="dropdown-default-primary" style="font-size:10px;width:80px;height:35px;" data-toggle="dropdown">Actions</button>
                                            <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark">
                                                <a href="{{ url('/user/waste/transferwasterequest?val='.$rr)}}" class="dropdown-item" style="font-size:10px;">Transfer Request</a>
                                            </div>

                                        </td>
                                    </div>

                                    <td>
                                        <button type="button" class="btn btn-primary" style="font-size:10px;width: 60px;" data-toggle="modal" data-id="{{  $value->id}}" data-target="#viewModal{{$value->id}}"><strong>View</strong> </button>

                                        <div id="viewModal{{$value->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h2 class="modal-title">Detailed View</h2>
                                                    </div>
                                                    <table class="table table-striped">

                                                        <tr>
                                                            <th style="width:70px">Department</th>
                                                            <td style="text-transform:capitalize">
                                                               @if(is_numeric($value->department))
                                                                    @foreach($departments as $dep)
                                                                        @if($value->department==$dep->id)
                                                                            {{$dep->departmentname}}
                                                                            @break
                                                                        @endif
                                                                    @endforeach
                                                                @else
                                                                    {{ $value->department }}
                                                                @endif
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th>Responsibility</th>
                                                            <td style="text-transform:capitalize">{{ $value->responsibility}}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Itemname</th>
                                                            <td style="text-transform:capitalize">{{ $value->waste_name}}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Itemcode</th>
                                                            <td style="text-transform:capitalize">{{ $value->waste_code}}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Type of Scrap</th>
                                                            <td style="text-transform:capitalize">{{$value->waste_type}}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Monthly Expected Quantity</th>
                                                            <td style="text-transform:capitalize">{{ $value->monthly_expected_qty }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Yearly Expected Quantity</th>
                                                            <td style="text-transform:capitalize">{{ $value->yearly_expected_qty }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Unit</th>
                                                            <td style="text-transform:capitalize">
                                                                @if($value->unit=="Other")
                                                                {{$value->unit_other}}
                                                                @else
                                                                {{$value->unit}}
                                                                @endif
                                                            </td>
                                                        </tr>

                                                        <tr>
                                                            <th>Agency</th>
                                                            <td style="text-transform:capitalize">{{ $value->agency}}</td>
                                                        </tr>
                                                     @if($value->agency_license!=NULL)
                                                        <tr>
                                                            <th>Agency License</th>
                                                            <td>
                                                                <div class="col-sm-8">
                                                                    <button type="button" class="btn btn-secondary btn-small" style="font-size:13px;width: 150px;" data-toggle="modal" data-id="{{ $value->id }}" data-target="#viewModal4{{$value->id}}"><strong>View Attachments</strong></button>
                                                                    <div id="viewModal4{{$value->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                                                        <div class="modal-dialog modal-lg">
                                                                            <div class="modal-content">
                                                                                <div class="modal-header">
                                                                                    <h3 class="modal-title">Attachments</h3>
                                                                                </div>
                                                                                <table class="table table-responsive table-hover table-bordered table-striped" style="font-size:100%;font-family: Arial, Helvetica, sans-serif">
                                                                                    <div class="row justify-content-center">
                                                                                        <thead>
                                                                                            <tr class="table-secondary">

                                                                                                <th>Agency License</th>
                                                                                                <th></th>
                                                                                            </tr>
                                                                                        </thead>

                                                                                        <tbody>
                                                                                            <tr>
                                                                                                <td style="font-size:15px;width: 100%;">{{ $value->agency_license}}</td>
                                                                                                <td><a style="margin-left:70px;font-size:11px;width: 80px;" class="btn btn-success" href="{{asset("storage/waste/" . rawurlencode($value->agency_license))}}" download="{{$value->agency_license}}">Download</a></td>
                                                                                            </tr>
                                                                                        </tbody>

                                                                                    </div>
                                                                                </table>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                            </td>
                                                        </tr>
                                                     @endif

                                                        <tr>
                                                            <th>Posted by</th>
                                                            <td>{{$value->posted_by}}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Posted date</th>
                                                            <td>{{date('d-m-Y',strtotime($value->created_at))}}</td>
                                                        </tr>



                                                    </table>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-dark" data-dismiss="modal">Close</button>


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
        {{-----------delete button for mr ------------}}
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
        <script>
            $("#del").click(function() {
                mess1 = "Are you sure?";
                x = confirm(mess1);
                if (x == true) {
                    mess2 = 'Waste Details will be deleted permanently,Press OK to continue.';
                    y = confirm(mess2);
                    if (y == true) {} else {
                        return false;
                    }
                } else {
                    return false;
                }
                var dataArr = new Array();
                if ($('input:checkbox:checked').length > 0) {
                    $('input:checkbox:checked').each(function() {
                        dataArr.push($(this).attr('id'));
                        // console.log(dataArr);
                        $.ajax({
                            type: 'get'
                            , url: "{{route('deletewaste')}}" + "?val=" + $(this).attr('id')
                            , success: function(response) {
                                // alert(response);
                                window.location.href = "{{url('/user/wastemgmt')}}";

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
        {{-----------edit button for mr ------------}}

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
                        , url: "{{route('editw')}}" + "?val=" + (all)
                        , success: function(response) {
                            // alert(response);

                            window.location.href = "{{route('editw')}}" + "?val=" + (all);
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
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/waste/register">
                                    <div class="block-content text-center">
                                        <i class="far fa-list-alt fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Waste Management
                                        </p>
                                    </div>
                                </a>
                                <!-- END Products -->
                            </div>
                            <div class="col-6">
                                <!-- Products -->
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/waste/register">
                                    <div class="block-content text-center">
                                        <i class="far fa-list-alt fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Waste / Scrap List
                                        </p>
                                    </div>
                                </a>
                                <!-- END Products -->
                            </div>
                            <div class="col-6">

                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/waste/transferrequest">
                                    <div class="block-content text-center">
                                        <i class="fas fa-clone fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Transfer Request
                                        </p>
                                    </div>
                                </a>

                            </div>

                                    <div class="col-6">
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/waste/analysis">
                                            <div class="block-content text-center">
                                                <i class="si si-wallet fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Analysis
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

    @section('sideitem')
    {{-- @foreach($mr as $mrs) --}}
    {{-- @if(Auth::user()->email==$mrs) --}}
    @if(Gate::allows('edit-waste') || Gate::allows('edit-all'))
    <div class="input-group input-group-sm ml-2">
        <button type="button" style="" class="btn btn-sm btn-dual" id="edit" value=id[]>
            <i class="fa fa-1x fa-edit" style="color:grey;"></i>
        </button>
    </div>
    @endif
    @if(Gate::allows('delete-waste') || Gate::allows('delete-all'))
    <div class="input-group input-group-sm ml-2">
        <button type="button" class="btn btn-sm btn-dual" id="del" value=id[]>
            <i class="fas fa-1x fa-trash" style="color:red;"></i>
        </button>
    </div>
    @endif
    {{-- @endif --}}
    {{-- @endforeach --}}
    @endsection



@endsection
