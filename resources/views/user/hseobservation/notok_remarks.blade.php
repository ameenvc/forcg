@extends(request()->boolean('_dialog') ? 'layouts.module-dialog' : 'layouts.backend')
@section('content')
<div class="content safety-workspace safety-form cgbod-form">
@include('user.safety.header', ['safetyModule' => 'hseobservation', 'safetyPage' => 'notok_remarks', 'safetyTitle' => 'Return response for changes'])



                <!-- Hero -->

                <!-- END Hero -->
   
                <!-- Page Content -->
                <div class="content">
                    <!-- Your Block -->
                    <div class="block block-rounded">
                        <form data-safety-workflow-form action="{{url('user/hseobservation/reviewed_notok')}}" method="post" >
                            @if(request()->boolean('_dialog'))
                                <input type="hidden" name="_dialog" value="1">
                            @endif
                        {{ csrf_field() }}
                            
                            <div class="block-content">
                                <label class="col-form-label" for="safety-review-notes">Review notes</label>
                    <textarea id="safety-review-notes" rows="8"  class="form-control" name="action_remarks" required style="font-size:13px;"></textarea>
                                <br>
                                <input type="hidden" name="id" value="{{$id}}">
                                <div class="safety-response-footer"><button type="submit" class="btn btn-primary">Submit</button></div>
                            <br><br>
                            </div>
                        </form>
                    </div>
                    <!-- END Your Block -->
                </div>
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
