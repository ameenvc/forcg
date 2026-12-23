@extends('pages.datatables')
@section('css_after')
<style>
    .status-red {
        color: #af1e1e;
        background-color: #f8d4d4;
        border-color: #fbeaea;
    }

    .disabled-link {
        pointer-events: none;
        color: #999;
        text-decoration: none;
    }

    .fill-svg {
        fill: #999;
    }
    .select2-results__options,
    .select2 {
        font-size: 12px;
    }

    .status-warning {
        color: #af6f1e;
        background-color: #fbdece;
        border-color: #fbf4ea;
    }

    .status-gray {
        color: #737373;
        background-color: #e6e6e6;
        border-color: #fbf4ea;
    }
    .status-blue {
        color: #25499c;
        background-color: #d9e2f6;
        border-color: #d9e2f6;
    }

    .status-success {
        color: #176044;
        background-color: #e0edcf;
        border-color: #bff0dd;
    }

    .status {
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
    .breadcrumb > li + li:before {
        display: none !important;
    }
    .breadcrumb {
        font-size: 15px;
        padding: 0.75rem 1.25rem;
        background: #F6F7F9;
        border-bottom-right-radius: 0;
        border-bottom-left-radius: 0;
    }
    .breadcrumb li:first-child {
        font-size: 1rem;
        text-transform: uppercase;
    }
    .breadcrumb li:last-child {
        font-size: 1rem;
        color: gray;
    }
    .breadcrumb-slash >li+li:before {
        display: none !important;
    }
</style>
@endsection
@section('complianceBulk')
    @if(Gate::any(['edit-compliance', 'delete-compliance']))
        @component('shared.record-management-menu')
            @can('edit-compliance')
                <button type="button" class="module-record-management-action" id="edit" value="C_id[]"><i class="fa fa-edit" aria-hidden="true"></i> Edit</button>
            @endcan
            @can('delete-compliance')
                <button type="button" class="module-record-management-action module-record-management-danger" id="del" value="C_id[]"><i class="fa fa-trash" aria-hidden="true"></i> Delete</button>
            @endcan
        @endcomponent
    @endif
@endsection
@section('content')
<div class="content risk-module-page compliance-workspace compliance-register-page" data-compliance-page="legal" data-compliance-page-filtered="{{ request()->route('type')?'true':'false' }}">




    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.3/css/responsive.bootstrap.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.3/js/dataTables.responsive.js">
    {{--<link rel="stylesheet" href="{{ asset('css/workflow.css') }}">--}}
    <link rel="stylesheet" href="{{ asset('css/register_filter.css') }}">
    <style>
        .headingselect {
            white-space: break-spaces;
            line-height: 1rem;
        }
        .scrollable {
                height: 100%;
                overflow-x: scroll;
                overflow-y: scroll;
            }
        #content{
            height:500px !important;
        }
        .note-editable{
            height:250px !important;
        }
    </style>
    <script src="{{ asset('js/jquery.min.js') }}"></script>
    <script src="{{ asset('js/plugins/summernote/summernote-bs4.min.js') }}"></script>




    <?php
    $data1=[];
    $data2=[];
    ?>
    <input type="hidden" value="a1" id="tabselected">
    @include('user.compliance.shared.header', ['complianceTab'=>'legal','complianceTitle'=>'Legal register','complianceSubtitle'=>'Track legal requirements, compliance status and responsibilities.','complianceForm'=>false])
@if(request()->route('type') === 'compliance-gaps')
<div class="compliance-record-filter"><strong>Partially complied and not complied</strong><a href="{{ route('compliance.register') }}">Clear status filter</a></div>
@endif
@if(request()->filled('record_status'))
<div class="compliance-record-filter"><strong>Status: {{ request('record_status') }}</strong><a href="{{ route('compliance.register') }}">Clear status filter</a></div>
@endif
<div class="content" style="width:100%;">

        <div class="block block-rounded" >
            <div class="block-content block-content-full">

