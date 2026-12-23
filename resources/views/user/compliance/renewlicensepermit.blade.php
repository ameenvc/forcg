@extends('pages.datatables')
@section('content')
@include('shared.forms.risk-assets')
@include('shared.forms.assets')
<div class="content risk-module-page compliance-workspace risk-form-shell cgbod-form compliance-licence-form" data-compliance-page="licenses">

<!-- Page Content -->
@include('user.compliance.shared.header', ['complianceTab'=>'licenses','complianceTitle'=>'Renew licence / permit','complianceSubtitle'=>'Record the new validity dates and renewal evidence.','complianceForm'=>true])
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
                    <form class="risk-module-form compliance-record-form" id="updatelicense" action="{{route('user.compliance.renewedlicensepermit')}}" enctype="multipart/form-data" method="post">
<section class="risk-form-section cgbod-form-section">
@include('shared.forms.section-heading',['number'=>'01','headingId'=>'licence-details-title','title'=>'Record renewal dates','description'=>'Review the licence identity, validity dates and supporting information before saving.'])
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
                                    <input class="form-control" type="text" name="name" id="name" required style="font-size:13px;" value="{{$data->name}}" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="licensenumber" class="col-sm-12 col-form-label" style="font-size:13px;">Licence number <span style="color:red">*</span>
                                </label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="text" name="licensenumber" id="licensenumber" required  style="font-size:13px;" value="{{$data->licensenumber}}" readonly>
                                </div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="expirydate" class="col-sm-12 col-form-label" style="font-size:13px;">Expiry Date <span style="color:red">*</span></label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="date" name="expirydate" id="expirydate" required style="font-size:13px;" value="{{ old('expirydate',$data->expirydate) }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="effdate" class="col-sm-12 col-form-label" style="font-size:13px;">Effective Date</label>
                                <div class="col-sm-12">
                                    <input class="form-control" type="date" name="effdate" id="effdate" style="font-size:13px;" value="{{ old('effdate',$data->effectivedate) }}">
                                </div>
                            </div>
                        </div>
                        <section class="compliance-renewal-files"><h3>Current attachments</h3>@include('user.compliance.shared.licence-files',['licence'=>$data,'removable'=>false])<p class="compliance-file-empty">To update supporting files, <a href="{{ route('user.compliance.editlicensepermit',['id'=>$data->id]) }}">edit this licence</a>.</p></section>
<input type="hidden" name="license_id" id="license_id" value="{{$data->id}}">
                        <div class="row">
                            <div class="col-sm-12 text-right form-group compliance-form-actions">
                                <a href="{{ route('user.compliance.viewlicensepermit') }}" class="btn compliance-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary" style="font-size:13px">Save renewal</button>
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