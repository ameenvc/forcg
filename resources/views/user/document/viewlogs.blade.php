@extends('pages.datatables')

@section('content')
<div class="content risk-module-page document-workspace" data-document-page="viewlogs" data-document-server-register>
@include('user.document.shared.header',['documentTitle'=>'Document master list'])
@if(session('msg'))
    <p class="alert alert-success" role="status">{{ session('msg') }}</p>
@endif

<div id="document-records" role="tabpanel" aria-labelledby="document-records-tab">
<div class="document-bulk-actions" data-document-bulk-actions><div class="dropdown"><button type="button" class="btn document-secondary dropdown-toggle" data-toggle="dropdown">Requests</button><div class="dropdown-menu dropdown-menu-right"><button type="button" id="change" class="dropdown-item">Request change</button><a class="dropdown-item" href="{{ route('doc.add') }}">Request new document</a><button type="button" id="delete" class="dropdown-item">Request removal</button></div></div>
@if(app(\App\Services\DocumentWorkspace::class)->canEdit(Auth::user()))<button type="button" class="btn document-secondary" id="edit">Edit selected</button>@endif
@if(app(\App\Services\DocumentWorkspace::class)->canDelete(Auth::user()))<button type="button" class="btn document-secondary" id="del">Delete selected</button>@endif
</div>