@component('user.compliance.shared.register-toolbar',['registerKind'=>'legal'])
<nav class="compliance-status-tabs" aria-label="Legal register status summaries"><a href="{{ route('compliance.register') }}" @if(!request()->route('type'))aria-current="page"@endif>All <span>{{ array_sum($registerCounts??[]) }}</span></a>@foreach(['not-complied'=>'Not Complied','partially-complied'=>'Partially Complied'] as $value=>$label)<a data-tone="{{ $value==='not-complied'?'danger':'warning' }}" href="{{ route('compliance.register',['type'=>$value]) }}" @if(request()->route('type')===$value)aria-current="page"@endif>{{ $label }} <span>{{ $registerCounts[$label]??0 }}</span></a>@endforeach</nav>
@endcomponent
                <div class="scrollable table-responsive" id="content">
                    <table class="table table-bordered table-striped table-vcenter js-dataTable-full" id="tabledata" data-length-menu="[10,25,50,100]">
                        @if(count($errors) >0 )
                            @foreach($errors->all() as $error)
                            <div class='alert alert-warning'>
                                {{ $error }}
                            </div>
                            @endforeach
                        @endif


                        <thead><tr>
<th scope="col" class="compliance-select-cell" data-orderable="false" data-register-selection-heading><span class="sr-only">Select legal requirements</span></th>
<th scope="col" class="compliance-id-cell" data-orderable="false">Legal ID</th>
<th scope="col" class="compliance-requirement-cell" data-orderable="false">Legal requirement</th>
<th scope="col" class="compliance-authority-cell" id="authorityselectdata" data-orderable="false">Regulatory authority</th>
<th scope="col" class="compliance-document-cell" id="issueselectdata" data-orderable="false">Legal document</th>
<th scope="col" class="compliance-department-cell" id="deptselectdata" data-orderable="false">Department</th>
<th scope="col" class="compliance-responsible-cell" id="responsibleselectdata" data-orderable="false">Responsible person</th>
<th scope="col" class="compliance-status-cell" id="statusselectdata" data-orderable="false">Status</th>
<th scope="col" class="compliance-actions-cell" data-orderable="false">Actions</th>
</tr></thead>
                        <tbody>
                            <?php
                                $today = Date("Y-m-d");
                                $statusArray = [
                                    'Under Review', 'Awaiting Compliance Evaluation', 'Complied, Under Review',
                                    'Not Complied, Under Review', 'Partially Complied, Under Review',
                                    'Need improvement', 'Compliance Evaluation due'
                                ];
                            ?>
                            @foreach($data as $value)
                            @php $legalReference=\App\Services\ComplianceWorkspace::legalReference($value); @endphp
                            <tr data-compliance-id="{{ $value->Cid }}">
<td class="compliance-select-cell width-5"><input class="checkbox" type="checkbox" style="font-size:10px;" id="{{ $value->Cid}}" name="C_id[]" aria-label="Select legal requirement {{ $legalReference }}"></td>
<td data-legal-reference="{{ $legalReference }}" class="compliance-id-cell text-center" data-search="{{ $legalReference }}">@include('shared.record-reference',['reference'=>$legalReference,'referenceUrl'=>route('user.compliance.detail',$value->Cid),'referenceTitle'=>'Open '.$legalReference])</td>
<td style="font-size:10px;" class="compliance-requirement-cell text-center">
                                    <a class="compliance-requirement-title compliance-table-title" title="{{ $value->regulation }}" href="{{ route('user.compliance.detail', $value->Cid) }}">
                                        <span>{{ $value->regulation }}</span>
                                    </a>
                                </td>
<td style="font-size:10px;" class="compliance-authority-cell text-center">
                                    <span class="register-cell-text" title="{{ $value->regulatory ? $value->regulatory->name : $value->authority }}">{{ $value->regulatory ? $value->regulatory->name : $value->authority }}</span>
                                </td>
<td style="font-size:10px;" class="compliance-document-cell text-center">
                                    <span class="register-cell-text" title="{{ $value->legalDocuments ? $value->legalDocuments->name : $value->issue }}">{{ $value->legalDocuments ? $value->legalDocuments->name : $value->issue }}</span>
                                </td>
<td style="font-size:10px;" class="compliance-department-cell text-center">
                                    @php $department_name_column = $value->dep ? $value->dep->departmentname : "—" ; @endphp
                                    <span class="register-cell-text" title="{{ $department_name_column }}">{{ $department_name_column }}</span>
                                    <span style="display: none;">{{ "d_".$department_name_column."_e" }}</span>
                                </td>
<td class="compliance-responsible-cell" data-search="{{ $value->responsible?$value->responsible->name:'' }}">
                                    @include('user.compliance.shared.person',['person'=>$value->responsible])
                                </td>
