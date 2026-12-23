@extends(request()->boolean('_dialog') ? 'layouts.module-dialog' : 'layouts.backend')
@section('record-workflow-module', 'corrective')
@section('record-workflow-title', 'Request changes')
@section('content')



    <style>
        .breadcrumb>li+li:before {
            display: none !important;
        }

        .breadcrumb {
            font-size: 15px;
            padding: 0.75rem 1.25rem;
            background: #F6F7F9;
            border-bottom-right-radius: 0;
            border-bottom-left-radius: 0;
        }

        .risk-span-class {
            display: block;
            font-weight: bold;
            height: calc(1.5em + 0.75rem + 2px);
            padding: 0.375rem 0.75rem;
            font-size: 13px;
        }

        .high-rank {
            background: #F8D7D6;
            color: #E93A2D;
        }

        .moderate-rank {
            background: #FDF3D1;
            color: #F5C342;
        }

        .other-rank {
            background: #E5F0DB;
            color: #4EAD5B;
        }

    </style>


    <!-- Page Content -->
    <div class="content">


        <!-- Horizontal -->
        <div class="block block-rounded record-intake-card">

            <div class="block-content block-content-full">
                <!-- <div class="row">
                                <div class="col-lg-8"> -->
                <!-- Form Horizontal - Default Style -->
                <form class="record-workflow-form risk-module-form" action="{{ route('corrective.suggestchanges') }}" method="post">
                    @if(request()->boolean('_dialog'))
                        <input type="hidden" name="_dialog" value="1">
                    @endif
                    @csrf
                    <input type="hidden" name="id" value="{{ $id }}">
                    <input type="hidden" name="percent_status" value="{{ $status }}">
                    <div class="form-group">
                        <label for="remarks">Requested changes</label>
                        <textarea rows="4" class="form-control" id="remarks" name="remarks" required></textarea>
                    </div>
                    <fieldset class="form-group">
                        <legend class="record-field-legend">Do the actions need to be revised? <span class="text-danger">*</span></legend>
                        <div class="record-field-options">
                            <label for="yes2"><input type="radio" id="yes2" name="action_modified" value="yes" required> Yes</label>
                            <label for="no2"><input type="radio" id="no2" name="action_modified" value="no"> No</label>
                        </div>
                    </fieldset>
                    <div class="record-intake-actions">
                        <button type="reset" class="btn btn-outline-primary">Reset</button>
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Are You Sure To Submit')">Submit</button>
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
                                <div class="col-6">
                                    <!-- Products -->
                                    <a class="block block-rounded block-link-shadow bg-body" href="/user/corrective/corrissues">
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
                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/corrective/closedissue">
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
                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/corrective/openissue">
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

                                    <a class="block block-rounded block-link-shadow bg-body mb-0" href='/user/corrective/analysis' style="margin-top:6px">
                                        <div class="block-content text-center" style="height:130px">
                                            <i class="fas fa-chart-bar fa-2x text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                                Analysis
                                            </p>
                                        </div>
                                    </a>

                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<script src="{{ asset('js/jquery.min.js')}}"></script>
<script type="text/javascript">
    // $(document).ready(function() {
    //     $('#sel').select2({});
    //     $('#sel_freq').select2({});
    // });

</script>

@endsection
