@extends(request()->boolean('_dialog') ? 'layouts.module-dialog' : 'layouts.backend')
@section('content')
<div class="content safety-workspace safety-form cgbod-form">
@include('user.safety.header', ['safetyModule' => 'hseobservation', 'safetyPage' => 'suggestchanges', 'safetyTitle' => 'Request changes'])



                <!-- Hero -->

                <!-- END Hero -->

                <!-- Page Content -->
                <div class="content">


                   <!-- Horizontal -->
                    <div class="block block-rounded" style="box-shadow: 0px 0px 15px;background-color: #ffffff;">
                        <div class="block-content block-content-full">
                            <!-- <div class="row">
                                <div class="col-lg-8"> -->
                                    <!-- Form Horizontal - Default Style -->
                                    <form data-safety-workflow-form action="{{route('hseobservation.suggestchanges')}}" method="post" >
                                        @if(request()->boolean('_dialog'))
                                            <input type="hidden" name="_dialog" value="1">
                                        @endif
                                        {{csrf_field()}}
                                        <div class="jumbotron jumbotron-fluid">
                                            <div class="container">

                                                <label class="col-form-label" for="safety-review-notes">Review notes</label>
                    <textarea id="safety-review-notes" rows="6"  class="form-control" name="remarks" style="font-size:13px; " required>{{ old('remarks') }}</textarea>
                                                <br>

                                                <div class="form-group col-sm-12" style="display:inline-block;width:98.5%;">
                                                    <label class="col-form-label" style="font-size: 13px;">Actions required to be modified again?<span class="text-danger">*</span</label>
                                                    <input style="margin-right:4px;margin-left:10px;" type="radio" value="yes" id="yes2"  name="action_modified" required><label style="font-size: 13px;">Yes</label>
                                                    <input style="margin-right:4px;margin-left:10px;" type="radio" value="no" id="no2"  name="action_modified"><label style="font-size: 13px;">No</label>
                                                </div>

                                                <input type="hidden" name="id" value="{{$id}}">
                                                <div class="safety-response-footer mt-3">
                                                    <button type="reset" class="btn btn-outline-primary">Reset</button>
                                                    <button type="submit" class="btn btn-primary">Submit</button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                    <!-- END Form Horizontal - Default Style -->

                                <!-- </div>
                            </div> -->
                        </div>
                    </div>
                    <!-- END Horizontal -->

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
                                            <div class="block-content text-center" style="height:130px">
                                                <i class="fas fa-plus-circle fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                Add Issue
                                                </p>
                                            </div>
                                        </a>

                                    </div> -->
                                    <div class="col-6">
                                        <!-- Products -->
                                        <a class="block block-rounded block-link-shadow bg-body" href="/user/hseobservation/issues">
                                            <div class="block-content text-center" style="height:130px">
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
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/hseobservation/closedissue">
                                            <div class="block-content text-center" style="height:130px">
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
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/hseobservation/openissue">
                                            <div class="block-content text-center" style="height:130px">
                                            <i class="fas fa-clone fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    My Open Issues
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Sales -->
                                    </div>
                                    <div class="col-6">
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/hseobservation/analysis">
                                            <div class="block-content text-center" style="height:130px">
                                                <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Analysis
                                                </p>
                                            </div>
                                        </a>
                                    </div>
                                    <!-- <div class="col-6">

                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/actionsystem/analysis" style="margin-top:6px">
                                            <div class="block-content text-center" style="height:130px">
                                                <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Analysis
                                                </p>
                                            </div>
                                        </a>

                                    </div>   -->

                        </div>
                    </div>
                </div>
            </div>
        </div>
    <!-- </div>-->



    </div>
            <!-- END Apps Modal -->


</div>
@endsection