<td class="compliance-status-cell text-center" style="font-size:13px;">

                                    @include('shared.tables.workflow-status', ['workflowStatus' => app(\App\Services\ComplianceWorkspace::class)->label($value->comp_status)])

                                </td>
<td class="compliance-actions-cell">
                                        <div class="btn-group m-auto d-flex justify-content-center">
                                            <a href="#" class="btn btn-sm btn-alt-primary" data-toggle="dropdown" data-placement="top" title="Actions" id="drop{{$value->Cid}}">
                                                <i class="fa fa-fw fa-ellipsis-v" style="font-size:10px;cursor:pointer"></i>
                                            </a>
                                            <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark" id="dropdownMenu{{ $value->Cid }}">
                                                @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->compliance($value, Auth::user()), 'workflowActionClass' => 'dropdown-item'])
                                                @if(in_array(Auth::user()->email, $coordinatorsArray))
                                                    <a href="{{ route('user.compliance.change_responsibility', ['id' => $value->Cid ])}}" class="dropdown-item" style="font-size:10px;">
                                                        <i class="fas fa-edit" style="font-size:10px;"></i><span class="ml-1">Responsibility change</span>
                                                    </a>
                                                    <a href="#" class="dropdown-item" style="font-size:10px;" onclick="changeCoordinator('{{$value->Cid}}','{{$value->legal_coordinator??''}}')">
                                                        <i class="fa fa-user-edit" style="font-size:10px;"></i><span class="ml-1">Change Legal Coordinator</span>
                                                    </a>
                                                @endif

                                                {{-- Need to confirm for added by user--}}
                                                @if(Gate::allows('delete-compliance'))
                                                    <button type="button" class="dropdown-item" style="font-size:10px;" onclick="deleteRecord('{{ $value->Cid }}')">
                                                        <i class="fas fa-trash" style="font-size:10px;"></i><span class="ml-1">Delete</span>
                                                    </button>
                                                @endif
                                                @if($value->Hidden=='1')
                                                    <a href="{{ url('/user/compliance/unhide?val='.$value->Cid)}}" class="dropdown-item" onclick="return confirm('Are you sure to unhide?')" style="font-size:10px;">
                                                        <i class="fa fa-eye" style="font-size:10px;"></i><span class="ml-1">Unhide</span>
                                                    </a>
                                                @elseif($value->Hidden=='0')
                                                    <a href="{{ url('/user/compliance/hide?val='.$value->Cid)}}" class="dropdown-item" onclick="return confirm('Are you sure to hide ?')" style="font-size:10px;">
                                                        <i class="fa fa-eye-slash" style="font-size:10px;"></i><span class="ml-1">Hide</span>
                                                    </a>
                                                @endif
                                                <a href="{{url('user/compliance/choosevisibility?val='.$value->Cid)}}" class="dropdown-item" style="font-size:10px;">
                                                    <i class="fa fa-eye" style="font-size:10px;"></i><span class="ml-1">Choose visibility</span>
                                                </a>
                                                {{-- Add License/Permits Done --}}
                                                <a href="#" class="dropdown-item {{ in_array($value->comp_status,$statusArray) ||  $value->comp_status === 'Not Complied' ? 'disabled-link' : '' }}" style="font-size:10px;" data-toggle="modal"  data-target="#addLicensetModal" title="Add License / Permits" onclick="complidvalue('{{$value->Cid}}','{{ $value->auth_id }}')">
                                                    <i class="fas fa-plus" style="font-size:10px;"></i><span class="ml-1">Add License / Permits</span>
                                                </a>

                                            </div>
                                            <a href="{{ route('user.compliance.detail', $value->Cid) }}" class="btn btn-sm btn-alt-primary" data-compliance-preview data-toggle="tooltip" data-placement="top" title="View legal requirement" aria-label="View legal requirement">
                                                <i class="far fa-eye text-center " style="font-size:10px;cursor:pointer"></i>
                                            </a>

                                        </div>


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
    <!-- Add LicenseLicense / Permits -->
    <div class="modal fade scrollable" id="addLicensetModal" tabindex="-1" role="dialog" aria-labelledby="addLicensetModallLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add License / Permits</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="alert alert-success" id="successBtn" style="display:none;font-size:12px;">License / Permits added successfully!</div>
                <ul class="alert alert-danger" id="dangerBtn" style="display:none;font-size:12px;"></ul>
                <form id="form_id" enctype="multipart/form-data" method="post">
                    @csrf
                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="name" class="col-sm-12 col-form-label" style="font-size:12px;">License/Permit Name <span style="color:red">*</span>
                                </label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="text" name="name" id="name" required placeholder="Enter License/Permit Name" style="font-size:12px;">
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="name" class="col-sm-12 col-form-label" style="font-size:12px;">License Number <span style="color:red">*</span>
                                </label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="text" name="licensenumber" id="licensenumber" required placeholder="Enter License Number" style="font-size:12px;">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="expirydate" class="col-sm-12 col-form-label" style="font-size:12px;">Expiry Date <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="date" name="expirydate" id="expirydate" required style="font-size:12px;">
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="expirydate" class="col-sm-12 col-form-label" style="font-size:12px;">Effective Date</label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="date" name="effdate" id="effdate" style="font-size:12px;">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="responsible" class="col-sm-12 col-form-label" style="font-size:12px;">Responsible Person <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <select data-people-select class="js-select2 form-control selectm select_responsible" name="responsible[]" id="responsible" style="font-size: 12px;width:100%;" multiple required>
                                        @if(count($users)>0)
                                        @foreach($users as $user)
                                        <option value="{{$user->id}}"> {{$user->name}}</option>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="frequency" style="font-size:12px;">Email reminder for Renewal (Near to expiry)<span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <select data-email-reminder-choices class="form-control selectm select_frequency" style="font-size:12px;width: 100%;" id="frequency" name="frequency[]" data-placeholder="Choose frequencies" multiple>
                                        <option value="Weekly" style="font-size:13px;">Weekly</option><br>
                                        <option value="Every 5 Days" style="font-size:13px;">Every 5 days</option><br>
                                        <option value="Every 2 Days" style="font-size:13px;">Every 2 days</option><br>
                                        <option value="Daily" style="font-size:13px;">Daily</option><br>
                                    </select>
                                </div>
                            </div>
                            <input type="hidden" name="auth_id" id="auth_id" value="">
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-12">
                                <label for="renewal" class="col-sm-12 col-form-label" style="font-size:12px;">Renewal Requirements</label>
                                <div class="col-sm-12">
                                    <textarea class="form-control js-summernote" style="font-size:12px;" name="renewal" id="renewal" ></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-12">
                                <label for="associated" class="col-sm-12 col-form-label" style="font-size:12px;">Associated Regulations</label>
                                <div class="col-sm-12">
                                    <textarea class="form-control js-summernote" style="font-size:12px;" name="associated" id="associated"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="file" class="col-sm-12 col-form-label" style="font-size:12px;">File <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <input class="form-control" style="font-size:12px;" type="file" name="document[]" id="document" required multiple>
                                </div>
                            </div>
                            <input type="hidden" name="compl_id" id="compl_id" value="">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal"
                            style="font-size:12px">Close</button>
                        <button type="button" class="btn btn-primary" style="font-size:12px" onclick="saveLicense()">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--End License  -->
    {{-- --------delete request button for mr --}}

    <!--  --------delete request button   -->
    <script src="{{ asset('js/jquery.min.js') }}"></script>
    <script>
        var attachment_route = "{{ route('compliance.getAttachment',": id ")}}";
        $("#del").click(function() {
            var dataArr = new Array();
            if ($('.checkbox:checked').length > 0) {
                $('.checkbox:checked').each(function() {
                    dataArr.push($(this).attr('id'));
                    $.ajax({
                        type: 'get'
                        , url: "{{route('deletecompliance')}}" + "?val=" + $(this).attr('id')
                        , success: function() {
                            window.location.href = "{{url('/user/compliancemgmt')}}";
                        }
                        , error: function(response) {
                            console.log(response);
                        }
                    });
                });

            } else {
                alert('No Record Selected');
            }
        });

        function deleteRecord(id) {

            $.ajax({
                type: 'get'
                , url: "{{route('deletecompliance')}}" + "?val=" + id
                , success: function() {
                    window.location.href = "{{url('/user/compliancemgmt')}}";
                }
                , error: function(err) {
                    console.log(err);
                }
            });
        }


        function autoResizeDiv(height) {
            document.getElementById('content').style.height = (height) + 'px';
        }
        window.onresize = autoResizeDiv;
        autoResizeDiv(window.innerHeight - 100);

    </script>
    {{-----------edit button ------------}}


    <script>
        $("#edit").click(function() {
            var dataArr = new Array();
            var group = new Array();
            var d;
            var all;
            if($('.checkbox:checked').length > 0) {
                $('.checkbox:checked').each(function() {
                    dataArr.push($(this).attr('id'));
                    all = "" + dataArr;
                    group.push(all); // push all checkbox values into an array
                });
                $.ajax({
                    type: 'get'
                    , url: "{{route('editcompliance')}}" + "?val=" + (all)
                    , success: function(response) {
                        window.location.href = "{{route('editcompliance')}}" + "?val=" + (all);
                    }
                    , error: function(response) {
                        console.log(response);
                    }
                });
            } else {
                alert('No Record Selected');
            }
        });

    </script>
    <script>
        function getAttachment(id) {
            $.ajax({
                url: attachment_route.replace(':id', id)
                , type: 'get'
                , data: {
                    id: id
                }
                , dataType: "json"
                , success: function(response) {
                    if (response.data != null) {
                        var fil_path = "/storage/compliance_files/";
                        var fullUrl = fil_path + response.data
                        $('#actionFile').html(response.data)
                        $('#actionDownloadButton').html(
                            "<a style='margin-left:70px;font-size:11px;width: 80px;' class='btn btn-success' id='downloadFile' download='" + response.data + "'>Download</a>"
                        )
                        $('#downloadFile').attr('href', fullUrl);
                        $('#viewModal5').modal('show');
                    } else {
                        $('#actionFile').html('<span>No File</span>');
                        $('#downloadFile').css('display', 'none');
                        $('#viewModal5').modal('show');
                    }
                }
            });
        }

    </script>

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
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/compliancemgmt">
                                    <div class="block-content text-center">
                                        <i class="far fa-list-alt fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            <br />
                                            Register
                                        </p>
                                    </div>
                                </a>
                                <!-- END Products -->
                            </div>
                            <div class="col-6">
                                <!-- Sales -->
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/compliance/myactions">
                                    <div class="block-content text-center">
                                        <i class="fas fa-clone fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            <br>My Actions
                                        </p>
                                    </div>
                                </a>
                                <!-- END Sales -->
                            </div>
                            <div class="col-6">
                                <!-- Payments -->
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href='/user/compliance/companalysis'>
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
    <div id="viewModal5" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Attachment
                    </h3>
                </div>
                <table class="table table-responsive table-hover table-bordered table-striped" style="font-size:100%;font-family: Arial, Helvetica, sans-serif">
                    <div class="row justify-content-center">
                        <thead>
                            <tr class="table-secondary">
                                <th>S.No</th>
                                <th>Attachment</th>
                                <th></th>
                            </tr>
                        </thead>
                        <?php $sno = 0;
                    ?>
                        <tbody>
                            <tr>
                                <td style="font-size:10px;">
                                    {{ $sno = $sno + 1 }}
                                </td>
                                <td style="font-size:15px;width: 100%;" id="actionFile">
                                    <span></span>
                                </td>
                                <td id="actionDownloadButton">

                                </td>
                            </tr>
                        </tbody>
                    </div>
                </table>
            </div>
        </div>
    </div>
    <!-- END Apps Modal -->
    {{-- Change Legal Coordinator Modal --}}
    <div id="ChangeLegalCoordinatorModal" class="modal fadebd-example-modal-md" aria-labelledby="ChangeLegalCoordinatorModalLabel" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <div class="block-header bg-primary-dark">
                    <h3 class="block-title text-white">Change Legal Coordinator</h3>
                    <div class="block-options">
                        <button type="button" class="btn-block-option" data-dismiss="modal" aria-label="Close">
                            <i class="fa fa-fw fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="alert alert-success" id="successBtnCoordinator" style="display:none;font-size:12px;">Legal Coordinator has been successfully changed!</div>
                <ul class="alert alert-danger" id="dangerBtnCoordinator" style="display:none;font-size:12px;"></ul>
                <form id="form_id" method="post" onsubmit="event.preventDefault(); changeCoordinatorSubmit();">
                    @csrf
                    <div class="modal-body m-body p-2">
                        <div class="row">
                            <div class="form-group col-sm-12">
                                <label for="type" class="col-sm-12 col-form-label text-black" style="font-size:12px;">Legal Compliance Reviewer <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <input type="hidden" class="form-control" style="font-size: 13px;" id="compliance_id" name="compliance_id" value="">
                                    <select data-people-select class="form-control" id="legalCoordinator" name="legalCoordinator" required style="font-size:13px;width:100%;" data-placeholder="Select Legal Coordinator">
                                        <option></option>
                                        @if(count($legalCoordinators)> 0 )
                                            @foreach($legalCoordinators as $value)
                                                <option value="{{$value->id}}" style="font-size:13px;"> {{ $value->name }}</option><br>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="reset" class="btn btn-secondary" style="font-size:12px" id="resetCoordinatorModal">Reset</button>
                        <button type="submit" class="btn btn-primary" style="font-size:12px">Change</button>
                    </div>
                </form>

            </div>
        </div>
    </div>
    {{-- End Change Legal Coordinator Modal --}}

    <script src="{{ asset('js/jquery.min.js') }}"></script>
    @if(session('success_email_resubmit'))
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            fetch("{{ route('user.compliance.send_add_compliance_emails') }}?id={{ session('Cid')}}&type=resubmit")
                .then(response => console.log("Email sending triggered in Resubmit"));
        });
    </script>
    @endif

