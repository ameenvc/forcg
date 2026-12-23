@extends('layouts.backend')
@section('content')
<div class="content risk-module-page audit-workspace risk-form-page" data-audit-legacy="analysis">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.internalaudit.analysis'])
<div class="audit-legacy-content">
<div class="bg-body-light">
                    <div class="content content-full">
                        <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">

                            <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                                <ol class="breadcrumb breadcrumb-alt">
                                    <li class="breadcrumb-item">Audit Management</li>
                                    <li class="breadcrumb-item" aria-current="page">
                                        <a class="link-fx" href="">Analysis</a>
                                    </li>
                                </ol>
                            </nav>
                        </div>
                    </div>
                </div>

  <!-- Page Content -->

  <div class="content">
        <!-- Horizontal -->
            <div class="block block-rounded">
            <div class="block-content">
                                                                <div>
                                                                    <table>
                                                                        <tr>
                                                                            <form data-draft-module="audit" class="risk-module-form" action="{{url('/user/internalaudit/analysisfilter')}}" method="post" >
                                                                                {{csrf_field()}}
                                                                                <div class="col-md-4">
                                                                                    <td>

                                                                                        <select class="form-control"  name="year">
                                                                                            <option value="" selected>Select Year</option>

                                                                                            <?php for ($year=2019; $year <= 2050; $year++): ?>
                                                                                                              <option value="<?=$year;?>"><?=$year;?></option>
                                                                                                    <?php endfor; ?>
                                                                                        </select>
                                                                                    </td>
                                                                                </div>


                                                                                <td>
                                                                                    <div class="form-group">
                                                                                        <input type="submit" value="Go" class="btn btn-dark">
                                                                                    </div>

                                                                                </td>

                                                                                </td>

                                                                                </form>
                                                                        </tr>
                                                                    </table>
                                                                </div>
                                                            </div>
                                            <div class="block-content block-content-full">
                                             <div class="scrollable" >

                                                <div class="container">
                                                    <div class="row">
                                                        <div class="col-sm-12">
                                                            {!! $chart->container() !!}
                                                        </div>
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-sm-12">
                                                            {!! $chart4->container() !!}
                                                        </div>
                                                    </div>
                                                    <br>
                                                    <div class="row">
                                                        <div class="col-sm-12">
                                                            {!! $chart5->container() !!}
                                                        </div>
                                                    </div>

                                                </div>




                                                <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.1/Chart.min.js" charset="utf-8"></script>
                                                        {!! $chart->script() !!}

                                                        {!! $chart4->script() !!}
                                                        {!! $chart5->script() !!}

                                            </div>
                                        </div>
  		                            </div>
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
                                        <a class="block block-rounded block-link-shadow bg-body" href="/user/auditschedule">
                                            <div class="block-content text-center">
                                                <i class="far fa-list-alt fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Audit Schedule
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Products -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Sales -->
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/internalaudit/auditorslist">
                                            <div class="block-content text-center">
                                                <i class="fas fa-address-card fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                   <br> Auditors List
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Sales -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Payments -->
                                        <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/internalaudit/auditlog">
                                            <div class="block-content text-center">
                                                <i class="fas fa-calendar-check fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    <br>Audit Log
                                                </p>
                                            </div>
                                        </a>
                                        <!-- END Payments -->
                                    </div>
                                    <div class="col-6">
                                        <!-- Sales -->
                                        <a class="block block-rounded block-link-shadow bg-body mb-2" href="/user/internalaudit/closedaudits">
                                            <div class="block-content text-center">
                                                <i class="fas fa-check-circle fa-2x text-primary"></i>
                                                <p class="font-w600 font-size-sm mt-2 mb-3">
                                                    Closed Audits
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
                                                    Analysis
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
</div>
</div>
@endsection