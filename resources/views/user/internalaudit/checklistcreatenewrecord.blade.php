@extends('layouts.multiselect')
@section('content')
<div class="content risk-module-page audit-workspace risk-form-page" data-audit-legacy="checklistcreatenewrecord">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.internalaudit.checklistcreatenewrecord'])
<div class="audit-legacy-content">


<div class="bg-body-light">
                    <div class="content content-full">
                        <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">

                            <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                                <ol class="breadcrumb breadcrumb-alt">
                                    <li class="breadcrumb-item">Audit Management</li>
                                    <li class="breadcrumb-item" aria-current="page">
                                        <a class="link-fx text-dark" href=""> Checklist Library</a>
                                    </li>
                                    <li class="breadcrumb-item" aria-current="page">
                                        <a class="link-fx text-dark" href="">Create New Record</a>
                                    </li>
                                    <li class="breadcrumb-item" aria-current="page">
                                        <a class="link-fx" href="">
                                             @if($checklist->division_id!=null)
                                                    <span>
                                                        {{ucfirst($listing_name)}}
                                                    </span>
                                                @elseif($checklist->area_id!=null)
                                                <span>
                                                    {{ucfirst($listing_name)}}
                                                </span>
                                                @else
                                                <span class="text-primary">
                                                        {{ucfirst($listing_name)}}
                                                    </span>
                                                @endif
                                            </a>
                                    </li>
                                    <li class="breadcrumb-item" aria-current="page">
                                        <a class="link-fx" href="">
                                         <span>
                                            {{ucfirst($checklist->checklist_name)}}
                                         </span>
                                        </a>
                                    </li>
                                    <!-- <li class="breadcrumb-item" aria-current="page">
                                        <a class="link-fx text-danger" href="{{route('checklistnewrecord',['id'=>$checklist->id])}}">Back</a>
                                    </li>  -->
                                </ol>
                            </nav>
                        </div>
                    </div>
 </div>


