@extends('layouts.multiselect')
@section('record-workflow-module', 'corrective')
@section('record-workflow-title', 'Review action status')
@section('content')
<!doctype html>
<html lang="en">
<head>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <style>
        .titleheading {
            font-size: 10px !important;
            text-transform: capitalize !important;
            position: sticky !important;
            position: relative !important;
            top: 2px !important;
            font-weight: 600 !important;
        }

        .td-class {
            text-align: center !important;
            font-size: 10px !important;
        }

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

        .border-3 {
            border-width: 3px !important;
        }

        .font-15 {
            font-size: 12px !important;
        }
        .scrollable{
            height:100%;
            overflow-x: scroll;
            overflow-y: scroll;
        }
    </style>

</head>

<body>


    <!-- Page Content -->
    <div class="content">

        <!-- Horizontal -->
        <div class="block block-rounded record-intake-card">
            <div class="block-content block-content-full">
                <nav class="d-flex flex-column flex-lg-row items-center justify-content-between gap-2">
                    <a href="javascript:void(0)" class="btn btn-lg btn-alt-secondary bg-transparent w-100 text-start fs-sm d-flex align-items-center justify-content-between gap-3">
                        <div class="flex-grow-0 rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="fa fa-fw fa-check"></i>
                        </div>
                        <div class="flex-grow-1 text-left ml-2">
                            <div class="font-15">Add&nbsp;Issue</div>
                            <div class="fw-normal">Fill all required</div>
                        </div>
                    </a>
                    <a href="javascript:void(0)" class="btn btn-lg btn-alt-secondary bg-transparent w-100 text-start fs-sm d-flex align-items-center justify-content-between gap-3">
                        <div class="flex-grow-0 rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="fa fa-fw fa-check"></i>
                        </div>
                        <div class="flex-grow-1 text-left ml-2">
                            <div class="font-15">Entry&nbsp;Review</div>
                            <div class="fw-normal">Open CA</div>
                        </div>
                    </a>

                    <a href="javascript:void(0)" class="btn btn-lg btn-alt-secondary bg-transparent w-100 text-start fs-sm d-flex align-items-center justify-content-between gap-3">
                        <div class="flex-grow-0 rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="fa fa-fw fa-check"></i>
                        </div>
                        <div class="flex-grow-1 text-left ml-2">
                            <div class="font-15">ProposeAction</div>
                            <div class="fw-normal">My Open CA</div>
                        </div>
                    </a>
                    <a href="javascript:void(0)" class="btn btn-lg btn-alt-secondary bg-transparent w-100 text-start fs-sm d-flex align-items-center justify-content-between gap-3">
                        <div class="flex-grow-0 rounded-circle border border-3 border-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            4
                        </div>
                        <div class="flex-grow-1 text-left ml-2">
                            <div class="font-15">Review&nbsp;Action</div>
                            <div class="fw-normal">Open CA</div>
                        </div>
                    </a>
                    <a href="javascript:void(0)" class="btn btn-lg btn-alt-secondary bg-transparent w-100 text-start fs-sm d-flex align-items-center justify-content-between gap-3">
                        <div class="flex-grow-0 rounded-circle bg-body-dark d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            5
                        </div>
                        <div class="flex-grow-1 text-left ml-2">
                            <div class="font-15">Update&nbsp;Progress</div>
                            <div class="fw-normal">My Open CA</div>
                        </div>
                    </a>
                    <a href="javascript:void(0)" class="btn btn-lg btn-alt-secondary bg-transparent w-100 text-start fs-sm d-flex align-items-center justify-content-between gap-3">
                        <div class="flex-grow-0 rounded-circle bg-body-dark d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            6
                        </div>
                        <div class="flex-grow-1 text-left ml-2">
                            <div class="font-15">Closure&nbsp;Review</div>
                            <div class="fw-normal">Open CA</div>
                        </div>
                    </a>


                </nav>
            </div>


            <div class="block-content block-content-full">
                <div class="row">
                    <div class="col-lg-12">
                        <!-- Form Horizontal - Default Style -->
                        <form class="record-workflow-form risk-module-form mb-5" action="{{route ('user.corrective.approved')}}" enctype="multipart/form-data" method="post" files="true"  onsubmit="return approveReview()">
                            @include('shared.forms.section-heading', [
                                'number' => '01',
                                'headingId' => 'record-review-form-heading',
                                'title' => "Review proposed actions",
                                'description' => "Check whether the proposed actions address the recorded root cause.",
                            ])
                            {{csrf_field()}}
                            @if(request()->boolean('_dialog'))<input type="hidden" name="_dialog" value="1">@endif
                            <input type="hidden" name="posted" value="{{Auth::user()->email}}">
                            <input type="hidden" name="postedby" value="{{Auth::user()->employeeid}}">

                            @include('sweet::alert')

                            @if(count($data)>0)
                            @foreach($data as $dat)
                            @php $rr=$dat->id ;
                            $dept = DB::table('departments')->where('id',$dat->department)->value('departmentname');
                            @endphp
                            <input type="hidden" name="id" value="{{$dat->id}}">
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size:13px;">Issue id</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="name" name="name" style="font-size:13px;" value="{{$dat->issueid}}" readonly="">
                                    </div>
                                </div>

                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" style="font-size:13px;">Type</label>
                                    <div class="col-sm-12">
                                        @if($dat->type=='-' || $dat->type=='')
                                        <input type="text" class="form-control" id="type" style="font-size:13px;" name="type" value="{{$dat->type ? $dat->type : ''}}" readonly="">
                                        @else
                                        <input type="text" class="form-control" id="type" style="font-size:13px;" name="type" value="{{$dat->typ ? $dat->typ->name : ''}}" readonly="">
                                        @endif
                                    </div>
                                </div>

                                <div class="form-group col-sm-6" id="category-div">
                                    <label class="col-sm-12 col-form-label" style="font-size:13px;">Category</label>
                                    <div class="col-sm-12">
                                        @if($dat->category=='Legal Requirement')
                                        <input type="text" class="form-control" id="category" style="font-size:13px;" name="category" value="{{$dat->category ? $dat->category : '' }}" readonly="">
                                        @elseif($dat->category=='Incident Investigation')
                                        <input type="text" class="form-control" id="category" style="font-size:13px;" name="category" value="{{$dat->category ? $dat->category : '' }}" readonly="">
                                        @elseif($dat->category=='Management Review')
                                        <input type="text" class="form-control" id="category" style="font-size:13px;" name="category" value="{{$dat->category ? $dat->category : '' }}" readonly="">
                                        @else
                                        <input type="text" class="form-control" id="category" style="font-size:13px;" name="category" value="{{$dat->cat ? $dat->cat->categoryname : '' }}" readonly="">
                                        @endif
                                    </div>
                                </div>

                                @php
                                $category = App\Categories::where('id', $dat->category)->first();
                                $enable_source = $category ? $category->enable_source : null;
                                @endphp

                                {{-- @if($enable_source) --}}
                                <div class="form-group col-sm-6 {{$enable_source ? '' : 'd-none'}}" id="source_field">
                                    <label class="col-sm-12 col-form-label" for="source" style="font-size:13px;">Source</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="source" style="font-size:13px;" name="source" value="{{ $dat->source }}">
                                    </div>
                                </div>
                                {{-- @endif --}}
                                <div class="form-group col-sm-6 {{$dat->categoryDetectionStage ? '' : 'd-none'}}">
                                    <label class="col-sm-12 col-form-label" for="detection_stage_field" style="font-size:13px;">{{$detectionStageLabel ? $detectionStageLabel->name : 'Detection Stage'}} <span class="text-danger">{{in_array(Auth::user()->email,$issue_reviewers) ? '*' : '' }}</span></label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" style="font-size: 13px;" value="{{ $dat->categoryDetectionStage ? $dat->categoryDetectionStage->name :'' }}" readonly>
                                    </div>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="title" style="font-size:13px;">Title</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="title" style="font-size:13px;" name="title" value="{{$dat->title}}">
                                    </div>
                                </div>

                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="observation" style="font-size:13px;">Observation</label>
                                    <div class="col-sm-12">
                                        <textarea type="text" class="form-control" id="observation" style="font-size:13px;" name="observation" placeholder="Enter observation">{{$dat->observation}}</textarea>
                                    </div>
                                </div>
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="name" style="font-size:13px;">Is this a previously occurred NCR?</label>
                                    <div class="col-sm-12">
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" value="yes" {{$dat->is_previously_occurred=='yes' ? 'checked' : 'disabled'}}>
                                            <label class="form-check-label" for="ncr_yes" style="font-size:13px;">Yes</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" value="no" {{$dat->is_previously_occurred=='no' ? 'checked' : 'disabled'}}>
                                            <label class="form-check-label" for="ncr_no" style="font-size:13px;">No</label>
                                        </div>   
                                    </div>
                                </div>
                                <div class="form-group {{$dat->is_previously_occurred=='yes' ? '' : 'd-none'}} col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="no_of_occurrence" style="font-size:13px;">No. of Occurrence</label>
                                    <div class="col-sm-12">
                                        <input type="number" placeholder="Enter No. of Occurrence" class="form-control" style="font-size:13px;"  value="{{$dat->no_of_occurrence}}" readonly>
                                    </div>
                                </div>
                                @php 
                                    $valueNcr = null;
                                    if($dat->previousNcrReferenceRelation)
                                        $valueNcr = $dat->previousNcrReferenceRelation->issueid.' - '.$dat->previousNcrReferenceRelation->title;
                                    elseif($dat->previous_ncr_reference==0)
                                        $valueNcr = "Other";
                                @endphp
                                <div class="form-group {{$dat->is_previously_occurred=='yes' ? '' : 'd-none'}} col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="previous_ncr_reference" style="font-size:13px;">Previous NCR Reference</label>
                                    <div class="col-sm-12">
                                        <input type="text" placeholder="Previous NCR Reference" class="form-control" style="font-size:13px;"  value="{{$valueNcr}}" readonly>
                                    </div>
                                    <div class="col-sm-12 mt-2 {{$dat->previous_ncr_reference!=0 || $dat->previous_ncr_reference==null ? 'd-none' : ''}}" id="otherNcrReferenceDiv">
                                        <input readonly type="text" class="form-control" id="other_ncr" style="font-size:13px;" name="other_ncr" placeholder="Enter Previous NCR Reference" value="{{$dat->other_previous_ncr_reference}}">
                                    </div>
                                </div>
                                <div class="form-group col-sm-12">
                                    <label class="col-sm-12 col-form-label" for="agreedaction" style="font-size:13px;">Recommended action</label>
                                    <div class="col-sm-12">
                                        <textarea type="text" class="form-control" id="agreedaction" style="font-size:13px;" name="agreedaction">{{$dat->agreedaction}}</textarea>
                                    </div>
                                </div>

                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="financial_loss" style="font-size:13px;">Financial Loss</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="financial_loss" style="font-size:13px;" name="financial_loss" value="{{ $dat->financial_loss }}" {{!in_array(Auth::user()->email, $issue_reviewers) ? 'readonly' : ''}}>
                                        <span id="error_financial_loss" style="color:red; font-size: 12px; margin-left:10px;"></span>
                                    </div>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label class="col-sm-12 col-form-label" for="potential_cost_savings" style="font-size:13px;">Potential Cost Savings</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" id="potential_cost_savings" style="font-size:13px;" name="potential_cost_savings" value="{{ $dat->potential_cost_savings }}" {{!in_array(Auth::user()->email, $issue_reviewers) ? 'readonly' : ''}}>
                                        <span id="error_potential_cost_savings" style="color:red; font-size: 12px; margin-left:10px;"></span>
                                    </div>
                                </div>



                                <div class="form-group col-sm-12">
                                    <div class="table-responsive corrective-action-work-scroll mt-3">

                                        <table class="table table-bordered table-striped table-vcenter corrective-action-work-table">
                                            <thead class="bg-white">
                                                <tr>
                                                    <th class="text-center titleheading" style="{{ $dat->division==null && $dat->area==null ? 'width: 62%': 'width: 28%' }}">Correction</th>
                                                    <th class="text-center titleheading" style="{{ $dat->division==null && $dat->area==null ? 'width: 19%': '' }}">Department</th>
                                                    @if($dat->division)
                                                    <th class="text-center titleheading">Division</th>   
                                                    @endif  
                                                    @if($dat->area)                                           
                                                    <th class="text-center titleheading">Sub Division</th>
                                                    @endif
                                                    <th class="text-center titleheading" style="{{ $dat->division==null && $dat->area==null ? 'width: 19%': '' }}">Responsibility</th>
                                                    <th class="text-center titleheading" style="{{ $dat->division==null && $dat->area==null ? 'width: 15%': '' }}">Target Date</th>
                                                </tr>
                                            </thead>
                                            @php
                                                $responsibilities = explode(',', $dat->responsibility);
                                                $correction_responsibilities = explode(',', $dat->correction_responsibility);
                                                $depts = explode(',', $dat->department);
                                                $dept_text_array = [];
                                                foreach($depts as $department) {
                                                $dept_text_array[] = App\Departments::where('id', $department)->value('departmentname');
                                                }
                                                $resp_text_array = [];
                                                foreach($responsibilities as $responsibility) {
                                                $resp_text_array[] = App\User::where('email', $responsibility)->value('name');
                                                }

                                                $correction_resp_text_array = [];
                                                foreach($correction_responsibilities as $responsibility) {
                                                $correction_resp_text_array[] = App\User::where('email', $responsibility)->value('name');
                                                }

                                                $target_date = explode(',', $dat->target_date);
                                            @endphp
                                            <tbody>
                                                <tr>
                                                    <td class="td-class px-1">
                                                        <textarea rows="3" cols="50" class="form-control" name="correction" style="font-size:13px;">{{$dat->correction}}</textarea>
                                                    </td>
                                                    <td class="td-class px-1">
                                                        <input class="form-control" style="font-size:13px;" value="{{ $dat->correctionDept ? $dat->correctionDept->departmentname : '' }}" readonly />
                                                    </td>
                                                    @if($dat->division)
                                                        <td class="td-class px-1">
                                                            <input type="text" value="{{ $dat->division->name}}" class="form-control" style="font-size:13px;" readonly>  
                                                        </td> 
                                                    @endif                                                       
                                                    @if($dat->area)       
                                                        <td class="td-class px-1">
                                                            <input type="text" value="{{ $dat->area->name}}" class="form-control" style="font-size:13px;" readonly>
                                                        </td>
                                                    @endif
                                                    <td class="td-class px-1">
                                                        @if(count($correction_resp_text_array)>=2)
                                                        <textarea class="form-control" style="font-size:13px;" rows="3" readonly>{{implode(', ',$correction_resp_text_array)}}</textarea>
                                                        @else 
                                                        <input class="form-control" style="font-size:13px;" value="{{ implode(',',$correction_resp_text_array) }}" readonly />
                                                        @endif
                                                    </td>
                                                    <td class="td-class px-1">
                                                        <input type="date" data-native-date aria-label="Correction target date" id="target_date{{ $dat->id }}" value="{{ $dat->correction_target_date }}" name="correction_target_date" class="form-control" style="font-size:13px;" data-week-start="1" data-autoclose="true" data-today-highlight="true" placeholder="dd/mm/yy" data-date-format="dd/mm/yy" />
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                @php
                                    $rootcause = explode('$', $dat->rootcause);
                                    $cnt = count($rootcause) + 1;
                                    $count_default_value = count($rootcause) - 1;
                                    $correctiveaction = explode('$', $dat->correctiveaction);
                                    $responsibility = explode(',', $dat->responsibility);
                                    $department = explode(',', $dat->department);
                                    $target_date = explode(',', $dat->target_date);
                                    $count = 1;
                                @endphp
                                @if($dat->is_req_rc_analysis_management_review=="yes")
                                <div class="form-group col-sm-12">
                                    <div class="table-responsive corrective-action-work-scroll mt-3">

                                        <table class="table table-bordered table-striped table-vcenter corrective-action-work-table" id="root_cause_table{{ $dat->id }}">
                                            <thead class="bg-white">
                                                <tr>
                                                    <th class="text-center titleheading">S #</th>
                                                    <th class="text-center titleheading" style="width:420px;">Root Cause</th>
                                                    <th class="text-center titleheading" style="width:420px;">Corrective Action</th>
                                                    <th class="text-center titleheading" style="width:270px;">Department and responsibility</th>
                                                    <th class="text-center titleheading">Action target date</th>
                                                    <th></th>
                                                </tr>
                                            </thead>

                                            <tbody>
                                                @foreach($rootcause as $item)
                                                <tr id="tr{{ $dat->id }}{{ $count }}">
                                                    @php
                                                    $dept = isset($department[$count - 1]) ? App\Departments::where('id', $department[$count - 1])->value('departmentname') : '';
                                                    $resp = isset($responsibility[$count - 1]) ? App\User::where('email', $responsibility[$count - 1])->value('name') : '';
                                                    @endphp
                                                    <td class="td-class" id="first_td{{ $dat->id }}{{ $count }}">{{ $count }}</td>
                                                    <td class="td-class"><textarea class="form-control" cols="70" name="rootcause[]" id="rootcause{{ $count - 1}}{{ $dat->id }}" rows="5" style="font-size:13px;">{{ isset($rootcause[$count - 1]) ? $rootcause[$count - 1] : ''}}</textarea></td>
                                                    <td class="td-class"><textarea class="form-control" cols="70" name="correctiveaction[]" id="correctiveaction{{ $count - 1 }}{{ $dat->id }}" rows="5" style="font-size:13px;">{{ isset($correctiveaction[$count - 1]) ? $correctiveaction[$count - 1] : '' }}</textarea></td>
                                                    <td class="td-class">
                                                        <select class="form-control" name="department[]" style="font-size:13px;" required="true" placeholder="Choose a Department">
                                                            <option value="0" disabled selected style="font-size:13px;">Choose a Department</option>
                                                            <!-- Include active departments -->
                                                                @if (count($departments) > 0)
                                                                    @foreach ($departments as $dep)
                                                                        <option value="{{ $dep->id }}" style="font-size:13px;"
                                                                            {{ isset($department[$count - 1]) && intval($department[$count - 1]) === $dep->id ? 'selected' : '' }}>
                                                                            {{ $dep->departmentname }}
                                                                        </option>
                                                                    @endforeach
                                                                @endif
                                                                <!-- Include inactive department if already selected -->
                                                                @if (isset($department[$count - 1]))
                                                                    @php
                                                                        $inactiveDept = App\Departments::where('id', $department[$count - 1])
                                                                            ->where('is_active', false)
                                                                            ->first();
                                                                    @endphp
                                                                    @if ($inactiveDept)
                                                                        <option value="{{ $inactiveDept->id }}" style="font-size:13px;" selected>
                                                                            {{ $inactiveDept->departmentname }}
                                                                        </option>
                                                                    @endif
                                                                @endif
                                                        </select>
                                                        <select data-people-select class="form-control mt-2" name="responsibility[]" style="font-size:13px;" required="true" placeholder="Choose Responsibility">
                                                            <option value="0" disabled selected style="font-size:13px;">Choose Responsibility</option>
                                                            @if(count($users)> 0 )
                                                            @foreach($users as $item)
                                                            <option value="{{$item->email}}" style="font-size:13px;" {{ isset($responsibility[$count - 1]) && $responsibility[$count - 1] == $item->email ? 'selected' : '' }}>{{ $item->name }}</option><br>
                                                            @endforeach
                                                            @endif
                                                        </select>
                                                    </td>

                                                    <td class="td-class">
                                                        <input type="date" id="target_date{{ $count - 1}}{{ $dat->id }}" class="form-control" name="target_date[]" style="font-size:13px;" data-week-start="1" data-autoclose="true" data-today-highlight="true" placeholder="dd/mm/yy" data-date-format="dd/mm/yy" value="{{ isset($target_date[$count - 1]) ? $target_date[$count - 1] : '' }}" />
                                                    </td>
                                                    @if($count === 1)
                                                    <td class="td-class">
                                                        <button type="button" name="add" class="btn btn-sm btn-light" data-toggle="tooltip" title="Add" onclick="addRaw('{{ $dat->id }}', '{{ $cnt }}')">
                                                            <i class="fa fa-fw fa-plus"></i>
                                                        </button>
                                                    </td>
                                                    @else
                                                    <td class="text-center">
                                                        <button type="button" name="remove" class="btn btn-sm btn-light" data-toggle="tooltip" title="Remove" onclick="remove_tr('{{ $dat->id }}', '{{ $count + 1 }}')">
                                                            <i class="fa fa-fw remove-tr fa-times text-danger"></i>
                                                        </button>
                                                    </td>

                                                    @endif

                                                </tr>
                                                @php
                                                $count++;
                                                @endphp
                                                @endforeach
                                            </tbody>
                                        </table>
                                        <div class="col-sm-12 px-0" style="padding-bottom:10px;">
                                            @php
                                            $m = 0;
                                            $items_per_row = 4;
                                            @endphp
                                            <input type="hidden" id="suggestion_val" />
                                            <input type="hidden" id="count_val" value="{{ $count_default_value }}">
                                            @foreach($rootcorrectives as $rootcorrective)
                                            <button type="button" class="btn btn-sm btn-outline-primary" style="margin-right:4px;margin-left:10px;margin-bottom:10px;" onclick="return passvalue('{{$rootcorrective->id}}', '{{ $dat->id }}');">{{$rootcorrective->title}}</button>
                                            @php
                                            $m++;
                                            @endphp

                                            @endforeach

                                        </div>

                                    </div>
                                </div>
                                @endif
                                <div class="form-group col-sm-12" id="attachmentsDiv">
                                    <label class="col-sm-4 col-form-label" style="font-size:13px;">Attached file</label>
                                    <div class="col-sm-8">
                                        <button type="button" class="btn btn-outline-primary record-attachment-button" data-toggle="modal" data-id="{{ $dat->id }}" data-target="#viewModal{{$dat->id}}">View issue attachments</button>
                                        <button type="button" class="btn btn-outline-primary record-attachment-button" data-toggle="modal" data-id="" data-target="#viewModal">View action attachments</button>
                                        <div id="viewModal{{$dat->id}}" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h3 class="modal-title">Attachments</h3>
                                                    </div>

                                                    <table id="issueAttachmentTable" class="table table-responsive table-hover table-bordered table-striped" style="font-size:100%;font-family: Arial, Helvetica, sans-serif">
                                                        <div class="row justify-content-center">
                                                            <thead>
                                                                <tr class="table-secondary">
                                                                    <th style="width:5%;">S.No</th>
                                                                    <th style="width:65%;">Attachments (Issues)</th>
                                                                    <th style="width:30%;">Actions</th>

                                                                </tr>
                                                            </thead>
                                                            <?php $sno=0; ?>

                                                            @if( count($issuedocs) > 0 )
                                                            @foreach($issuedocs as $value1)

                                                            @if( $value1!="NULL" )
                                                            <tbody>
                                                                <tr>
                                                                    <td style="font-size:10px; ;">{{ $sno=$sno+1}}</td>
                                                                    <td style="font-size:12px;">{{ $value1}}</td>
                                                                    <td><a style="font-size:11px;" class="btn btn-success" href="{{asset("storage/issue_files/" . rawurlencode($value1))}}" download="{{$value1}}">Download</a>
                                                                        @if(Gate::allows('delete-corrective') || Gate::allows('delete-all') || in_array(Auth::user()->email,$issue_reviewers) || $dat->postedby==Auth::user()->employeeid)
                                                                        <button class="btn btn-secondary remove-issue-attachment" data-filename="{{ $value1 }}" style="font-size:11px;">Remove</button>
                                                                        @endif
                                                                    </td>
                                                                </tr>
                                                            </tbody>
                                                            @else
                                                            <div class="row justify-content-center">
                                                                <h2>No Files</h2>
                                                            </div>
                                                            @endif
                                                            {{-- @endif  --}}
                                                            @endforeach
                                                            @else
                                                            <div class="row justify-content-center">
                                                                <h2>No Files</h2>
                                                            </div>
                                                            @endif

                                                    </table>

                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-dark" data-dismiss="modal">Close</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group col-sm-12" style="margin-bottom:10px;">
                                    <label class="col-sm-6 col-form-label" for="action_file" style="font-size:13px;">Is MOC Required? <span class="text-danger">*</span></label>
                                    <div class="col-sm-6">
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="is_moc_required" id="moc_yes" value="yes" {{ $dat->is_moc_required === 'yes' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="moc_yes" style="font-size:13px;">Yes</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="is_moc_required" id="moc_no" value="no" {{ $dat->is_moc_required === 'no' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="moc_no" style="font-size:13px;">No</label>
                                        </div>
                                    </div>
                                </div>
                                @php
                                    $dnoneClass = $dat->is_moc_required === 'yes' ? '' : 'd-none';
                                @endphp
                                <div class="form-group moc-detail {{$dnoneClass}} col-sm-4">
                                    <label class="col-sm-12 col-form-label" for="download" style="font-size:13px;">MOC Title <span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" placeholder="Enter Title" style="font-size: 13px;" id="mocTitle" name="mocTitle" value="{{$dat->is_moc_required === 'yes' && $dat->moc ? $dat->moc->title : $dat->title}}">
                                    </div>
                                </div>
                                @if($dat->is_moc_required === 'yes')
                                <div class="form-group moc-detail {{$dnoneClass}} col-sm-4">
                                    <label class="col-sm-12 col-form-label" style="font-size:13px;">Status</label>
                                    <div class="col-sm-12">
                                        <input type="text" class="form-control" style="font-size: 13px;"  value="{{$dat->moc ? $dat->moc->status : ''}}" readonly>
                                    </div>
                                </div>
                                <div class="form-group moc-detail {{$dnoneClass}} col-sm-4">
                                    <label class="col-sm-12 col-form-label" style="font-size:13px;">MOC ID</label>
                                    <div class="col-sm-12">
                                        <a href="#" class="view-moc-detail" style="font-size:13px;" data-toggle="tooltip" title="Click to view MOC details"
                                            data-route="{{ $dat->moc ? $dat->moc->id : ''}}">
                                            {{$dat->moc ? $dat->moc->crid : ''}}
                                        </a>
                                    </div>
                                </div>
                                @endif
                                @if($dat->is_moc_required === 'no')
                                <div class="form-group moc-detail d-none col-sm-4">
                                    <label class="col-sm-12 col-form-label" style="font-size:13px;">Review Authority <span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                        <select data-people-select class="js-select2 form-control" name="reviewAuthority" id="reviewAuthority"  style="font-size:13px;width:100%;" data-placeholder="Choose Review Authority">
                                            <option value=""></option>
                                            @if(count($reviewers)>0)
                                            @foreach($reviewers as $reviewer)
                                            <option value="{{$reviewer->id}}">{{$reviewer->name}}</option>
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group moc-detail d-none col-sm-4">
                                    <label class="col-sm-12 col-form-label" style="font-size:13px;">Approve Authority <span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                        <select data-people-select class="js-select2 form-control" name="approveAuthority" id="approveAuthority"  style="font-size:13px;width:100%;" data-placeholder="Choose Approve Authority">
                                            <option value=""></option>
                                            @if(count($approvers)>0)
                                            @foreach($approvers as $approver)
                                            <option value="{{$approver->id}}">{{$approver->name}}</option>
                                            @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                @endif
                                <div class="form-group moc-detail {{$dnoneClass}} col-sm-12">
                                    <label class="col-sm-12 col-form-label" style="font-size:13px;">Change description(specific to the NCR/CA)<span class="text-danger">*</span></label>
                                    <div class="col-sm-12">
                                        <textarea class="form-control" id="changeDescription" placeholder="Enter change description" name="changeDescription" style="font-size:13px;">{{$dat->moc ? $dat->change_description : ''}}</textarea>
                                    </div>
                                </div>
                                <div id="viewModal" class="modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h3 class="modal-title">Attachments</h3>
                                            </div>

                                            <table id="actionAttachmentTable" class="table table-responsive table-hover table-bordered table-striped" style="font-size:100%;font-family: Arial, Helvetica, sans-serif">
                                                <div class="row justify-content-center">
                                                    <thead>
                                                        <tr class="table-secondary">
                                                            <th style="width:5%;">S.No</th>
                                                            <th style="width:65%;">Attachments (actions)</th>
                                                            <th style="width:30%;">Actions</th>

                                                        </tr>
                                                    </thead>
                                                    <?php $n=0; ?>

                                                    @if( count($actiondocs) > 0 )
                                                    @foreach($actiondocs as $value2)

                                                    @if( $value2!="NULL" && $value2!="")
                                                    <tbody>
                                                        <tr>
                                                            <td style="font-size:10px; ;">{{ $n=$n+1}}</td>
                                                            <td style="font-size:12px;">{{ $value2}}</td>
                                                            <td>
                                                                <a style="font-size:11px;" class="btn btn-success" href="{{asset("storage/issue_files/" . rawurlencode($value2))}}" download="{{$value2}}">Download</a>
                                                                @if(Gate::allows('delete-corrective') || Gate::allows('delete-all') || in_array(Auth::user()->email,$issue_reviewers) || $dat->postedby==Auth::user()->employeeid)
                                                                <button class="btn btn-secondary remove-action-attachment" data-filename="{{ $value2 }}" style="font-size:11px;">Remove</button>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                    @else
                                                    <div class="row justify-content-center">
                                                        <h2>No Files</h2>
                                                    </div>
                                                    @endif

                                                    @endforeach
                                                    @else
                                                    <div class="row justify-content-center">
                                                        <h2>No Files</h2>
                                                    </div>
                                                    @endif
                                            </table>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-dark" data-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12">
                                    <div class="record-intake-actions workflow-decision" role="group" aria-label="Action review">
                                        <span class="workflow-decision-title">Action review</span>
                                        <a class="btn workflow-decision-button workflow-decision-button--secondary" href="{{ url('/user/corrective/reviewed_notok?val='.$rr.(request()->boolean('_dialog') ? '&_dialog=1' : '')) }}">Reject action</a>
                                        <button type="submit" class="btn workflow-decision-button workflow-decision-button--primary" id="reviewcorrective">Approve action</button>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                            @endif
                        </form>
                        <!-- END Form Horizontal - Default Style -->

                    </div>
                </div>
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
        <div id="view-detail"></div>
</body>
<!-- Below include file contains validation logic for financial loss and potential cost saving -->
@include('user.corrective.common.financialLossAndPotentialCostSavingValidation')

<script src="{{ asset('js/jquery.min.js')}}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    var removedIssueFilenames = [];
    var removedActionFilenames = [];
    $(document).on('click', '.remove-action-attachment', function () {
        var filename = $(this).data('filename');
        $(this).closest('tr').remove();
        removedActionFilenames.push(filename);
        $('#actionAttachmentTable tbody tr').each(function(index) {
            $(this).find('td:first').text(index + 1);
            $(this).find('td:first').css('font-size', '10px');
        });
    });
    $(document).on('click', '.remove-issue-attachment', function () {
        var filename = $(this).data('filename');
        $(this).closest('tr').remove();
        removedIssueFilenames.push(filename);
        $('#issueAttachmentTable tbody tr').each(function(index) {
            $(this).find('td:first').text(index + 1);
            $(this).find('td:first').css('font-size', '10px');
        });
    });
    function approveReview(){
        if(confirm('Are you sure to approve the actions?')){
            $('<input />').attr('type', 'hidden')
                .attr('name', 'removedIssueFilenames')
                .attr('value', JSON.stringify(removedIssueFilenames))
                .appendTo($('#attachmentsDiv'));
            $('<input/>').attr('type', 'hidden')
                .attr('name', 'removedActionFilenames')
                .attr('value', JSON.stringify(removedActionFilenames))
                .appendTo($('#attachmentsDiv'));
            return true;
        }
        return false;
    }

</script>
<script type="text/javascript">
    let counter = Number('{{ $cnt }}');
    //let counter = Number('{{ $count_default_value }}');
    let departments_text = "{!! $departments_text !!}";
    let users_text = "{!! $users_text !!}";

    let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');

    function passvalue(id, issue_id) {
        $('#suggestion_val').val(id);
        let count_val = $('#count_val').val();
        $.ajax({
            data: {
                "data_id": id
                , _token: CSRF_TOKEN
            }
            , url: "{{ route('corrective.displayrootcorrectiveajax')}}"
            , type: "POST"
            , success: function(response) {
                if (response.status == 200) {
                    var rootlist = response.rootdata;
                    var roothtmldatas = '';

                    if (rootlist.length > 0) {
                        roothtmldatas = rootlist;
                    } else {
                        roothtmldatas = null;
                    }

                    var correctivelist = response.correctdata;
                    var correcthtmldatas = '';
                    const removespace = new RegExp(/\s{3,}/, 'ig');
                    const correctivelistdisplay = correctivelist.replace(removespace, '\n');

                    if (correctivelist.length > 0) {
                        correcthtmldatas = correctivelistdisplay;
                    } else {
                        correcthtmldatas = null;
                    }
                    $('#rootcause' + (count_val) + issue_id).html(roothtmldatas);
                    $('#correctiveaction' + (count_val) + issue_id).html(correcthtmldatas);

                }

            }

        });
    }


    function addRaw(id, cnt) {
        $('#count_val').val(counter - 1);
        //let row_count = $("#root_cause_table" + id + " tr").length;

        let text_to_append_to_table = `<tr id="tr${id}${counter}">
            <td class="td-class" id="first_td${id}${counter}">${counter++}</td>
            <td><textarea class="form-control" name="rootcause[]" id="rootcause${counter - 2}${id}" cols="70" rows="5" style="font-size:13px;"></textarea></td>
            <td><textarea class="form-control" name="correctiveaction[]" id="correctiveaction${counter - 2}${id}" cols="70" rows="5" style="font-size:13px;"></textarea></td>
            <td>
                <select class="form-control department" name="department[]" id="department${counter - 2}${id}" style="font-size:13px;" required="true" placeholder="Choose a Department">
                    <option value="0" selected="" disabled style="font-size:13px;">Choose a Department</option>
                    ` + departments_text +
            `
                </select>
                 <select data-people-select class="form-control mt-2" name="responsibility[]" id="responsibility${counter - 2}${id}" style="font-size:13px;" required="true" placeholder="Choose Responsibility">
                     <option value="0" selected="" disabled style="font-size:13px;">Choose Responsibility</option>
                     ` + users_text +
            `
                 </select>
            </td>
            <td>
                <input type="date" class="form-control" style="font-size:13px;" name="target_date[]" id="target_date${counter - 2}${id}" data-week-start="1" data-autoclose="true" data-today-highlight="true" data-date-format="dd/mm/yy" placeholder="dd/mm/yy">
            </td>

            <td class="text-center"><button type="button" name="remove" class="btn btn-sm btn-light" data-toggle="tooltip" title="Remove" onclick="remove_tr(${id},${counter})">
                <i class="fa fa-fw remove-tr fa-times text-danger"></i></button>
            </td>
        </tr>`;

        $("#root_cause_table" + id).append(text_to_append_to_table);

    }

    function remove_tr(id, index_param) {
        $('#count_val').val(index_param - 3);
        $('#tr' + id + (index_param - 1)).remove();
        counter -= 1;
    }

</script>
@php
    $statusOfMoc = $data[0]->moc ? $data[0]->moc->status : '';
    $title = $data[0]->moc ? $data[0]->moc->title : $data[0]->title;
    $changeDesc = $data[0]->change_description;
@endphp
<script>
    const statusOfMoc = '{{$statusOfMoc}}';
    $('input[name="is_moc_required"]').on('change', function () {
    const selectedValue = $(this).val();
    if (selectedValue === 'no' && (statusOfMoc === 'Reviewed' || statusOfMoc === 'Approved')) {

       Swal.fire({
            title: 'Warning',
            text: 'This MOC has already progressed beyond the Draft stage and cannot be deleted. Please close or cancel the MOC from the Change Management module.',
            icon: 'warning',
        });

        $('input[name="is_moc_required"][value="yes"]').prop('checked', true);

        $('.moc-detail').removeClass('d-none');
        $('#mocTitle, #changeDescription')
            .attr('required', true);
        return;
    }

    // Normal behavior
    if (selectedValue === 'yes') {
        $('.moc-detail').removeClass('d-none');
        $('#mocTitle, #reviewAuthority, #approveAuthority, #changeDescription')
            .attr('required', true);
        $('#mocTitle').val(@json($title));
        $('#changeDescription').val(@json($changeDesc));
        $('#reviewAuthority, #approveAuthority').val(null).trigger('change');
    } else {
        $('.moc-detail').addClass('d-none');
        $('#mocTitle, #reviewAuthority, #approveAuthority, #changeDescription')
            .attr('required', false);
    }
    });
</script>
<script>
    $('body').on('click', '.view-moc-detail', function () {
        const id = $(this).attr('data-route');
        $.ajax({
            url : window.location.origin+`/user/context/changelog/${id}/show`,
            type: 'GET',
            success: function (data) {
                if (data.success) {
                    $('#view-detail').html(data.view)
                    const modalEle = $(`#viewModal${data.id}`);
                    modalEle.modal('show');
                } else {
                    alert('Data is not found')
                }
            },
            error: function () {
                alert('Handle error');
            }
        })
    });
    $(document).ready(function(){
        const category = '{{$data[0]->category}}';
        const mode = 'readonly';
        const id = '{{$data[0]->id}}';
        $.ajax({
            method: 'GET',
            url: window.location.origin + `/user/corrective/get-product-ncr-fields/${category}/${mode}/${id}`,
            success: function(response) {
                $('.productNcrFieldClass').remove();
                if(response.fields_exist){
                    $('#source_field').after(response.fields);
                    $('.dropdown-ncr-field').select2();
                }
            }
            , error: function(err) {
                console.log(err);
            }
        });
    });
</script>

</html>
@endsection
