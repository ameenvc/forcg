@extends('pages.datatables')
@section('content')
<div class="content risk-module-page audit-workspace risk-form-page" data-audit-legacy="subfolder">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.internalaudit.subfolder'])
<div class="audit-legacy-content">









                <!-- END Hero -->

                <!-- page content -->
                <div class="content">

                    <!-- Dynamic Table Full -->
                    <div class="block block-rounded" >
                    <div class="block-content block-content-full">
                            <div >
                       <div class="row gutters-tiny py-3 px-3">
                            @if(count($years)>0)
                             @for($i=0;$i<count($years);$i++)
                                <div class="col-2">
                                    <!-- Products -->
                                    <a class="block block-rounded block-link-shadow bg-body" href="/user/internalaudit/auditschedule/{{Session::get('auditdept')}}/{{$years[$i]}}">
                                        <div class="block-content text-center">
                                            <i class="far fa-folder-open fa-2x text-primary"></i>
                                            <p class="font-w600 font-size-sm mt-2 mb-3">
                                             <br>{{$years[$i]}}
                                            </p>
                                        </div>
                                    </a>
                                    <!-- END Products -->
                                </div>
                                @endfor
                              @endif

                                </div>

                                </div>
                                <!--</div>-->

                    </div>
                    </div>
                    <!-- end of page content -->
<!-- Footer -->


<!-- END Footer -->

            <!-- END Footer -->

            <!-- Apps Modal -->
            <!-- Opens from the modal toggle button in the header -->
            <!-- END Apps Modal -->







</div></div>
@endsection