</div>
@endsection
@section('javascript')
<script>
    function complidvalue(comp_id,auth_id){
        document.getElementById('compl_id').value=comp_id;
        document.getElementById('auth_id').value=auth_id;
    }
    function saveLicense() {
        var error_selector = $('#dangerBtn');
        var success_selector = $('#successBtn');

        function showError() {
            success_selector.addClass('d-none');
            success_selector.removeClass('d-block');

            error_selector.addClass('d-block');
            error_selector.removeClass('d-none');
        }

        function showSuccess() {
            success_selector.addClass('d-block');
            success_selector.removeClass('d-none');

            error_selector.addClass('d-none');
            error_selector.removeClass('d-block');
        }
        var formData = new FormData();
        formData.append('name', $('#name').val());
        formData.append('licensenumber', $('#licensenumber').val());
        formData.append('expirydate', $('#expirydate').val());
        formData.append('effdate', $('#effdate').val());
        formData.append('renewal', $('#renewal').val());
        formData.append('associated', $('#associated').val());
        formData.append('compl_id', $('#compl_id').val());
        formData.append('auth_id', $('#auth_id').val());
        var files = $('#document')[0].files;
        for (var i = 0; i < files.length; i++) {
            formData.append('document[]', files[i]);
        }
        var selectedValues = $('#responsible').val();
        if (Array.isArray(selectedValues)) {
            for (var i = 0; i < selectedValues.length; i++) {
                formData.append('responsible[]', selectedValues[i]);
            }
        } else if (selectedValues !== null) {
            formData.append('responsible[]', selectedValues);
        }
        var freq = $('#frequency').val();
        if (Array.isArray(freq)) {
            for (var i = 0; i < freq.length; i++) {
                formData.append('frequency[]', freq[i]);
            }
        } else if (freq !== null) {
            formData.append('frequency[]', freq);
        }
        $.ajax({
            url: "{{ route('user.compliance.addlicensepermit') }}",
            headers: {
                'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content'),
                'accept': 'application/json'
            },
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.error != null) {
                    showError();
                    error_selector.empty();
                    $.each(response.error, function(index, errorMessage) {
                        error_selector.append(`<li>${errorMessage}</li>`);
                    });
                } else {
                    showSuccess();
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                }
            },
            error: function(err) {
                showError();

                if (err.status === 500) {
                    error_selector.empty().append(
                        `<li>Some server errors happened, we are trying to fix them soon.</li>`
                    )
                } else if (err.status === 422) {
                    for (let i in err.responseJSON.errors) {
                        error_selector.empty().append(`<li>${err.responseJSON.errors[i]}</li>`)
                    }
                }
            }
        });
    }
