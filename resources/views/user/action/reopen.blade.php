@extends('layouts.multiselect')

@section('content')
<div class="content risk-module-page audit-workspace risk-form-page" data-audit-legacy="reopen">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.action.reopen'])
<div class="audit-legacy-content">

    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">

                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">Audit Management</li>
                        <li class="breadcrumb-item" aria-current="page">
                            <a class="link-fx" href="">Reopen</a>
                        </li>
                        <li class="breadcrumb-item" aria-current="page">
                            <a class="link-fx" href="/user/auditmgmt">Back</a>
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
                    <div class="col-lg-10">
                        <!-- Form Horizontal - Default Style -->
                        <form data-draft-module="audit" class="risk-module-form mb-5" action="{{url('/user/actionsystem/reopen')}}" method="post">
                            {{csrf_field()}}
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
                            <?php $rr=$dat->id;
                                                  $dept = DB::table('departments')->where('id',$dat->department)->value('departmentname');?>
                            <input type="hidden" name="id" value="{{$dat->id}}">
                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="raised">Issue id</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="name" name="name" value="{{$dat->issueid}}" readonly="">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="postedby">Raised by</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="postedby" name="postedby" value="{{$dat->postedby}}" readonly="">
                                </div>
                            </div>


                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="title">Title<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="title" name="title" value="{{$dat->title}}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="category">Category</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control" id="category" name="category" value="{{$dat->category}}" readonly="">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="department">Department<span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <select class="form-control" name="department" required="true">
                                        <option value=" {{$dat->department}}"> {{$dept}}</option></br>
                                        @if(count($departments)>0)
                                        @foreach($departments as $dep)
                                        <option value=" {{$dep->id}}"> {{$dep->departmentname}}</option></br>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="type">Type <span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <select class="form-control" name="type" required="true">
                                        {{-- <option value=" {{$dat->type }}"> {{$dat->type }}</option></br> --}}
                                        @if(count($type)>0)
                                        @foreach($type as $typ)
                                        {{-- @if($dat->type != $typ->name) --}}
                                        <option value="{{$typ->order}}" {{ $dat->type == $typ->order ? 'selected' : '' }}> {{$typ->name}}</option></br>
                                        {{-- @endif --}}
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>


                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="observation">Observation <span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <textarea type="text" class="form-control" id="observation" name="observation" placeholder="Enter observation">{{$dat->observation}}</textarea>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="agreedaction">Recommended action</label>
                                <div class="col-sm-12">
                                    <textarea type="text" class="form-control" id="agreedaction" name="agreedaction">{{$dat->agreedaction}}</textarea>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="responsibility">Responsibility <span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <select data-people-select class="form-control" name="responsibility" required="true">
                                        <option value="0" selected disabled>Choose responsibility</option></br>
                                        @if(count($user)> 0 )
                                        @foreach($user as $use)
                                        <option value="{{$use->email}}" {{ $use->email === $dat->responsibility ? 'selected' : '' }}>{{ $use->name }}</option><br>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="notification">Send notifications to:</label>
                                <div class="col-sm-12">
                                    <select data-people-select class="js-select2 form-control" id="example-select2-multiple" name="notification[]" data-placeholder="Choose many.." multiple>
                                        @if(count($user)> 0 )
                                        @foreach($user as $use)
                                        <option value=" {{$use->email}}"> {{ $use->name }}</option><br>
                                        @endforeach
                                        @endif
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="date">Due date</label>
                                <div class="col-sm-12">
                                    <input type="date" class="form-control" id="date" name="duedate" data-week-start="1" data-autoclose="true" data-today-highlight="true" data-date-format="dd/mm/yy" placeholder="dd/mm/yy" value="{{$dat->duedate}}">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="download">Attached file</label>
                                <div class="col-sm-12">
                                    <button type="button" class="btn btn-primary btn-small" data-toggle="modal" data-id="{{ $dat->id }}" data-target="#viewModal{{$dat->id}}"><strong>Attachments&nbsp(Issues)</strong> </button>
                                    <div id="viewModal{{$dat->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h3 class="modal-title">Attachments</h3>
                                                </div>
                                                @if(count($rec1) > 0)
                                                    <table class="table table-responsive table-hover table-bordered table-striped">
                                                            <thead>
                                                                <tr class="table-secondary">
                                                                    <th>S.No</th>
                                                                    <th>Attachments (issues)</th>
                                                                    <th></th>

                                                                </tr>
                                                            </thead>
                                                            <?php $no=0;?>
                                                            @foreach($rec1 as $value1)
                                                                <tbody>
                                                                    <tr>
                                                                        <td>{{ $no=$no+1}}</td>
                                                                        <td>{{ $value1->issue_file }}</td>
                                                                        <td><a class="btn btn-success" href="{{asset("storage/issue_files/" . rawurlencode($value1->issue_file))}}" download="{{$value1->issue_file}}">Download</a></td>
                                                                    </tr>
                                                                </tbody>
                                                            @endforeach
                                                    </table>
                                                @else
                                                    <div class="row justify-content-center">
                                                        <h4>No Files</h4>
                                                    </div>
                                                @endif
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-dark" data-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-4 col-form-label" for="download"></label>
                                <div class="col-sm-8">

                                    <button type="button" class="btn btn-primary btn-small" data-toggle="modal" data-id="" data-target="#viewModal"><strong>Attachments&nbsp(Actions)</strong> </button>
                                    <div id="viewModal" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h3 class="modal-title">Attachments</h3>
                                                </div>
                                                @if(count($rec2) > 0)
                                                    <table class="table table-responsive table-hover table-bordered table-striped">
                                                        <div class="row justify-content-center">
                                                            <thead>
                                                                <tr class="table-secondary">
                                                                    <th>S.No</th>
                                                                    <th>Attachments (actions)</th>
                                                                    <th></th>
                                                                </tr>
                                                            </thead>
                                                            <?php $sno=0;?>
                                                            @foreach($rec2 as $value2)
                                                                <tbody>
                                                                    <tr>
                                                                        <td>{{ $sno=$sno+1}}</td>
                                                                        <td>{{ $value2->action_file }}</td>
                                                                        <td><a class="btn btn-success" href="{{asset("storage/issue_files/" . rawurlencode($value2->action_file))}}" download="{{$value2->action_file}}">Download</a></td>
                                                                    </tr>
                                                                </tbody>
                                                            @endforeach
                                                    </table>
                                                @else
                                                    <div class="row justify-content-center">
                                                        <h4>No Files</h4>
                                                    </div>
                                                @endif
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-dark" data-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="correction">Correction</label>
                                <div class="col-sm-12">
                                    <textarea rows="3" class="form-control" id="correction" name="correction" readonly="">{{$dat->correction}}</textarea>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="rootcause">Root cause</label>
                                <div class="col-sm-12">
                                    <textarea rows="3" class="form-control" id="rootcause" name="rootcause" readonly="">{{$dat->rootcause}}</textarea>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="correctiveaction">Corrective action <span class="text-danger">*</span></label>
                                <div class="col-sm-12">
                                    <textarea rows="3" class="form-control" id="correctiveaction" name="correctiveaction" readonly="">{{$dat->correctiveaction}}</textarea>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-12 col-form-label" for="action_file">Attach action files</label>
                                <div class="col-sm-12">
                                    <input type="file" class="form-control" id="action_file" name="action_file[]" multiple>
                                </div>
                            </div>

                            <div class="form-group">
                                <button type="submit" for="submit" class="btn btn-primary" data-toggle="click-ripple" onclick="return confirm('Are you sure to reopen?')">Reopen</button>
                            </div>
                            @endforeach
                            @endif
                        </form>
                        <!-- END Form Horizontal - Default Style -->

                    </div>
                </div>
            </div>
        </div>
        <!-- END Horizontal -->

