@extends(request()->boolean('_dialog') ? 'layouts.module-dialog' : 'layouts.backend')
@section('record-workflow-module', 'complaint')
@section('record-workflow-title', 'Record rejection reason')
@section('content')
<div class="content">
    <div class="block block-rounded record-intake-card">
        <div class="block-content block-content-full">
            <form class="record-workflow-form risk-module-form" action="{{ route('complaintdissapprove') }}" method="post">
                @if(request()->boolean('_dialog'))
                    <input type="hidden" name="_dialog" value="1">
                @endif
                @csrf
                <input type="hidden" name="id" value="{{ $id }}">
                <div class="form-group">
                    <label for="rejection-reason">Reason for rejection</label>
                    <textarea id="rejection-reason" rows="5" class="form-control" name="reason" required></textarea>
                </div>
                <div class="record-intake-actions">
                    <button type="reset" class="btn btn-outline-primary">Reset</button>
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Are You Sure To Disapprove')">Disapprove</button>
                </div>
            </form>
        </div>
    </div>
</div>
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

                         {{-- <p>

                            <div class="col-6">
                                <!-- CRM -->
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/complaint/add">
                                    <div class="block-content text-center">
                                        <i class="si si-speedometer fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                        Add Complaint
                                        </p>
                                    </div>
                                </a>
                                <!-- END CRM -->
                            </div> --}}

                            <div class="col-6">
                                <!-- Products -->

                                <a class="block block-rounded block-link-shadow bg-body" href="/user/complaint/addcustomer">
                                    <div class="block-content text-center">
                                        <i class="fas fa-plus-square fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Add Customers
                                        </p>
                                    </div>
                                </a>
                                <!-- END Products -->
                            </div>
                            <div class="col-6">
                                <!-- Sales -->

                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/complaintmgmt">
                                    <div class="block-content text-center">
                                        <i class="far fa-list-alt fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                        <br>Register
                                        </p>
                                    </div>
                                </a>
                                <!-- END Sales -->
                            </div>
                            <div class="col-6">

                                <!-- Payments -->
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/complaint/list">
                                    <div class="block-content text-center">
                                        <i class="fas fa-address-card fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Customer List
                                        </p>
                                    </div>
                                </a>
                                <!-- END Payments -->
                            </div>
                            <div class="col-6">

                                <!-- Payments -->
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/complaint/my">
                                    <div class="block-content text-center">
                                        <i class="fas fa-clone fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            My Complaints
                                        </p>
                                    </div>
                                </a>
                                <!-- END Payments -->
                            </div>
                            <div class="col-6">
                               <br>
                                <!-- Payments -->
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/complaint/closedc"style="margin-top:-16px">
                                    <div class="block-content text-center"style="height:130px">
                                        <i class="fas fa-check-circle fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                           <br>Closed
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
<!-- END Apps Modal -->


@endsection