</script>

@php
 $headerFilterOptions=$headerFilterOptions??['people'=>explode(',',$allusernames),'statuses'=>explode('_',$allstatuslist),'documents'=>explode(',',$allissueslist),'authorities'=>explode(',',$allauthoritieslist),'departments'=>explode(',',$alldeptnames)];
 $complianceHeaderFilters=[
 ['#responsibleselectdata','all_user_dropdown','Responsible person',$headerFilterOptions['people']],
 ['#statusselectdata','status_dropdown','Status',$headerFilterOptions['statuses']],
 ['#issueselectdata','issue_dropdown','Legal document',$headerFilterOptions['documents']],
 ['#authorityselectdata','authority_dropdown','Regulatory authority',$headerFilterOptions['authorities']],
 ['#deptselectdata','dept_dropdown','Department',$headerFilterOptions['departments']]
 ];
@endphp
<script>
    $("#tabledata").one("preInit.dt", function() {
        const table = $('#tabledata').DataTable();
        const filters = @json($complianceHeaderFilters);
        filters.forEach(function(config) {
            const [header,id,label,values] = config;
            const select = document.createElement('select');
            select.id=id; select.className='headingselect register-header-filter';
            select.setAttribute('aria-label','Filter by '+label.toLowerCase());
            select.append(new Option(label,''));
            [...new Set(values.map(value=>value.trim()).filter(Boolean))].sort().forEach(value=>select.append(new Option(value,value)));
            $(header).empty().append(select);
            $(select).on('change',function() {
                const value=select.value, escaped=$.fn.dataTable.util.escapeRegex(value);
                const expression=!value?'':id==='dept_dropdown'?'d_'+escaped+'_e':'^'+escaped+'$';
                table.column(header).search(expression,true,false).draw();
                select.classList.toggle('is-filtered',Boolean(value));
            });
        });
    });