<!-- END Main Container -->
<!-- END Page Content -->

<!-- END Main Container -->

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
                        <!-- <div class="col-6">

                                        <a class="block block-rounded block-link-shadow bg-body" href="/user/actionsystem/addissue">
                                            <div class="block-content text-center">
                                                <i class="fas fa-plus-circle fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                Add Issue
                                                </p>
                                            </div>
                                        </a>

                                    </div> -->
                        <div class="col-6">
                            <!-- Products -->
                            <a class="block block-rounded block-link-shadow bg-body" href="/user/auditmgmt">
                                <div class="block-content text-center">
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
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/actionsystem/folders">
                                <div class="block-content text-center">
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
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/actionsystem/openissue">
                                <div class="block-content text-center">
                                    <i class="fas fa-clone fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        My Open NCRs
                                    </p>
                                </div>
                            </a>
                            <!-- END Sales -->
                        </div>
                        <div class="col-6">
                            <!-- Sales -->
                            <a class="block block-rounded block-link-shadow bg-body mb-2" href="/user/actionsystem/analysis">
                                <div class="block-content text-center">
                                    <i class="fas fa-clone fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Analysis
                                    </p>
                                </div>
                            </a>
                            <!-- END Sales -->
                        </div>


                        <div class="col-6">
                            <!-- Sales -->
                            <a class="block block-rounded block-link-shadow bg-body mb-0" href='/user/internalaudit/analysis'>
                                <div class="block-content text-center">
                                    <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                    <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Audit Schedule Analysis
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
<script src="{{ asset( 'js/oneui.core.min.js')}}"></script>
<script src="{{ asset( 'js/oneui.app.min.js')}}"></script>
<script src="{{ asset( 'js/plugins/select2/js/select2.full.min.js')}}"></script>
<script>
    jQuery(function() {
        One.helpers(['flatpickr', 'colorpicker', 'maxlength', 'select2', 'masked-inputs', 'rangeslider']);
    });

</script>
<script type="text/javascript">
    $(document).ready(function() {
        $('#sel').select2({});
    });

    $(document).ready(function() {
        $('#sel_freq').select2({});
    });

</script>
</div>
</div>
@endsection
