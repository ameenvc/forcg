@extends('pages.datatables')

@section('content')
<div class="content risk-module-page audit-workspace risk-form-page" data-audit-legacy="closedaudits">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.internalaudit.closedaudits'])
<div class="audit-page-tools" aria-label="Audit page actions"><div class="audit-tools-group" data-audit-tools="exportadd">
<div class="input-group input-group-sm">
                            <a href="" class="btn btn-sm btn-dual" onclick="return fnCovertTable('print')">

                                <i class="fa fa-print  fa-1x"></i>

                            </a>
  </div>
<div class="input-group input-group-sm">
<button type="button" class=" btn-sm btn-dual btn btn-default dropdown-toggle mr-0 mb-0" data-toggle="dropdown">
    <i class="fa fa-file-export fa-1x"></i>
</button>
<ul class="dropdown-menu" role="menu">
<li>
    <!--change route as below-->
        <form  class="" method="post" action="{{url('/user/convert/file/'.'tvalue4')}}">
            @csrf
            <button onclick="return fnCovertTable('pdf')">Pdf</i></button>
            <!--change hidden input type id as below-->
            <input type="hidden"  id="tvalue4" name="tvalue4"/>
        </form>
    </li>
    <li><button  onclick="fnCovertTable('excel')">Excel</button></li>
    <li><button  onclick="fnCovertTable('word')">Word</button></li>
</ul>
</div>

<div class="input-group input-group-sm">
<a type="button"  href="{{url('/user/internalaudit/addaudit')}}" class="btn btn-sm btn-dual">
<i class="fa fa-1x fa-plus"></i>
</a>
</div>
</div></div>
<div class="audit-legacy-content">






    <?php $data=$data1=$data3=[]; ?>
    <input type="hidden" value="a4" id="tabselected">
          <div class="content">
                   <div class="block block-rounded">
                       <div class="block-content block-content-full">
                            <div id="content">
                                <table class="move">
                                    <tr>
                                    <th>
                                    <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                                            <ol class="breadcrumb breadcrumb-alt">
                                                <li class="breadcrumb-item">Audit Management</li>
                                                <li class="breadcrumb-item" aria-current="page">
                                                    <a class="link-fx" href="">Closed Audits</a>
                                                </li>
                                            </ol>
                                        </nav>
                                    </th>
                                    </tr>
                                    </table>
                                    <table class="table table-bordered table-striped table-vcenter js-dataTable-full">

                                <thead>
                                    <tr>
                                        <th class="text-center" >S.No</th>
                                                    <th class="text-center" >Audit ID</th>
                                                    <th class="text-center">Department</th>
                                                    <th class="text-center">Auditors</th>
                                    <th class="text-center">Auditee</th>
                                    <th class="text-center">From Date</th>
                                    <th class="text-center">To Date</th>
                                    <th class="text-center">Process Stage</th>
                                    <th class="text-center">View</th>

                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no=0;?>
                                    @foreach($data4 as $value)
                                    <?php
                                  $rr=$value->id;
                                  $dept = DB::table('departments')->where('id',$value->department)->value('departmentname');
                                 ?>

                                    <tr>
                                       <td class="text-center ">{{$no=$no+1}}</td>

                                        <td class="text-center ">{{$value->aud_id}}</td>


                                        <td class="font-w600 ">
                                            <a href="#">{{$dept}}</a>
                                        </td>

                                        <td class="font-w600 ">
                                            <a href="#">{{$value->auditors}}</a>
                                        </td>
                                        <td class="d-none d-sm-table-cell ">
                                            <em class="text-muted">{{$value->contact}}</em>
                                         </td>
                                         <td class="text-center ">{{$value->date}}</td>
                                         <td class="text-center " >{{ $value->enddate}}</td>
                                         <td class="d-none d-sm-table-cell">

                                         <span class="badge badge-success">{{$value->status}}</span>

                                         </td>








                                    <td>
                                        <a class="btn register-view-button audit-view-button" href="{{ route('audit.record',$value->id) }}" data-audit-preview title="View details" aria-label="View details">@include('user.audit.shared.icon',['auditIcon'=>'eye'])</a>
                                        <div id="viewModal{{$value->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h2 class="modal-title">Detailed View</h2>
                                                </div>
                                                <table class="table table-striped">
                                                    <tr>
                                                        <th>Audit id</th>
                                                        <td>{{ $value->aud_id }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Department</th>
                                                        <td>{{ $dept }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Scope of audit</th>
                                                        <td><?php echo nl2br($value->scope)?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Auditors</th>
                                                        <td>{{ $value->auditors }}</td>
                                                    </tr>

                                                    <tr>
                                                        <th>Auditee</th>
                                                        <td>{{ $value->contact }}</td>
                                                     </tr>
                                                    <tr>
                                                        <th>From date</th>
                                                        <td>{{$value->date}}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Time</th>
                                                        <td>{{$value->time}}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>To date</th>
                                                        <td>{{$value->enddate}}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Focus</th>
                                                         {{-- <td>{{nl2br($value->focus) }}</td>   --}}
                                                         <td><?php echo nl2br($value->focus)?></td>
                                                </tr>
                                                <tr>
                                                    <th>Budgeted hours</th>
                                                    <td>{{$value->budgeted}}</td>
                                                </tr>
                                                <tr>
                                                    <th>Quarter</th>
                                                    <td>{{$value->quarter}}</td>
                                                </tr>
                                                    <tr>
                                                        <th>Process stage</th>
                                                        <td>

                                            <span class="badge badge-success">{{$value->status}}</span>

                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th>Added at</th>
                                                        <td>{{$value->created_at}}</td>
                                                    </tr>
                                                </table>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>


                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        </div>
                    </div>
                    <!-- END Dynamic Table Full -->
                </div>
            <!--</div>
        </div>-->


<script>
      function autoResizeDiv(height) {
            document.getElementById('content').style.height = (height) + 'px';
        }
        window.onresize = autoResizeDiv;
        autoResizeDiv(window.innerHeight - 100);
</script>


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

            @include('exporting.forauditmanagement')


</div>
</div>
@endsection