</script>
<script>
    function changeCoordinator(id,coordinator=null) {
        $('#compliance_id').val(id);
        if(coordinator){
            $('#legalCoordinator').val(coordinator).trigger('change');
        }
        $('#legalCoordinator').select2();
        $('#ChangeLegalCoordinatorModal').modal('show');
    }
    $('#resetCoordinatorModal').on('click', function() {
        $('#legalCoordinator').val(null).trigger('change');
    });
    var error_selector_coordinator = $("#dangerBtnCoordinator");
    function showSuccessCoordinator() {
        $("#successBtnCoordinator").show();
        $("#dangerBtnCoordinator").hide().empty();
    }

    function showErrorCoordinator() {
        $("#dangerBtnCoordinator").show();
        $("#successBtnCoordinator").hide();
    }
    //Form Submission with AJAX for Adding Regulatory Authority
    function changeCoordinatorSubmit() {
        $compliance_id = $('#compliance_id').val();
        $legalCoordinator = $('#legalCoordinator').val();
        // Proceed with AJAX submission
        Swal.fire({
            title: 'Are you sure?',
            text: 'Are you sure to change the legal coordinator?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, change it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: window.location.origin + '/user/compliance/change-legal-coordinator',
                    headers: {
                        'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content'),
                        'accept': 'application/json'
                    },
                    type: 'POST',
                    data: {
                        'compliance_id': $compliance_id,
                        'legalCoordinator': $legalCoordinator
                    },
                    beforeSend: function() {
                        let $btn = $('#form_id').find('button[type="submit"]');
                        $btn.prop('disabled', true).html(
                            '<span class="spinner-border spinner-border-sm mr-2"></span>Changing...'
                        );
                    },
                    complete: function() {
                        let $btn = $('#form_id').find('button[type="submit"]');
                        $btn.prop('disabled', false).html('Change');
                    },
                    success: function(response) {
                        if (response.status === 200) {
                            showSuccessCoordinator();
                            setTimeout(() => {
                                $('#ChangeLegalCoordinatorModal').modal('hide');
                                $("#successBtn").hide();
                                $('#legalCoordinator').val(null).trigger('change');
                                window.location.reload();
                            }, 700);
                        } else {
                            showErrorCoordinator();
                            error_selector_coordinator.html(`<li>${response.message}</li>`);
                        }
                    },
                    error: function(err) {
                        showErrorCoordinator();
                        error_selector_coordinator.empty();
                        if (err.status === 422) {
                            $.each(err.responseJSON.errors, function(key, value) {
                                error_selector_coordinator.append(`<li>${value}</li>`);
                            });
                        }
                        else {
                            error_selector_coordinator.append(`<li>${err.responseJSON?.message || 'Server error occurred.'}</li>`);
                        }
                    }
                });
            }
        });
        return false;
    }
</script>
<script>
    $('.select_responsible').select2();
</script>

@endsection