@extends('pages.datatables')
@section('content')
@include('shared.forms.risk-assets')
@include('shared.forms.assets')
<div class="content risk-module-page compliance-workspace risk-form-shell cgbod-form compliance-licence-form" data-compliance-page="licenses">

<style>
    .note-editable{
        height:250px !important;
    }
    .select2-results__options,
    .select2 {
        font-size: 12px;
    }
</style>
<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/plugins/summernote/summernote-bs4.min.js') }}"></script>
<!-- Page Content -->
@include('user.compliance.shared.header', ['complianceTab'=>'licenses','complianceTitle'=>'Edit licence / permit','complianceSubtitle'=>'Update licence details, responsibilities and supporting files.','complianceForm'=>true])
<div class="content">
    @if(count($errors) >0 )
        @foreach($errors->all() as $error)
        <div class='alert alert-warning'>
        <a class="close" data-dismiss="alert">×</a>
            {{ $error }}
        </div>
        @endforeach
        @endif


    <!-- Horizontal -->
    <div class="block block-rounded">
        <div class="block-content block-content-full">
            <div class="row">
                <div class="col-lg-10">
                    <!-- Form Horizontal - Default Style -->
                    <form class="risk-module-form compliance-record-form" id="updatelicense" action="{{route('user.compliance.updatelicensepermit')}}" enctype="multipart/form-data" method="post">
<section class="risk-form-section cgbod-form-section">
@include('shared.forms.section-heading',['number'=>'01','headingId'=>'licence-details-title','title'=>'Update licence details','description'=>'Review the licence identity, validity dates and supporting information before saving.'])
                        @csrf
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="licence-reference" class="col-sm-12 col-form-label" style="font-size:13px;">ID <span style="color:red">*</span>
                                </label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="text" id="licence-reference" style="font-size:13px;" value="{{$data->compliance_auth_id}}" readonly>
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="name" class="col-sm-12 col-form-label" style="font-size:13px;">License/Permit Name <span style="color:red">*</span>
                                </label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="text" name="name" id="name" required style="font-size:13px;" value="{{$data->name}}">
                                </div>
                            </div>
                        </div>
                        <div class="row">

                            <div class="form-group col-sm-6">
                                <label for="licensenumber" class="col-sm-12 col-form-label" style="font-size:13px;">Licence number <span style="color:red">*</span>
                                </label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="text" name="licensenumber" id="licensenumber" required  style="font-size:13px;" value="{{$data->licensenumber}}">
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="expirydate" class="col-sm-12 col-form-label" style="font-size:13px;">Expiry Date <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="date" name="expirydate" id="expirydate" required style="font-size:13px;" value="{{$data->expirydate}}">
                                </div>
                            </div>
                        </div>
                        <div class="row">

                            <div class="form-group col-sm-6">
                                <label for="effdate" class="col-sm-12 col-form-label" style="font-size:13px;">Effective Date</label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="date" name="effdate" id="effdate" style="font-size:13px;" value="{{$data->effectivedate}}">
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="responsible" class="col-sm-12 col-form-label" style="font-size:13px;">Responsible Person <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <select data-people-select class="js-select2 form-control selectm select_responsible" name="responsible[]" id="responsible" style="font-size: 13px;width:100%;" multiple required>
                                    @if(count($users) > 0)
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}" style="font-size:13px;" {{ in_array($user->id, explode(',',$data->responsible)) ? 'selected' : '' }}>
                                                {{ $user->name }}
                                            </option>
                                        @endforeach
                                    @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label class="col-sm-12 col-form-label" for="frequency" style="font-size:13px;">Email reminder for Renewal <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <select data-email-reminder-choices class="form-control selectm select_frequency" style="font-size:12px;width: 100%;" id="frequency" name="frequency[]" data-placeholder="Choose frequencies" multiple>
                                        <option value="Weekly" style="font-size:12px;" {{ in_array('Weekly', explode(',',$data->frequency)) ? 'selected' : '' }}>Weekly</option><br>
                                        <option value="Every 5 Days" style="font-size:12px;" {{ in_array('Every 5 Days', explode(',',$data->frequency)) ? 'selected' : '' }}>Every 5 days</option><br>
                                        <option value="Every 2 Days" style="font-size:12px;" {{ in_array('Every 2 Days', explode(',',$data->frequency)) ? 'selected' : '' }}>Every 2 days</option><br>
                                        <option value="Daily" style="font-size:12px;" {{ in_array('Daily', explode(',',$data->frequency)) ? 'selected' : '' }}>Daily</option><br>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-12">
                                <label for="renewal" class="col-sm-12 col-form-label" style="font-size:13px;">Renewal Requirements</label>
                                <div class="col-sm-12">
                                    <textarea class="form-control js-summernote" style="font-size:13px;" name="renewal" id="renewal" >{{$data->renewal_requirements}}</textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-12">
                                <label for="associated" class="col-sm-12 col-form-label" style="font-size:13px;">Associated Regulations</label>
                                <div class="col-sm-12">
                                    <textarea class="form-control js-summernote" style="font-size:12px;" name="associated" id="associated">{{$data->associated_regulations}}</textarea>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="document" class="col-sm-12 col-form-label" style="font-size:13px;">Add attachments</label>
                                <div class="col-sm-12">
                                    <input class="form-control" style="font-size:13px;" type="file" name="document[]" id="document" multiple>
                                </div>
                            </div>
                            <div class="form-group col-sm-12"><h3>Saved attachments</h3><p class="compliance-file-empty">Files marked for removal are deleted when you save changes.</p>@include('user.compliance.shared.licence-files',['licence'=>$data,'removable'=>true])</div>
                            <input type="hidden" name="license_id" id="license_id" value="{{$data->id}}">
                        </div>
                        <div class="row">
                            <div class="col-sm-12 text-right form-group compliance-form-actions">
                                <a href="{{ route('user.compliance.viewlicensepermit') }}" class="btn compliance-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary" style="font-size:13px">Save changes</button>
                            </div>
                        </div>
                    </section>
</form>
                    <!-- END Form Horizontal - Default Style -->
                </div>
            </div>
        </div>
    </div>
    <!-- END Horizontal -->
</div>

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
<!-- Ends App Model -->

</div>
@endsection
@section('javascript')
<script>
    $(document).ready(function () {
        var removedFilenames = [];
        $('.remove-attachment').on('click', function () {
            var filename = $(this).data('filename');
            const removed=removedFilenames.includes(filename);
            removedFilenames=removed?removedFilenames.filter(item=>item!==filename):removedFilenames.concat(filename);
            $(this).closest('.compliance-file-card').toggleClass('is-removed',!removed);
            $(this).text(removed?'Remove':'Undo removal');
        });
        $('#updatelicense').on('submit', function () {
            $(this).find('input[name="removedFilenames"]').remove();
            $('<input />').attr('type', 'hidden')
                .attr('name', 'removedFilenames')
                .attr('value', JSON.stringify(removedFilenames))
                .appendTo($(this));
            return true;
        });
    });
</script>

<script>
    $('.select_responsible').select2();
</script>
@endsection