<link rel="stylesheet" href="{{ versionedCache('css/risk-tables.css') }}">
@php $data = $data2 = []; @endphp
<input type="hidden" value="a2" id="tabselected">
<section class="document-master-register" aria-label="Document register">
                    @include('user.document.shared.master-register-controls')
                    <div class="document-table-scroll" role="region" aria-label="Master List table" tabindex="0"><table class="table table-vcenter document-table risk-module-table" data-server-master-table>
                        <thead>
                            <tr>
                                <th style="position:sticky;top:-1"></th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:1%;position:sticky;top:-1">S.No</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:15%;position:sticky;top:-1">Document Number</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:20%;position:sticky;top:-1">Document</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:10%;position:sticky;top:-1">Revision Number</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:10%;position:sticky;top:-1">Revision Date</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:9%;position:sticky;top:-1">Type</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:1%;position:sticky;top:-1">Level</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:10%;position:sticky;top:-1">Department</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:19%;position:sticky;top:-1">Process Stage</th>
                                <th class="text-center" style="font-size:10px;text-transform:capitalize;width:5%;position:sticky;top:-1;z-index: 1">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $no=($data1->firstItem() ?? 1)-1;@endphp
                            @foreach($data1 as $value)
                            @php $rr=$value->id; $approvedRevision=$value->approvedRevision(); @endphp
                            <tr>
                                <td><input class="text-center " style="font-size:10px;" type="checkbox" id="{{ $value->id}}" name="id[]"></td>
                                <td class="text-center " style="font-size:10px;">{{$no=$no+1}}</td>
                                <td class="text-center " style="font-size:10px;">{{$value->docnumber }}</td>

                                <td class="font-w600 document-row-title" style="font-size:10px;">
                                    <a href="{{ route('doc.record',['master',$value->id]) }}">{{$value->document}}</a>
                                </td>
                                <td class="d-none d-sm-table-cell">{{ $approvedRevision['number'] ?? '—' }}</td>
                                <td class="d-none d-sm-table-cell">{{ \App\Helpers\DocumentDate::display($approvedRevision['date']) }}</td>
                                <td style="font-size:10px;">
                                    <em class="text-muted " style="font-size:10px;">{{$value->doctype ? $value->doctype->typename : $value->type}}</em>
                                </td>
                                <td style="font-size:10px;">
                                    <em class="text-muted " style="font-size:10px;">{{$value->level}}</em>
                                </td>
                                <td style="font-size:10px;">
                                    <em class="text-muted " style="font-size:10px;">
                                       @if(is_numeric($value->department))
                                        {{$value->departmentdetails? $value->departmentdetails->departmentname : ''}}
                                       @else
                                        {{$value->department}}
                                       @endif  
                                    </em>
                                </td>
                               
                                <td class="d-none d-sm-table-cell " style="font-size:12px;" data-search="{{ $value->status }}">
                                   @include('user.document.shared.stage', ['stage' => $value->status])
                                </td>

                                <td style="font-size:10px" class="text-left">
                                    <div class="btn-group m-auto d-flex justify-content-center">
                                        @if($value->sw)
                                        <a href="#" class="btn btn-sm btn-alt-primary" data-toggle="dropdown" data-placement="top" title="Actions" id="drop{{$value->id}}">
                                            <i class="fa fa-fw fa-ellipsis-v" style="font-size:10px;cursor:pointer"></i>
                                        </a>
                                        @else
                                        <button type="button" class="btn btn-sm btn-alt-primary document-icon-button" disabled aria-label="No document actions available" title="No actions available at this stage">
                                            <i class="fa fa-fw fa-ellipsis-v" aria-hidden="true"></i>
                                        </button>
                                        @endif
                                        <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-dropleft-outline-dark" id="dropdownMenu{{ $value->id }}">
                                            @php
                                              $current_user = $value->departmentdetails? $value->departmentdetails->hod : '';
                                            @endphp

                                            @if($current_user == Auth::user()->email)
                                            @if( $value->status=='Change Request Raised')
                                            <a href="{{ route('doc.creview', ["id" => $rr])}}" class="dropdown-item" style="font-size:10px;">HoD Review</a>
                                            @elseif($value->status=='Removal Request Raised')
                                            <a href="{{ route('doc.rreview', ["id" => $rr])}}" class="dropdown-item" style="font-size:10px;">HoD Review</a>
                                            @endif
                                            @endif                                       
                                           
                                            @if(in_array(Auth::user()->email,$doccontrollers) && $value->status=='Change Request Reviewed OK')
                                            <a href="{{ route('doc.masterreview', ["id" => $rr]) }}" class="dropdown-item" style="font-size:10px;">Review</a>
                                            @elseif(in_array(Auth::user()->email,$doccontrollers) && $value->status=='Removal Request Reviewed OK')
                                            <a href="{{ route('doc.removereview', ["id" => $rr])}}" class="dropdown-item" style="font-size:10px;">Review</a>
                                            @endif
                                           
                                            
                                            @if($value->postedby==Auth::user()->employeeid && ($value->status=='Change Request Reviewed Not OK' || $value->status == "Change Request Disapproved"))
                                            <a href="{{ route('doc.editchangerequest', ["id" => $rr]) }}" class="dropdown-item" style="font-size:10px;">Edit</a>
                                            <a href="{{ route('doc.deletechangerequest', ["id" => $rr]) }}" class="dropdown-item" style="font-size:10px;" onclick="return delconfirm()">Delete</a>
                                            @endif

                                            @if($value->postedby==Auth::user()->employeeid && ($value->status=='Removal Request Reviewed Not OK' || $value->status == "Removal Request Disapproved"))
                                            <a href="{{ route('doc.editremoverequest', ["id" => $rr]) }}" class="dropdown-item" style="font-size:10px;">Edit</a>
                                            <a href="{{ route('doc.deleteremoverequest', ["id" => $rr]) }}" class="dropdown-item" style="font-size:10px;" onclick="return delremconfirm()">Delete</a>
                                            @endif
                                        </div>

                                        <a href="#" class="btn btn-sm btn-alt-primary" data-id="{{ $value->id }}"
                                           data-toggle="modal" data-placement="top" title="View" data-target="#viewModal{{$value->id}}" data-document-full="{{ route('doc.record',['master',$value->id]) }}">
                                            <i class="far fa-eye text-center " style="font-size:10px;cursor:pointer" ></i>
                                        </a>
                                    </div>
                               
                                    <div id="viewModal{{$value->id}}" class="modal fade" tabindex="-1" role="dialog" aria-hidden="false">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h2 class="modal-title">Detailed View</h2>
                                                </div>
                                                <table class="table table-striped" style="font-size:15px;">
                                                    <tr>
                                                        <th style="width:90px">Department</th>
                                                        <td>
                                                            @if(is_numeric($value->department))
                                                                {{$value->departmentdetails? $value->departmentdetails->departmentname : ''}}
                                                            @else
                                                                {{$value->department}}
                                                            @endif  
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th>Document number</th>
                                                        <td>{{ $value->docnumber }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Document</th>
                                                        <td>{{ $value->document }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Type</th>
                                                        <td>{{ $value->doctype ? $value->doctype->typename : $value->type }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Level</th>
                                                        <td>{{ $value->level}}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Revision number</th>
                                                        <td>{{ $approvedRevision['number'] ?? '—' }}</td>
                                                    </tr>

                                                    <tr>
                                                        <th>Revision date</th>
                                                        <td>{{ \App\Helpers\DocumentDate::display($approvedRevision['date']) }}</td>
                                                    </tr>
                                                    @if($value->effective_date)
                                                    <tr>
                                                        <th>Effective date at registration</th>
                                                        <td>{{ \App\Helpers\DocumentDate::display($value->effective_date) }}</td>
                                                    </tr>
                                                    @endif
                                                    <tr>
                                                        <th>Added date</th>
                                                        <td>{{ \App\Helpers\DocumentDate::display($value->created_at) }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Reviewed date</th>
                                                        <td>{{ \App\Helpers\DocumentDate::display($value->reviewedat) }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Posted by(employee id)</th>
                                                        <td>{{ $value->postedby }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Status</th>
                                                        <td data-search="{{ $value->status }}"> @include('user.document.shared.stage', ['stage' => $value->status])</td>
                                                    </tr>
                                                    <tr>
                                                        <th>{{ $value->requestReasonLabel() }}</th>
                                                        <td>{!! nl2br(e($value->reason)) !!}</td>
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
                    </div><div class="document-server-pagination"><span>Showing {{ $data1->firstItem()??0 }}–{{ $data1->lastItem()??0 }} of {{ $data1->total() }} entries</span>{{ $data1->links('shared.tables.pagination') }}</div><p class="document-pagination-help">Selections apply to this page. Exports include every matching record (up to 1,000).</p>

</section>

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
                                <a class="block block-rounded block-link-shadow bg-body" href="{{ route('doc.home')}}">
                                    <div class="block-content text-center">
                                        <i class="far fa-list-alt fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm  mt-2 mb-3">
                                            Master List
                                        </p>
                                    </div>
                                </a>
                                <!-- END Products -->
                            </div>
                            <div class="col-6">
                                <!-- Sales -->

                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="{{ route('doc.register')}}">
                                    <div class="block-content text-center">
                                        <i class="fa fa-file-upload fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            DAR&nbspRegister
                                        </p>
                                    </div>
                                </a>
                                <!-- END Sales -->
                            </div>
                            <div class="col-6">
                                {{-- <br> --}}
                                <!-- Payments -->
                                <a class="block block-rounded block-link-shadow bg-body mb-1" href="{{ route('doc.history') }}">
                                    <div class="block-content text-center">
                                        <i class="fa fa-history fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm  mt-2 mb-3">
                                            History
                                        </p>
                                    </div>
                                </a>
                                <!-- END Payments -->
                            </div>
                            <div class="col-6">

                                <!-- Payments -->
                                <a class="block block-rounded block-link-shadow bg-body mb-2" href="{{ route('doc.files') }}">
                                    <div class="block-content text-center">
                                        <i class="fa fa-folder-open fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Document files
                                        </p>
                                    </div>
                                </a>
                                <!-- END Payments -->
                            </div>
                            <div class="col-6">

                                <!-- Payments -->
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="{{ route('doc.analysis')}}">
                                    <div class="block-content text-center">
                                        <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-0">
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

    @include('exporting.fordocumentmanagement')
    <!-- END Apps Modal -->



</div>

</div>


<script>
    let home_route = "{{ route('doc.home')}}";
    let remove_route = "{{ route('doc.remove',':id') }}";
    let change_route = "{{ route('doc.change',':id') }}";
    let document_delete_prepare = @json(route('doc.master.bulk-delete.prepare'));
    let document_delete_apply = @json(route('doc.master.bulk-delete'));
    let edit_route = "{{ route('doc.editdoc', ':id')}}";
</script>
<script src="{{ asset('js/document/viewlogs_script.js')}}?v={{ sha1_file(public_path('js/document/viewlogs_script.js')) }}"></script>
<script>
            function delconfirm() {

                mess1 = "Are you sure?";
                x = confirm(mess1);
                if (x == true) {
                    mess2 = 'Change Request datas will be deleted permanently,Press OK to continue.';
                    y = confirm(mess2);
                    if (y == true) {} else {
                        return false;
                    }
                } else {
                    return false;
                }
            }

            function delremconfirm() 
            {
                mess1 = "Are you sure?";
                x = confirm(mess1);
                if (x == true) {
                    mess2 = 'Removal Request  will be deleted permanently,Press OK to continue.';
                    y = confirm(mess2);
                    if (y == true) {} else {
                        return false;
                    }
                } else {
                    return false;
                }
                }



        </script>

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

            @foreach($documentNotifications as $value)

            @if($value->department==Auth::user()->deptid)
            @if($value->status=='Change Request Raised')
            <li>
                <a class="text-dark media py-2">
                    <div class="mr-2 ml-3">
                        <i class="fa fa-fw fa-check-circle"></i>
                    </div>
                    <div class="media-body pr-2">
                        <div class="font-w600">Change request raised</div>
                        <span class="font-w500 text-muted">Change request raised for document number {{$value->docnumber}}</span>
                    </div>
                </a>
            </li>
            @endif
            @if($value->status=='Removal Request Raised')
            <li>
                <a class="text-dark media py-2">
                    <div class="mr-2 ml-3">
                        <i class="fa fa-fw fa-check-circle text-danger"></i>
                    </div>
                    <div class="media-body pr-2">
                        <div class="font-w600">Removal request raised</div>
                        <span class="font-w500 text-muted">Removal request raised for document number {{$value->docnumber}}</span>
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
