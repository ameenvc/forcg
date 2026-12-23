@extends('layouts.backend')
@section('content')
<div class="content risk-module-page audit-workspace risk-form-page" data-audit-legacy="editopen">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.action.editopen'])
<div class="audit-legacy-content">
    <style>.audit-legacy-content .label-invalid{
            color: red;
            font-size: 13px;
        }.audit-legacy-content .spinner{
            display: inline-block;
            -webkit-transition: opacity 0.25s, width 0.25s;
            -moz-transition: opacity 0.25s, width 0.25s;
            -o-transition: opacity 0.25s, width 0.25s;
            transition: opacity 0.25s, width 0.25s;
        }
    </style>

                <!-- Hero -->
                <div class="bg-body-light">
                    <div class="content content-full">
                        <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">

                            <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                                <ol class="breadcrumb breadcrumb-alt">
                                    <li class="breadcrumb-item">Audit Management</li>
                                    <li class="breadcrumb-item" aria-current="page">
                                        <a class="link-fx" href="">Propose Action</a>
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
                                    @if(count($errors)>0)
                                        @foreach($errors->all() as $error)
                                            <div class="alert alert-warning">
                                                        {{$error}}
                                            </div>
                                        @endforeach
                                    @endif
                                    <form data-draft-module="audit" class="risk-module-form mb-5" action="{{route ('user.actionsystem.updateopenissue')}}" enctype="multipart/form-data" id="propose_action_frm"  method="post" files="true">
                                    {{csrf_field()}}
                                        @if(count($data)>0)
                                            @foreach($data as $dat)
                                                <?php $rr=$dat->id;
                                                 $dept = DB::table('departments')->where('id',$dat->department)->value('departmentname');
                                                ?>
                                                <input type="hidden" name="posted" value="{{$dat->id}}">
                                                    <div class="form-group">
                                                        <label class="col-sm-12 col-form-label" for="raised">Issue id</label>
                                                        <div class="col-sm-12">
                                                            <input type="text" class="form-control" id="name" name="name" value="{{$dat->issueid}}" readonly="">
                                                        </div>
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="col-sm-12 col-form-label" for="raised">Raised by</label>
                                                        <div class="col-sm-12">
                                                            <input type="text" class="form-control" id="name" name="name"  value="{{$dat->postedby}}" readonly="">
                                                        </div>
                                                    </div>


                                                    <div class="form-group">
                                                        <label class="col-sm-12 col-form-label" for="title">Title</label>
                                                        <div class="col-sm-12">
                                                            <input type="text" class="form-control" id="title" name="title" value="{{$dat->title}}"  readonly="" >
                                                        </div>
                                                    </div>

                                                    <!--<div class="form-group">
                                                        <label  class="col-sm-12 col-form-label" for="category">Category</label>
                                                            <div class="col-sm-12">
                                                            <input type="text" class="form-control" id="category" name="category" value="{{$dat->category}}" readonly="">
                                                        </div>
                                                    </div>-->

                                                    <div class="form-group">
                                                        <label  class="col-sm-12 col-form-label" for="department">Department</label>
                                                            <div class="col-sm-12">
                                                            <input type="text" class="form-control" id="department" name="department" value="{{$dept}}" readonly="">
                                                        </div>
                                                    </div>

                                                    <div class="form-group">
                                                        <label class="col-sm-12 col-form-label" for="type">Type</label>
                                                        @php
                                                            $type = App\Type::where('order', $dat->type)->first();
                                                            $type_name = $type ? $type->name : '';
                                                        @endphp
                                                            <div class="col-sm-12">
                                                                <input type="text" class="form-control" id="type" name="type" value="{{$type_name}}"  readonly="" >
                                                            {{-- <select class="form-control" name = "type" required="true" readonly="">
                                                                <option value=" {{$dat->type }}"> {{$dat->type }}</option></br>
                                                                @if(count($type)>0)
                                                                    @foreach($type as $typ)
                                                                        @if($dat->type != $typ->name)
                                                                            <option value=" {{$typ->name}}"> {{$typ->name}}</option></br>
                                                                        @endif
                                                                    @endforeach
                                                                @endif
                                                            </select> --}}
                                                        </div>
                                                    </div>


                                                    <div class="form-group">
                                                        <label class="col-sm-12 col-form-label" for="observation">Observation</label>
                                                        <div class="col-sm-12">
                                                            <textarea type="text" class="form-control" id="observation" name="observation" placeholder="Enter observation"  readonly="">{{$dat->observation}}</textarea>
                                                        </div>
                                                    </div>

                                                    <div class="form-group">
                                                        <label class="col-sm-12 col-form-label" for="agreedaction">Recommended action</label>
                                                        <div class="col-sm-12">
                                                            <textarea type="text" class="form-control" id="agreedaction" name="agreedaction"  readonly="" >{{$dat->agreedaction}}</textarea>
                                                        </div>
                                                    </div>

                                                    <div class="form-group">
                                                        <label class="col-sm-12 col-form-label" for="responsibility">Responsibility</label>
                                                        <div class="col-sm-12">
                                                            <input type="text" class="form-control" id="responsibility" name="responsibility"  readonly="" value=" {{$resp}}">
                                                        </div>
                                                    </div>
                                                    {{-- <div class="form-group row">
                                                        <label class="col-sm-4 col-form-label" for="agreedaction">Responsibility</label>
                                                        <div class="col-sm-8">
                                                        <select data-people-select class="form-control" name = "responsibility" required="true">

                                                        <option    value=" {{$resp}}"> {{ $resp }}</option><br>
                                                        @if(count($user)> 0 )
                                                            @foreach($user as $use)
                                                                <option    value=" {{$use->email}}"> {{ $use->name }}</option><br>
                                                            @endforeach
                                                        @endif
                                                    </select>
                                                        </div>
                                                    </div> --}}

                                                    <div class="form-group">
                                                        <label class="col-sm-12 col-form-label" for="date">Due date</label>
                                                        <div class="col-sm-12">
                                                            <input type="date" class="form-control" id="date" name="duedate" data-week-start="1" data-autoclose="true" data-today-highlight="true" data-date-format="dd/mm/yy" placeholder="dd/mm/yy" value="{{$dat->duedate}}" readonly="">
                                                        </div>
                                                    </div>


                                                <div class="form-group">
                                                    <label class="col-sm-12 col-form-label" for="correction">Correction<span class="text-danger">*</span></label>
                                                    <div class="col-sm-12">
                                                        <textarea  rows="3" class="form-control" id="correction" name="correction" required>{{$dat->correction}}</textarea>
                                                        <label class="label-invalid error-correction"></label>
                                                    </div>
                                                </div>

                                                <div class="form-group">
                                                    <label class="col-sm-12 col-form-label" for="rootcause">Root cause</label>
                                                    <div class="col-sm-12">
                                                      @include('user.audit.shared.ncr-assistance')
                                                    </div>
                                                    <div class="col-sm-12">
                                                        <textarea  rows="3" class="form-control" id="rootcause" name="rootcause">{{$dat->rootcause}}</textarea>
                                                    </div>
                                                </div>

                                                <div class="form-group">
                                                    <label class="col-sm-12 col-form-label" for="correctiveaction">Corrective action</label>
                                                    <div class="col-sm-12">
                                                        <textarea  rows="3" class="form-control" id="correctiveaction" name="correctiveaction" >{{$dat->correctiveaction}}</textarea>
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
                                                                    <table class="table table-responsive table-bordered table-striped">

                                                                                    <tr class="table-secondary">
                                                                                        <th>S.No</th>
                                                                                        <th>Attachments (issues)</th>
                                                                                        <th></th>
                                                                                    </tr>
                                                                                <?php $no=0;?>
                                                                                @foreach($rec1 as $value1)
                                                                                    <tr>
                                                                                        <td>{{ $no=$no+1}}</td>
                                                                                        <td>{{ $value1->issue_file }}</td>
                                                                                        <td><a class="btn btn-success"  href="{{asset("storage/issue_files/" . rawurlencode($value1->issue_file))}}" download="{{$value1->issue_file}}" >Download</a></td>
                                                                                    </tr>
                                                                                @endforeach

                                                                    </table>
                                                                    @else
                                                                       <div><h4 class="text-danger">No Files</h4></div>
                                                                    @endif
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-dark" data-dismiss="modal">Close</button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                <div class="form-group row">
                                                    <label class="col-sm-12 col-form-label" for="download"></label>
                                                        <div class="col-sm-12">
                                                            <button type="button" class="btn btn-primary btn-small" data-toggle="modal" data-id="" data-target="#viewModal"><strong>Attachments&nbsp(Actions)</strong> </button>
                                                            <div id="viewModal" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                                            <div class="modal-dialog modal-lg">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h3 class="modal-title">Attachments</h3>
                                                                    </div>
                                                                    @if(count($rec2) > 0)
                                                                        <table class="table table-responsive table-hover table-bordered table-striped">
                                                                                <tr class="table-secondary">
                                                                                    <th>S.No</th>
                                                                                    <th>Attachments (Actions)</th>
                                                                                    <th></th>
                                                                                </tr>
                                                                            <?php $n=0;?>
                                                                            @foreach($rec2 as $value2)
                                                                                <tr>
                                                                                    <td>{{ $n=$n+1}}</td>
                                                                                    <td>{{ $value2->action_file }}</td>
                                                                                    <td><a class="btn btn-success"  href="{{asset("storage/issue_files/" . rawurlencode($value2->action_file))}}" download="{{$value2->action_file}}" >Download</a></td>
                                                                                </tr>
                                                                            @endforeach
                                                                        </table>
                                                                    @else
                                                                        <div class="row justify-content-center">
                                                                            <h4 class="text-danger">No Files</h4>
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
                                                    <label class="col-sm-12 col-form-label" for="action_file">Attach Action Files</label>
                                                    <div class="col-sm-12">
                                                        <input type="file" class="form-control" id="action_file" name="action_file[]" multiple>
                                                    </div>
                                                </div>

                                                <div class="form-group">
                                                  <label class="col-sm-12 col-form-label" for="agreedaction">Do you think these actions are fully implemented? <span class="text-danger">*</span></label>
                                                    <div class="col-sm-12">
                                                        <input type="radio" value="yes" id="yes"  name="confirm_propose" required><label>Yes</label>
                                                        <input type="radio" value="no" id="no"  name="confirm_propose" ><label>No</label>
                                                    </div>
                                                    <label class="label-invalid error-confirm_propose"></label>
                                                </div>
                                                <div class="form-group">
                                                    <input type="hidden" name="is_need_verify_input" id="is_need_verify_input">
                                                    <input type="hidden" name="hod_user_input" id="hod_user_input">
                                                </div>

                                                <div class="form-group">
                                                    @if(in_array($dat->type, $typeHasManageWorkflow))
                                                    <button type="button"
                                                            data-id="{{ $dat->id }}"
                                                            class="btn btn-primary js-update-btn" >Update</button>
                                                    @else
                                                        <button type="submit" for="submit"
                                                                class="btn btn-primary"
                                                                data-toggle="click-ripple"
                                                                onclick="return confirmPropose()" >Update</button>
                                                    @endif
                                                </div>
                                                <div id="need_auditee_verify_modal_{{ $dat->id }}" class="modal fadebd-example-modal-lg"
                                                     tabindex="-1" role="dialog" aria-hidden="false">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Confirm dialog</h5>
                                                                <button type="button" class="close"
                                                                        data-dismiss="modal" aria-label="Close">
                                                                    <span aria-hidden="true">&times;</span>
                                                                </button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="form-group">
                                                                    <label class="form-label d-block">Do you need to verify the proposed actions by the auditee manager? <span class="text-danger">*</span></label>
                                                                    <label class="radio-inline">
                                                                        <input type="radio" class="mx-1 js_need_verify" name="is_need_verify" value="1">
                                                                        <span>Yes</span>
                                                                    </label>
                                                                    <label class="radio-inline mx-3">
                                                                        <input type="radio" class="mx-1 js_need_verify" name="is_need_verify" value="2">
                                                                        <span>No</span>
                                                                    </label>
                                                                    <div class="label-invalid error-is_need_verify"></div>
                                                                </div>
                                                                <div class="form-group d-none hod-user-block">
                                                                    <label class="form-label" for="hod_user">HOD user <span class="text-danger">*</span></label>
                                                                    <select data-people-select class="form-control" name="hod_user" id="hod_user">
                                                                        <option value="">Please choose user</option>
                                                                        @foreach($userList as $user)
                                                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                    <div class="label-invalid error-hod_user"></div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                                                                <button type="button" class="btn btn-primary btn-sm js-confirm-need-review">
                                                                    Confirm
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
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



                <!-- END Page Content -->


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

    <script>
        $(document).on('hidden.bs.modal', '[id^="need_auditee_verify_modal_"]', function () {
            // Reset radio buttons
            $(this).find('.js_need_verify').prop('checked', false);

            // Reset HOD dropdown
            $(this).find('[name="hod_user"]').val('').trigger('change');

            // Hide HOD user block
            $(this).find('.hod-user-block').addClass('d-none');

            // Clear validation errors
            $(this).find('.label-invalid').html('');
        });

        $('.js_need_verify').on('click', function () {
            $('.error-is_need_verify').html('')
            if ($(this).val() === "1") {
                $('.hod-user-block').removeClass('d-none');
            } else {
                $('.hod-user-block').addClass('d-none');
            }
            $('#is_need_verify_input').val($(this).val())
        })
        $("#hod_user").on("change", function() {
            $('.error-hod_user').html('')
            $('#hod_user_input').val($(this).val())
        });
        $('.js-confirm-need-review').on('click', function () {
            const isNeedAuditeeVerify = $('#is_need_verify_input').val();
            const hodUser = $('#hod_user_input').val();
            if(isNeedAuditeeVerify) {
                if(isNeedAuditeeVerify === '1' && !hodUser) {
                    $('.error-hod_user').html('This field is required.')
                } else {
                    $('#propose_action_frm').submit();
                }
            } else {
                $('.error-is_need_verify').html('This field is required.')
            }
        })

        function confirmPropose() {
            let isFormValid = true;
            const correctionVal = ($('textarea[name=correction]').val() || '').trim();
            if (!correctionVal) {
                $('.error-correction').html('This field is required.');
                $('textarea[name=correction]').focus();
                isFormValid = false;
            } else {
                $('.error-correction').html('');
            }
            if (!$('input[name=confirm_propose]:checked').val()) {
                $('.error-confirm_propose').html('This field is required.');
                isFormValid = false;
            } else {
                $('.error-confirm_propose').html('');
            }
            if (!isFormValid) {
                return false;
            }
            return confirm('Are you sure to propose the actions?');
        }

        $('.js-update-btn').on('click', function (e) {
            e.preventDefault()
            let isFormValid = true;
            const correctionVal = ($('textarea[name=correction]').val() || '').trim();
            if(!correctionVal) {
                $('.error-correction').html('This field is required.')
                $('textarea[name=correction]').focus();
                isFormValid = false
            } else {
                $('.error-correction').html('')
            }
            if(!$('input[name=confirm_propose]:checked').val()) {
                $('.error-confirm_propose').html('This field is required.')
                isFormValid = false
            } else {
                $('.error-confirm_propose').html('');
            }
            if(isFormValid) {
                const issueId = $(this).attr('data-id');
                if($('#need_auditee_verify_modal_' + issueId).length) {
                    $('#need_auditee_verify_modal_' + issueId).modal('show')
                } else {
                    alert('An error occurred during processing. Please reload page!')
                }
            }
        })

        $('#propose_action_frm').on('submit', function (e) {
            const correctionVal = ($('textarea[name=correction]').val() || '').trim();
            if (!correctionVal) {
                e.preventDefault();
                $('.error-correction').html('This field is required.');
                $('textarea[name=correction]').focus();
                return false;
            }
            if (!$('input[name=confirm_propose]:checked').val()) {
                e.preventDefault();
                $('.error-confirm_propose').html('This field is required.');
                return false;
            }
        });

        $('textarea[name=correction]').on('input', function() {
            if ($(this).val().trim()) {
                $('.error-correction').html('');
            }
        });

        $('input[name=confirm_propose]').on('change', function() {
            if ($(this).is(':checked')) {
                $('.error-confirm_propose').html('');
            }
        });


</div>
</div>
@endsection
