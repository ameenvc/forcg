@extends('layouts.backend')
@section('content')
<div class="content risk-module-page document-workspace" data-document-page="masterreview">
@include('user.document.shared.header',['documentTitle'=>'Review change request'])
@include('user.document.shared.request-workflow')

<!doctype html>
<html lang="en">
<body>
    <!-- Hero -->
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center" style="height:0px;">

                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Document Management</li>
                        <li class="breadcrumb-item" aria-current="page">
                            <a class="link-fx" href="{{route('doc.home')}}">Master List</a>
                        </li>
                        <li class="breadcrumb-item" aria-current="page">
                            <a class="link-fx" href="">DCR MR Review</a>
                        </li>
                        <li class="breadcrumb-item" aria-current="page">
                            <a class="link-fx" href="{{route('doc.home')}}">Back</a>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
    <!-- END Hero -->
    <!-- Page Content -->
    <div class="content">
        <!-- Horizontal -->
        <div class="block block-rounded">

            <div class="block-content block-content-full">
                <div class="row">
                    <form class="mb-5" action="{{route('doc.approvemaster')}}" method="post">
                        {{ csrf_field() }}
                            @foreach($errors->all() as $error)<p class="alert alert-danger">{{ $error }}</p>@endforeach

                        @if(count($errors) >0 )
                        @foreach($errors->all() as $error)
                        <div class='alert alert-warning'>
                            {{ $error }}
                        </div>
                        @endforeach
                        @endif
                        @if(Session::has('msg'))
                        <div class="alert alert-primary">
                            <a class="close" data-dismiss="alert">×</a>
                            {!!Session::get('msg')!!}
                        </div>
                        @endif
                        @if(count($data)>0)
                        @foreach($data as $dat)
                            @php
                                $revision = $dat->approvedRevision();
                            @endphp
                         <?php
                            $departmentname = DB::table('departments')->where('id',$dat->department)->value('departmentname');
                         ?>
                        <div class="col-lg-10">
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="department">Department</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" id="department" name="department" value="{{$departmentname}}" Readonly="">
                                </div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="docnumber">Document number</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" id="docnumber" name="docnumber" value="{{$dat->docnumber}}" Readonly="">
                                </div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="name">Document</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" id="document" name="document" value="{{$dat->document}}" Readonly="">
                                </div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="type">Type</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" id="type" name="type" value="{{$dat->type}}" Readonly="">
                                </div>
                                <div style="margin-left:845px;margin-top:-23px;FONT-SIZE:8px">MS.03.01</div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="level">Level</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" style="font-size: 13px;" id="level" name="level" value="{{$dat->level}}" Readonly="">
                                </div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="revnumber">Current revision number</label>
                                <div class="col-sm-12">

                                    <input type="text" class="form-control" style="font-size: 13px;" id="revnumber" name="revnumber" value="{{ $revision['number'] ?? '—' }}" Readonly="">
                                </div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="erevdate">Current revision date</label>
                                <div class="col-sm-12">

                                    <input type="text" class="form-control" style="font-size: 13px;" id="erevdate" name="erevdate" value="{{ \App\Helpers\DocumentDate::display($revision['date']) }}" Readonly="">
                                </div>
                            </div>

                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label for="new_revision_number">New revision number</label>
                                <input class="form-control" type="number" id="new_revision_number" name="new_revision_number" min="0" step="1" required value="{{ old('new_revision_number', is_numeric($revision['number']) ? (int) $revision['number'] + 1 : 1) }}">
                            </div>
                            <div class="form-group" style="display:inline-block;width:49%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="date">New revision date</label>
                                <div class="col-sm-12">
                                    <input type="date" class="form-control" style="font-size: 13px;" id="date" name="date" required value="{{ old('date', now()->toDateString()) }}">
                                </div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:98.5%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="affected">Other affected documents</label>
                                <div class="col-sm-12">

                                    <textarea type="text" class="form-control" style="font-size: 13px;" id="affected" name="affected" Readonly="">{{$dat->affected}}</textarea>
                                </div>
                            </div>
                            <div class="form-group" style="display:inline-block;width:98.5%;">
                                <label class="col-sm-12 col-form-label" style="font-size: 13px;" for="reason">Reason for change request</label>
                                <div class="col-sm-12">

                                    <textarea type="text" class="form-control" style="font-size: 13px;" id="reason" name="reason" Readonly="">{{$dat->reason}}</textarea>
                                </div>
                            </div>
                            <div class="form-group">
                                <input type="hidden" name="posted" value="{{ $dat->id}}">

                            </div>
                            @php $rr=$dat->id;@endphp
                            <div class="record-intake-actions workflow-decision" role="group" aria-label="Document review">
                                <span class="workflow-decision-title">Document review</span>
                                <a href="{{ route('doc.disapprovemaster', ['id' => $id]) }}" class="btn workflow-decision-button workflow-decision-button--secondary">Request changes</a>
                                <button for="submittl" type="submit" onclick="return confirm('Do you want to proceed?')" class="btn workflow-decision-button workflow-decision-button--primary">Approve document</button>
                            </div>
                            @endforeach
                            @endif
                    </form>
                </div>
            </div>
        </div>
</body>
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
                            <a class="block block-rounded block-link-shadow bg-body" href="{{route('doc.home')}}">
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
                            <a class="block block-rounded block-link-shadow bg-body mb-1" href="{{ route('doc.history')}}">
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
                            <a class="block block-rounded block-link-shadow bg-body mb-2" href="{{ route('doc.files')}}">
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
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href='{{ route('doc.analysis')}}'>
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
</div>
</html>

</div>
@endsection