<div class="content">
    <div class="block block-rounded" >
        <div class="block-content block-content-full">
            <!-- <div class="scrollable" id="content">  -->
            @if(Session::has('msg'))
                            <div class="alert alert-success">
                                <a class="close" data-dismiss="alert">×</a>
                                {!!Session::get('msg')!!}
                            </div>
                        @endif
                        <!-- <div class="maintable"> -->
            <form data-draft-module="audit" class="risk-module-form mb-5" action="{{route('insertchecklistnewrecord')}}" method="POST" enctype="multipart/form-data">

             @csrf

              <div class="row">
                <div class="col-lg-12 col-md-6">

                <table class="table table-borderless">

                                    <tr>
                                        <td  class="text-left col-form-label innercontent font-weight-bold text-center">Audit Checklist #</td>
                                        <td>
                                        <input type="text" class="form-control"  id="auditcheckid" name="auditcheckid" value="{{$auditchecklistid}}" readonly/>
                                       </td>

                                       <td  class="text-left col-form-label innercontent font-weight-bold text-center">Checklist Name</td>
                                        <td>
                                           <input type="text" class="form-control innercontent" name="checklistname" id="checklistname" value="{{ucfirst($checklist->checklist_name)}}"  readonly/>
                                        </td>

                                       <td  class="text-left col-form-label innercontent font-weight-bold text-center">{{$category}}</td>
                                        <td>
                                          <input type="text" class="form-control innercontent" value="{{ucfirst($listing_name)}}" readonly/>
                                       </td>
                                       <?php
                                          $today=Carbon\Carbon::now()->toDateTimeString();
                                          $today=Carbon\Carbon::parse($today);
                                       ?>
                                       <input type="hidden"   id="addeddate" name="addeddate" value="{{$today->format('d/m/Y')}}">
                                       <input type="hidden" class="" name="auditoremail" id="auditoremail"  />
                                       <input type="hidden"  name="audit_id" value="{{$audits->id}}"  />
                                    </tr>

                                </table>

                </div>
              </div>


            <div class="row" >
                <div class="col-lg-12 col-md-6">

            <!-- <div class="maintable"> -->

            <table >
              <tr id="record"><td>
                    <table class="table table-bordered">
                                 <!-- <tr class="bg-secondary">                     -->
                      <tr><td colspan="8">
                            <table>
                                <tr>
                                    <td  class="innercontent">Audit Progress</td>
                                    <td>
                                        @include('shared.module-progress', ['percent' => 0, 'label' => 'Checklist progress'])
                                    </td>

                                    <td  class="text-left col-form-label innercontent">Total Check points</td>
                                    <td><a href="#">{{$totalpoints}}</a></td>

                                    <td  class="text-left col-form-label innercontent">Completed</td>
                                    <td><a href="#">0</a></td>

                                    <td  class="text-left col-form-label innercontent">Remaining</td>
                                    <td><a href="#">0</a></td>

                                </tr>
                            </table>
                            </td>
                        </tr>

                            <tr><td colspan="8">
                                <table>
                                    <tr>
                                        <td  class="text-left col-form-label innercontent">Audit ID</td>
                                        <td>
                                          <a href="#">{{$audits->aud_id}}</a>
                                          <input type="hidden" class="form-control innercontent" name="audit_name" id="audit_name" value="{{$audits->aud_id}}" readonly/>
                                        </td>
                                        <td  class="text-left col-form-label innercontent">Auditor</td>
                                        <td>
                                          <a href="#">{{$audits->auditors}}</a>
                                          <input type="hidden" class="form-control innercontent" name="auditor" id="auditor" value="{{$audits->auditors}}" readonly/>
                                        </td>
                                        <td  class="text-left col-form-label innercontent">Auditee</td>
                                        <td>
                                         <a href="#">{{$audits->contact}}</a>
                                         <input type="hidden" class="form-control innercontent" name="contact" id="contact" value="{{$audits->contact}}" readonly/>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td  class="text-left col-form-label innercontent">Audit Date From</td>
                                        <td><input type="text" class="form-control"  id="auditfrmdate" name="auditfrmdate" value="{{date('d-m-Y',strtotime($audits->date))}}"   readonly></td>
                                        <td  class="text-left col-form-label innercontent">Audit Date To</td>
                                        <td colspan="3"><input type="text" class="form-control"  id="audittodate" name="audittodate" value="{{date('d-m-Y',strtotime($audits->enddate))}}"   readonly></td>

                                    </tr>
                                </table>
                            </td></tr>

                            <input type="hidden" name="audtchecklistid"  value="{{$auditchecklistid}}" />
                            <input type="hidden" name="audit_checklist_id_year"  value="{{$auditchecklistidyear}}" />

                            <input type="hidden" name="totalpoints"  value="{{$totalpoints}}" />
                            <input type="hidden" name="count"  value="{{$count}}" />
                    </table>
                    </td></tr>
            </table></div></div>

            <div class="row">
                <div class="col-lg-12 col-md-6">

                <div class="maintable">
                <table class="table table-bordered">
                        <tr><td colspan="8"></td></tr>

                             <tr class="freezestand">
                                <!-- <td class="text-center"></td> -->
                                <td class="text-center">#</td>
                                <td class="text-center">Control Area</td>
                                <td class="text-center">Purpose </td>
                                <td class="text-center">Items to be Verified</td>
                                <td class="text-center">Item Verified</td>
                                <td class="text-center">Conformance</td>
                                <td class="text-center">Remarks</td>
                                <td class="text-center"></td>
                             </tr>
                                <?php
                                   $sno = 1;
                                ?>
                           @foreach($titles as $title)
                            <tr>
                                <td colspan="8" class="font-weight-bold">
                                  <span>Section {{$sno++}} : {{ucfirst($title->title)}}</span>
                                  <input type="hidden" name="title_id" value="{{$title->id}}"/>
                               </td>
                            </tr>

                                <?php
                                    $mainnum = $sno - 1;
                                    $no = 1;
                                    $allpoints = DB::table('audit_checklist_points')->where('checklist_title_id',$title->id)->get();
                                    $arrid = 0;
                                ?>
                        @foreach($allpoints as $point)

                                <tr>
                                    <!-- <td class="text-center">
                                           <input type="checkbox"  id="{{$point->id}}" name="id[]">
                                    </td> -->
                                    <td class="innercontent font-weight-normal">{{$mainnum}}.{{$no++}}</td>
                                    <td class="font-weight-normal innercontent">
                                       <span>{!! nl2br(e($point->points)) !!}</span>
                                    </td>
                                    <td class="innercontent font-weight-normal">{!! nl2br(e($point->purpose)) !!}</td>
                                    <td class="innercontent font-weight-normal">{!! nl2br(e($point->items_verified)) !!}</td>

                                    <td class="innercontent font-weight-normal">
                                        <textarea class="form-control" id="items_verified_new" name="items_verified_new[]"></textarea>
                                    </td>
                                    <td class="innercontent font-weight-normal">
                                        <select class="form-control" name="conformance[]" id="conformance">
                                            <option value="">{{ count($conformance)?'Not assessed':'No results configured — contact the audit coordinator' }}</option>
                                                @foreach($conformance as $conf)
                                                <option value="{{$conf->id}}">{{ \App\Services\AuditPresentation::conformance($conf->stage) }}</option>
                                                @endforeach
                                            </select>
                                    </td>
                                    <td class="innercontent font-weight-normal">
                                       <textarea class="form-control" id="remarks" name="remarks[]"></textarea>
                                       <input type="hidden" name="points_id[]" value="{{$point->id}}"/>
                                       <input type="hidden" name="checklistmainid"  value="{{$checklist->id}}"/>
                                        <input type="hidden" name="auditchecklistid[]" value="{{$auditchecklistid}}" />
                                        <input type="hidden" name="addedby_userid[]"  value="{{Auth::user()->id}}"/>
                                        @if($checklist->department_id!=null)
                                        <input type="hidden" name="departmentid"  value="{{$checklist->department_id}}"/>
                                        @elseif($checklist->division_id!=null)
                                        <input type="hidden" name="division_id"  value="{{$checklist->division_id}}"/>
                                        @elseif($checklist->area_id!=null)
                                        <input type="hidden" name="area_id"  value="{{$checklist->area_id}}"/>
                                        @endif
                                        <input type="hidden" name="auditchecklistidyear[]" value="{{$auditchecklistidyear}}" />

                                       <input type="hidden" name="createdate[]" id="createdate[{{$arrid}}]" value="{{date('Y-m-d')}}"/>

                                    </td>
                                    <td>
                                        <div class="btn-group m-auto d-flex justify-content-center">
                                          <button type="submit" class="btn btn-sm btn-alt-secondary mr-1 mb-3" data-toggle="tooltip" title="Proceed to add attachments">
                                            <i class="fa fa-2x fa-angle-double-right" ></i>
                                           </button>
                                    </td>
                                </tr>

                           <?php $arrid = $arrid+1;?>
                        @endforeach
                        @endforeach

                        <!-- <tr>
                            <td colspan="8" >
                                <input type="submit" class="font-weight-normal btn btn-primary" name="save" value="Submit"/>
                            </td>
                        </tr>                                          -->
                </table>
                </div></div>
                </div>

                <div class="row">
                <div class="col-lg-12 col-md-6">
                    <table class="table table-borderless">
                    <tr>
                            <td  >
                                <input type="submit" class="font-weight-normal btn btn-primary" name="save" value="Submit"/>
                            </td>
                        </tr>
                    </table>
                </div>
              </div>
             </div>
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
                            <div class="col-6">
                                <a class="block block-rounded block-link-shadow bg-body" href="/user/auditschedule">
                                    <div class="block-content text-center">
                                        <i class="far fa-list-alt fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Audit Schedule
                                        </p>
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/internalaudit/auditorslist">
                                    <div class="block-content text-center">
                                        <i class="fas fa-address-card fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            <br> Auditors List
                                        </p>
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href="/user/internalaudit/auditlog">
                                    <div class="block-content text-center">
                                        <i class="fas fa-calendar-check fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            <br>Audit Log
                                        </p>
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <a class="block block-rounded block-link-shadow bg-body mb-2" href="/user/internalaudit/closedaudits">
                                    <div class="block-content text-center">
                                        <i class="fas fa-check-circle fa-2x text-primary"></i>
                                        <p class="font-w600 font-size-sm mt-2 mb-3">
                                            Closed Audits
                                        </p>
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <a class="block block-rounded block-link-shadow bg-body mb-0" href='/user/internalaudit/analysis'>
                                    <div class="block-content text-center">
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
</div>
@endsection
@section('js_after')
<script>
     function autoResizeDiv(height) {
            document.getElementById('content').style.height = (height) + 'px';
        }
        window.onresize = autoResizeDiv;
        autoResizeDiv(window.innerHeight - 240);
</script>
@endsection






