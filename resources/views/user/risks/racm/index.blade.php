@extends('pages.datatables')
@section('exportadd')
    <div class="input-group input-group-sm">
        <a href="" class="btn btn-sm btn-dual" style="margin-left:0px;" onclick="return fnCovertTable('print')">
            <i class="fa fa-print  fa-1x" style="color:grey"></i>
        </a>
    </div>
    <div class="input-group input-group-sm">
        <button type="button" class=" btn-sm btn-dual btn btn-default dropdown-toggle mr-0 mb-0" style="margin-left:8px; " data-toggle="dropdown" data-display="static">
            <i class="fa fa-file-export fa-1x" style="color:grey;"></i>
        </button>
        <ul class="dropdown-menu" role="menu" style="min-width:10px;text-align:center;">
            <li>
                <!--change route as below-->
                <form method="post" action="{{url('/user/convert/file/'.'tvalue3')}}" style="margin-bottom: 0px">
                    @csrf
                    <button onclick="return fnCovertTable('pdf')" style="width:60px;  font-size:10px;border:none;background-color:white;">Pdf</i></button>
                    <!--change hidden input type id as below-->
                    <input type="hidden" id="tvalue3" name="tvalue3" />
                </form>
            </li>
            <li><button onclick="fnCovertTable('excel')" style="width:60px;  font-size:10px;border:none;background-color:white;">Excel</button></li>
            <li><button onclick="fnCovertTable('word')" style="width:60px;  font-size:10px;border:none;background-color:white;">Word</button></li>

        </ul>
    </div>
@endsection

@section('content')
@include('shared.forms.risk-assets')

@once
<link rel="stylesheet" href="{{ asset('css/risk-tables.css') }}?v={{ filemtime(public_path('css/risk-tables.css')) }}">
@endonce

@include('shared.forms.assets')
<script defer src="{{ asset('js/risk-workflow.js') }}?v={{ filemtime(public_path('js/risk-workflow.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/risk-register.css') }}?v={{ filemtime(public_path('css/risk-register.css')) }}">
<link rel="stylesheet" href="{{ asset('css/risk-workflow.css') }}?v={{ filemtime(public_path('css/risk-workflow.css')) }}">

    <script src="{{ asset('js/jquery.min.js') }}"></script>
    <style>
        .select2-results__options,
        .select2 {
            font-size: 13px;
        }
        .blank-star {
            color: #F4F5F6 !important;
            text-shadow: 0 0 1px #000;
        }
        .colored-star {
            color: #e5ae67 !important;
        }
        [data-star] {
            text-align:left;
            font-style:normal;
            display:inline-block;
            position: relative;
            unicode-bidi: bidi-override;
            font-size:20px;
        }
        [data-star]::before {
            display:block;
            content: '★';
            /* color: #eee; */
            color: #C0C0C0;
        }
        [data-star]::after {
            position: absolute;
            top: 0;
            content: '★';
            width: 0;
            color: orange;
            overflow: hidden;
            height: 100%;
            display: flex;
        }

        [data-star^="1.9"]::after{width:38%}
        [data-star^="2"]::after{width:40%}
        [data-star^="2.5"]::after{width:50%}
        [data-star^="2.9"]::after{width:58%}
        [data-star^="3"]::after{width:60%}
        [data-star^="3.8"]::after{width:76%}
        [data-star^="5"]::after{width:100%}

        .headingselect {
            white-space: break-spaces;
        }
        .fa-book-reader {
            background: conic-gradient(from -45deg, #8a2be2 110deg,
            #0047AB 90deg 180deg, #34a853 180deg 270deg,
            #fbbc05 270deg) 73% 55%/150% 150% no-repeat;
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            -webkit-text-fill-color: transparent;
        }
        .label-invalid {
            color: red;
        }
        .status{
            display: inline-block;
            padding: 7px 5px 5px 7px;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .status-blue{
            color: #25499c;
            background-color: #d9e2f6;
            border-color: #d9e2f6;
        }

        .status-red{
            color: #af1e1e;
            background-color: #f8d4d4;
            border-color: #fbeaea;
        }
        .status-warning{
            color: #af6f1e;
            background-color: #fbdece;
            border-color: #fbf4ea;
        }
        .status-secondary{
            color: #343a40;
            background-color: #E5E4E2;
            border-color: #edf0f2;
        }
        .status-success{
            color: #176044;
            background-color: #e0edcf;
            border-color: #bff0dd;
        }
        .main-img-aud-container {
            position: relative;
            text-align: center;
        }
        .avatar-dot {
            height: 20px;
            width: 20px;
            background-color: #E5E4E2;
            border-radius: 50%;
            line-height:2.5em;
            font-size:8px;        
        }
        .avatar-dropdown {
            position: relative;
            display: inline-block;
        }
        .avatar-dropdown-content {
            display: none;
            position: absolute;
            padding-bottom:15px;
            padding-right:5px;
            background-color: #ffffff;
            min-width: 220px;
            box-shadow:  0px 0px 15px;background-color: #ffffff;
            z-index: 1;
            font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .avatar-dropdown-content a {
            color: black;
            padding-top:12px;
            padding-left:15px;
            text-decoration: none;
            display: block;
            font-size:12px;
        }
        .avatar-dropdown-content a:hover {background-color: #ffffff;}
        .avatar-dropdown:hover .avatar-dropdown-content {display: block;}
        .avatar-dropdown:hover .avatar-dot {background-color: #E5E4E2;}
        @media screen and (max-width: 2000px) {
            .top-right {
                position: absolute;
                top: -10px;
                margin-left:75px !important;
            }
            
        }
        @media screen and (max-width: 1800px) {
            .top-right {
                position: absolute;
                top: -10px;
                margin-left:70px !important;
            }
            
        }
        @media screen and (max-width: 1600px) {
            .top-right {
                position: absolute;
                top: -10px;
                margin-left:60px !important;
            }
            
        }
        @media screen and (max-width: 1500px) {
            .top-right {
                position: absolute;
                top: -10px;
                margin-left:49px !important;
            }
        }
        @media screen and (max-width: 1400px) {
            .top-right {
                position: absolute;
                top: -10px;
                margin-left:40px !important;
            }
        }
        @media screen and (max-width: 1320px) {
            .top-right {
                position: absolute;
                top: -10px;
                margin-left:37px !important;
            }
        }
        @media screen and (max-width: 1230px) {
            .top-right {
                position: absolute;
                top: -10px;
                margin-left:33px !important;
            }
        }
        @media screen and (max-width: 1090px) {
            .top-right {
                position: absolute;
                top: -10px;
                margin-left:29px !important;

            }
        }

        @media screen and (max-width: 900px) {
            .top-right {
                position: absolute;
                top: -10px;
                margin-left:25px !important;
            }
        }
        @media screen and (max-width: 600px) {
        .top-right {
            position: absolute;
            top: -10px;
            margin-left:25px !important;
        }
        }

        @media screen and (max-width: 300px) {
            .top-right {
                position: absolute;
                top: -10px;
                margin-left:30px !important;
            }
        }
        .avatar-dropdown-content{
            margin-left:120%;
        }
        table tr:first-child .avatar-dropdown-content{
            top: 0;
            margin-left:120%;
        }
        table tr:last-child .avatar-dropdown-content{
            top: -170%;
            margin-left:120%;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/register_filter.css') }}">
    @if(count($errors) >0 )
        @foreach($errors->all() as $error)
            <div class='alert alert-warning'>
                {{ $error }}
            </div>
        @endforeach
    @endif
    @if(Session::has('msg'))
        <div class="alert alert-primary">
            <a class="close" data-dismiss="alert">×</a>
            {!!Session::get('msg')!!}
        </div>
    @endif
    @if(Session::has('error'))
        <div class="alert alert-warning">
            <a class="close" data-dismiss="alert">×</a>
            {!!Session::get('error')!!}
        </div>
    @endif
    <div class="content risk-register-page risk-workflow-page workflow-racm risk-module-page">
        @include('user.risks.register-header', ['registerPage' => 'criteria', 'registerTitle' => 'Assessment criteria (RACM)', 'registerDescription' => 'Define and approve consistent thresholds for low, moderate, and high risk.'])
        <div class="racm-workbench">
            <p><i class="fa fa-sliders-h" aria-hidden="true"></i>Define assessment thresholds. Select criteria when ready to assign reviewers and an approver.</p>
            <label for="racm-status-filter"><span class="sr-only">Filter criteria by status</span><select id="racm-status-filter" class="form-control"><option value="">All statuses</option>@foreach($riskAcms->pluck('status')->filter()->unique()->sort() as $criteriaStatus)<option>{{ $criteriaStatus }}</option>@endforeach</select></label>
        </div>
        <div class="racm-selection-bar" id="racm-selection-bar" hidden>
            <span role="status" aria-live="polite"><strong id="racm-selection-count">0</strong> criteria selected</span>
            <button type="button" class="btn btn-outline-primary" id="racm-clear-selection">Clear selection</button>
            <button type="button" class="btn btn-primary" id="request-review-approve"><i class="fa fa-user-edit mr-1" aria-hidden="true"></i>Send for review</button>
        </div>
        <div class="block block-rounded">
            <div class="block-content block-content-full">
                <div class="table-responsive" id="content">
                    <!-- approved documents listing starts -->
                    <table class="risk-module-table table table-borderless table-striped table-vcenter js-dataTable-full" id="tabledata">
                        <colgroup><col style="width:3%"><col style="width:3%"><col style="width:12%"><col style="width:20%"><col style="width:22%"><col style="width:16%"><col style="width:15%"><col style="width:9%"></colgroup>
                        <thead class="border-top">
                            <tr>
                                <th class="text-center" style="width: 1%;position:sticky;" id="firstColumn" data-orderable="false"><input type="checkbox" id="racm-select-visible" aria-label="Select criteria on this page"></th>
                                <th class="text-center" data-orderable="false" style="font-size:11px;width:1%;text-transform:capitalize;position:sticky;vertical-align: middle">#</th>
                                <td id="deptselectdata" data-orderable="false" style="width:10%;text-transform:capitalize;position:sticky;font-size: 12px;top:2px;font-weight:600;"></td>
                                {{--<th class="text-center" style="width: 15%;text-transform: capitalize;font-size: 13px;position:sticky;top:2px;font-weight:600;">--}}
                                {{--Process name</th>--}}
                                <th class="text-center" data-orderable="false" style="width:18%;text-transform: capitalize;font-size: 12px;position:sticky;top:2px;font-weight:600;vertical-align: middle">
                                    Risk factor title</th>
                                <th data-orderable="false">Assessment thresholds</th>
                                <th data-orderable="false">Review team</th>
                                <th class="text-center" data-orderable="false" style="width: 8%;text-transform: capitalize;font-size: 12px;position:sticky;top:2px;font-weight:600;vertical-align: middle">
                                    Status
                                </th>
                                <th class="text-center" data-orderable="false" style="width: 8%;font-size:12px;z-index: 1;text-transform:capitalize;position:sticky;top:2px;font-weight:600;vertical-align: middle">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $no = 1; ?>
                        @foreach($riskAcms as $riskAcm)
                            @php
                                $unit = '';
                                if ($riskAcm->unit == 2) {
                                    $unit = '%';
                                }
                                if ($riskAcm->unit == 3) {
                                    $unit = 'No sign';
                                }
                                if ($riskAcm->unit == 4) {
                                    $unit = $riskAcm->unit_other ? $riskAcm->unit_other : 'Other';
                                }
                                $assignments = $riskAcm->reviewerAssignments;
                                $totalreviewers = $assignments->pluck('reviewer_id')->unique()->all();
                                $reviewedreviewers = $assignments->where('reviewed_status', true)->where('racm_rejected', false)->pluck('reviewer_id')->unique()->all();
                                $reviewerPeople = $assignments->pluck('reviewerdetails')->filter()->unique('id')->values();
                                $first_reviewer = $reviewerPeople->first();
                                $reviewers_details = $reviewerPeople->slice(1);
                            @endphp
                            <tr>
                                <td><input class="text-center font-size-sm" type="checkbox" id="{{ $riskAcm->id}}" name="id[]" data-racm-select aria-label="Select criteria {{ $riskAcm->risk_factor_title }}"></td>
                                <td class="text-center" style="font-size:11px;">{{$no}}</td>
                                <td style="font-size: 11px;" class="text-center">
                                    <span>{{ $riskAcm->department ? $riskAcm->department->departmentname : '--' }}</span>
                                </td>
                                <td style="font-size: 11px;" class="text-center">
                                    <span class="workflow-name" title="{{ $riskAcm->risk_factor_title }}">{{ $riskAcm->risk_factor_title }}</span>
                                    <span class="workflow-description" title="{{ $riskAcm->risk_factor_description }}">{{ $riskAcm->risk_factor_description }}</span>
                                </td>
                                <td><div class="racm-thresholds">
                                    @foreach(['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High'] as $level => $levelLabel)
                                    <div data-level="{{ $level }}"><span>{{ $levelLabel }}</span><strong>{{ $riskAcm->$level !== null && $riskAcm->$level !== '' ? $riskAcm->$level . $unit : '—' }}</strong></div>
                                    @endforeach
                                </div></td>
                                <td class="racm-review-team">
                                    <div title="{{ $reviewerPeople->pluck('name')->implode(', ') }}"><small>Reviewers</small><span>{{ $first_reviewer->name ?? 'Unassigned' }}@if($reviewers_details->count()) <b>+{{ $reviewers_details->count() }}</b>@endif</span></div>
                                    <div><small>Approver</small><span>{{ $riskAcm->approver->name ?? 'Unassigned' }}</span></div>
                                </td>
                                <td class="racm-stage-cell">
                                    <span class="racm-stage" data-stage="{{ $riskAcm->status ?: 'Draft' }}">{{ $riskAcm->status ?: 'Draft' }}</span>
                                    @if(count($totalreviewers) && in_array($riskAcm->status, ['Review Requested', 'Reviewed']))
                                    @include('shared.module-progress', [
                                        'percent' => round(100 * count($reviewedreviewers) / count($totalreviewers)),
                                        'caption' => count($reviewedreviewers).' of '.count($totalreviewers).' reviewed',
                                        'label' => 'Criteria review progress',
                                    ])
                                    @endif
                                </td>
                                <td class="text-center" data-search="">
                                    <div class="btn-group m-auto d-flex justify-content-center module-row-action-group">
                                        <!-- Action: Edit/Delete  -->
                                        <div class="dropdown">
                                            <a href="#" class="btn btn-sm btn-alt-primary module-row-icon" data-toggle="dropdown" data-display="static" aria-haspopup="true" aria-expanded="false"
                                               style="border-radius: 0;"
                                               data-placement="top" title="Actions" id="drop{{ $riskAcm->id }}">
                                                <i class="fa fa-fw fa-ellipsis-v" style="font-size:10px;cursor:pointer"></i>
                                            </a>
                                            <div class="dropdown-menu font-size-sm" aria-labelledby="drop{{ $riskAcm->id }}"
                                                 id="dropdownMenu{{ $riskAcm->id }}">
                                                <a href="javascript:void(0)" class="dropdown-item btn-edit-racm"
                                                   style="font-size:10px;"
                                                   data-route="{{ $riskAcm->id }}">
                                                    <i class="fas fa-edit" style="font-size:10px;"></i>
                                                    <span class="ml-1">Edit</span>
                                                </a>
                                                <a href="javascript:void(0)" class="dropdown-item btn-delete-racm"
                                                   style="font-size:10px;"
                                                   data-route="{{ $riskAcm->id }}">
                                                    <i class="fas fa-trash" style="font-size:10px;"></i>
                                                    <span class="ml-1">Delete</span>
                                                </a>
                                            </div>
                                        </div>
                                        <a href="#" class="btn btn-sm btn-alt-primary module-row-icon"
                                           data-id="{{ $riskAcm->id }}" data-toggle="tooltip" data-placement="top"
                                           title="View assessment criteria" aria-label="View assessment criteria" onclick="ViewBtn('{{$riskAcm->id}}')">
                                            <i class="far fa-eye text-center" style="font-size:10px;cursor:pointer"></i>
                                        </a>
                                    </div>
                                    <template id="racm-detail-template-{{ $riskAcm->id }}"><div id="viewModal{{$riskAcm->id}}"
                                         class="risk-module-form modal fadebd-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="false">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h2 class="modal-title"><span class="rf-modal-icon" aria-hidden="true"><i class="fa fa-sliders-h"></i></span>Assessment criteria details</h2>
                                                </div>
                                                <table class="table table-bordered text-left">
                                                    <tr>
                                                        <th>Risk factor title</th>
                                                        <td>{{ $riskAcm->risk_factor_title }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Process name</th>
                                                        <td>{{ $riskAcm->department ? $riskAcm->department->departmentname : '--' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Risk factor description</th>
                                                        <td>{{ $riskAcm->risk_factor_description }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Status</th>
                                                        <td>
                                                            @if(($riskAcm->status=='Review Awaiting'))
                                                            <span style="color:#fe9c05;font-weight:500;">{{$riskAcm->status}}</span>
                                                            @elseif($riskAcm->status=='Review Requested')
                                                            <span style="color:#6aa84f;font-weight:500;">{{$riskAcm->status}}({{count($reviewedreviewers)}}/{{count($totalreviewers)}})</span>
                                                            @elseif($riskAcm->status=='Reviewed')
                                                            <span style="color:#0720fc;font-weight:500;">{{$riskAcm->status}}({{count($reviewedreviewers)}}/{{count($totalreviewers)}})</span>
                                                            @elseif($riskAcm->status=='Review Rejected')
                                                            <span style="color:red;font-weight:500;">{{$riskAcm->status}}</span>
                                                            @elseif($riskAcm->status=='Awaiting Approval')
                                                            <span style="color:#fe9e2d;font-weight:500;">{{$riskAcm->status}}</span>
                                                            @elseif($riskAcm->status=='Approved')
                                                            <span style="color:#6aa84f;font-weight:500;">{{$riskAcm->status}}</span>
                                                            @elseif($riskAcm->status=='Rejected')
                                                            <span style="color:red;font-weight:500;">{{$riskAcm->status}}</span>
                                                            @else
                                                            <span data-placement="top" data-toggle="tooltip" title="Unknown Status">--</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th>High</th>
                                                        <td>
                                                            @if($riskAcm->high)
                                                                {{ $riskAcm->high . $unit }}
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th>Moderate</th>
                                                        <td>
                                                            @if($riskAcm->moderate)
                                                                {{ $riskAcm->moderate . $unit }}
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th>Low</th>
                                                        <td>
                                                            @if($riskAcm->low)
                                                                {{ $riskAcm->low . $unit }}
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    @php 
                                                        $reviewers_names = $reviewerPeople->pluck('name')->all();
                                                        $reviewed_by = $assignments->where('reviewed_status', true)->unique('id');
                                                        $last_reviewed_by = $reviewed_by->sortByDesc('updated_at')->first();
                                                    @endphp
                                                    @if(count($reviewers_names))
                                                    <tr>
                                                        <th>Reviewers</th>
                                                        <td>{{ count($reviewers_names) ? implode(',',$reviewers_names) : '' }}</td>
                                                    </tr>
                                                    @endif
                                                    @if(count($reviewed_by))
                                                    <tr>
                                                        <th>Reviewed By</th>
                                                        <td>
                                                            @foreach($reviewed_by as $r)
                                                            {{ $r->reviewerdetails->name??"" }}<span style="color:red;font-size:10px;">({{$r->reviewed_date ? date('d-m-Y',strtotime($r->reviewed_date)):''}})</span>,
                                                            @endforeach
                                                        </td>
                                                    </tr>
                                                    @endif
                                                    @if($last_reviewed_by)
                                                    <tr>
                                                        <th>Last Reviewed By</th>
                                                        <td>{{ $last_reviewed_by->reviewerdetails->name??"" }}<span style="color:red;font-size:10px;">({{$last_reviewed_by->reviewed_date ? date('d-m-Y',strtotime($last_reviewed_by->reviewed_date)) : ''}})</span></td>
                                                    </tr>
                                                    @endif
                                                    @if($last_reviewed_by && $last_reviewed_by->racm_reject_reason)
                                                    <tr>
                                                        <th>Reviewer remarks</th>
                                                        <td style="color:red;">{{ $last_reviewed_by->racm_reject_reason??''}}</td>
                                                    </tr>
                                                    @endif
                                                    @if($riskAcm->approver)
                                                    <tr>
                                                        <th>Approver</th>
                                                        <td>{{ $riskAcm->approver ? $riskAcm->approver->name : '' }}</td>
                                                    </tr>
                                                    @endif
                                                    
                                                    @if($riskAcm->approvedBy)
                                                    <tr>
                                                        <th>Approved By</th>
                                                        <td>{{ $riskAcm->approvedBy->name??""}}<span style="color:red;font-size:10px;">({{$riskAcm->approved_date ? date('d-m-Y',strtotime($riskAcm->approved_date)) : ''}})</span></td>
                                                    </tr>
                                                    @endif
                                                    
                                                    @if($riskAcm->reject_reason_by_approver)
                                                    <tr>
                                                        <th>Approver remarks</th>
                                                        <td style="color:red;">{{ $riskAcm->reject_reason_by_approver }}</td>
                                                    </tr>
                                                    @endif
                                                    <tr>
                                                        <th>Posted by</th>
                                                        <td>{{ $riskAcm->postedBy ? $riskAcm->postedBy->name : '' }}</td>
                                                    </tr>
                                                </table>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-dark" data-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div></template>
                                </td>
                                <?php $no++; ?>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <!-- Ends approved documents listing -->
                </div>
            </div>
        </div>
    </div>
    <div class="racm-area"></div><div id="racm-detail-area"></div>
    <div id="add-request-review-approve" class="risk-module-form modal fade" aria-labelledby="racm-review-assignment-title" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="block block-rounded block-transparent mb-0">
                    <div class="modal-header">
                      <h3 class="modal-title" id="racm-review-assignment-title"><span class="rf-modal-icon" aria-hidden="true"><i class="fa fa-user-edit"></i></span>Assign review & approval</h3>
                      <div class="block-options">
                        <button type="button" class="btn-block-option" onclick="closeModal()" aria-label="Close">
                          <i class="fa fa-fw fa-times"></i>
                        </button>
                      </div>
                    </div>
                    <div class="block-content fs-sm">
                        <p class="workflow-form-hint" id="racm-review-selection-summary"></p>
                        <input type="hidden" name="recordids" id="recordids" value="">
                        <div class="row">
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;padding-left:0;" for="reviewers">Reviewers <span class="text-danger">*</span></label>
                                <div class="col-sm-12 row">
                                    <select data-people-select class="select2 form-control" id="reviewers" required
                                            name="reviewers" style="font-size: 13px;width:100%" multiple data-placeholder="Choose Reviewers name">
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}">
                                                {{ $user->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="label-invalid error-reviewers"></div>
                                </div>
                            </div>
                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 col-form-label" style="font-size:13px;padding-left:0;" for="approver">Approver <span class="text-danger">*</span></label>
                                <div class="col-sm-12 row">
                                    <select data-people-select class="select2 form-control" id="approver" required
                                            name="approver" style="font-size: 13px;width:100%">
                                        <option value="" selected disabled>Choose Approver name</option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}">
                                                {{ $user->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="label-invalid error-approver"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="block-content block-content-full text-end bg-body text-right">
                      <button type="button" class="btn btn-sm btn-secondary me-1" onclick="closeModal()">Close</button>
                      <button type="button" class="btn btn-sm btn-primary" id="save-request">Send review request</button>
                    </div>
                  </div>
                
            </div>
        </div>
    </div>
    {{-- --------edit  button ------------}}
    <script defer src="{{ asset('js/racm-workspace.js') }}?v={{ filemtime(public_path('js/racm-workspace.js')) }}"></script>
    <script>
        function closeModal() { $('#add-request-review-approve').modal('hide'); }
        function ViewBtn(id) {
            if (!document.getElementById('viewModal' + id)) {
                const template = document.getElementById('racm-detail-template-' + id);
                if (!template) return;
                document.getElementById('racm-detail-area').append(template.content.cloneNode(true));
            }
            $('#viewModal' + id).modal('show');
        }
        $(function () {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $('body').on('change', '#unit', function () {
                const modal = $(this).parents('.modal')
                if ($(this).val() == 4) {
                    modal.find('#unit_other').removeClass('d-none');
                } else {
                    modal.find('#unit_other').addClass('d-none');
                }
            })
            $('body').on('click', '.auto-fill_risk-factor-name', function () {
                const modal = $(this).parents('.modal')
                const name = $(this).attr('data-name');
                const description = $(this).attr('data-description');
                modal.find('#risk_factor_title').val(name);
                modal.find('#risk_factor_description').val(description);
                modal.find('.auto-fill_risk-factor-name').addClass('btn-outline-primary').removeClass('btn-primary');
                $(this).removeClass('btn-outline-primary').addClass('btn-primary');
            })
            $('body').on('click', '.btn-add-racm', function () {
                const url = window.location.protocol + '//'+ window.location.host+`/user/riskmgmt/racm/create`;
                $.ajax({
                    url:url,
                    type: 'GET',
                    success: function (data) {
                        if (data.success) {
                            $('.racm-area').html(data.view)
                            const modalEle = $(`#racmModal`);
                            $('.racm-area').find('.js-select2').each(function() {
                                $(this).select2({width:'100%',dropdownParent:$(this).closest('.modal'),tags:false,closeOnSelect:!this.multiple});
                                if(this.multiple&&window.riskRefreshChoice)window.riskRefreshChoice(this);
                            });
                            modalEle.modal('show');
                        } else {
                            alert('Data is not found')
                        }
                    },
                    error: function () {
                        alert('Handle error');
                    }
                })
            }).on('click', '#save_racm', function () {
                $('.label-invalid').html('')
                const modal = $(this).parents('.modal')
                const url = window.location.protocol+'//'+window.location.host+$(this).attr('data-route');
                const risk_factor_title = modal.find('#risk_factor_title').val();
                const process_id = modal.find('#process_id').find(":selected").val();
                const risk_factor_description = modal.find('#risk_factor_description').val();
                const low = modal.find('#low').val();
                const moderate = modal.find('#moderate').val();
                const high = modal.find('#high').val();
                const unit = modal.find('#unit').find(":selected").val();
                const unit_other = modal.find('#unit_other').val();
                // const reviewer_id = modal.find('#reviewer_id').find(":selected").val();
                // const approver_id = modal.find('#approver_id').find(":selected").val();
                const $this = $(this);
                $.ajax({
                    url,
                    type: 'POST',
                    data: {
                        risk_factor_title,
                        process_id,
                        risk_factor_description,
                        low,
                        moderate,
                        high,
                        unit,
                        unit_other,
                        // reviewer_id,
                        // approver_id
                    },
                    success: function (data) {
                        if (data.success) {
                            if ($this.parents('.modal.racm-popup').length !== 0) {
                                $this.parents('.modal.racm-popup').modal('hide');
                            }
                            location.reload()
                        } else {
                            alert(data.message);
                        }
                    },
                    error: function (response) {
                        const status = response.status;
                        const data = response.responseJSON;
                        if (status === 422) {
                            $.each(data.errors, function (field, object) {
                                const errorString = object.join(',')
                                $('.error-' + field).html(errorString)
                            })
                            $('#racmModal').animate({ scrollTop: 0 }, 'slow');
                        } else {
                            alert('Process failure!')
                        }
                    }
                })
            }).on('click', '.btn-edit-racm', function () {
                const id = $(this).attr('data-route');
                $.ajax({
                    url : window.location.protocol+'//'+window.location.host+`/user/riskmgmt/racm/${id}/edit`,
                    type: 'POST',
                    success: function (data) {
                        if (data.success) {
                            $('.racm-area').html(data.view)
                            const modalEle = $(`#racmModal`);
                            $('.racm-area').find('.js-select2').each(function() {
                                $(this).select2({width:'100%',dropdownParent:$(this).closest('.modal'),tags:false,closeOnSelect:!this.multiple});
                                if(this.multiple&&window.riskRefreshChoice)window.riskRefreshChoice(this);
                            });
                            const risk_factor_title = modalEle.find('#risk_factor_title').val();
                            modalEle.find('.auto-fill_risk-factor-name').each(function() {
                                const name = $(this).attr('data-name');
                                if(name == risk_factor_title) {
                                    $(this).removeClass('btn-outline-primary').addClass('btn-primary');
                                }
                            });
                            modalEle.modal('show');
                        } else {
                            alert('Data is not found')
                        }
                    },
                    error: function () {
                        alert('Handle error');
                    }
                })
            }).on('click', '.btn-delete-racm', function () {
                if (confirm('Are you sure to delete the racm?')) {
                    const id = $(this).attr('data-route');
                    $.ajax({
                        url: window.location.protocol+'//'+window.location.host+`/user/riskmgmt/racm/${id}/delete`,
                        type: 'DELETE',
                        success: function (data) {
                            location.reload();
                        },
                        error: function () {
                            alert('Handle error');
                        }
                    })
                }
            }).on('click','#save-request',function(){
                $('.label-invalid').html('')
                const url = window.location.protocol+'//'+window.location.host+'/user/riskmgmt/racm/request-add-reviewers-approver';
                const reviewers = $('#reviewers').val();
                const approver = $('#approver').val();
                const recordids = $('#recordids').val();
                $.ajax({
                    url,
                    type: 'POST',
                    data: {
                        reviewers,
                        approver,
                        recordids
                    },
                    success: function (data) {
                        if (data.success) {
                            window.location.reload();
                        } else {
                            alert(data.message);
                        }
                    },
                    error: function (response) {
                        const status = response.status;
                        const data = response.responseJSON;
                        if (status === 422) {
                            $.each(data.errors, function (field, object) {
                                const errorString = object.join(',')
                                $('.error-' + field).html(errorString);
                                $('#add-request-review-approve').animate({ scrollTop: 0 }, 'slow');
                            })
                        } else {
                            alert('Process failure!')
                        }
                    }
                })
            });

            $('#tabledata').one('init.dt', function () {
                $(this).wrap('<div class="workflow-table-scroll" role="region" aria-label="Scrollable table" tabindex="0"></div>');
            });
            const createHeadingSelect = (
                headingName = '', headingId = '',
                values = '', dropdownId = '', columnIndex = 0, caseInsensitive = true
            ) => {
                let nameArr = values.split(',');
                let optionText = "";
                for (let i = 0; i < nameArr.length; i++) {
                    if(nameArr[i]) {
                        optionText += `<option value="${nameArr[i]}">${nameArr[i].replaceAll('|', ', ')}</option>`;
                    }
                }
                $("#tabledata").one("preInit.dt", function() {
                    let table = $('#tabledata').DataTable();
                    const heading = $(`<select class="headingselect"
                            style="margin: 0 auto; font-size: 13px; display: block" id="${dropdownId}">
                                <option value="">${headingName}&nbsp;&nbsp;&#9207;</option>${optionText}
                            </select>`);

                    $('#' + headingId).html(heading);
                    $("#" + dropdownId).on('change', function() {
                        if ($(this).val()) {
                            table.columns(columnIndex).search($(this).val(), null, null, caseInsensitive).draw();
                            $(this).addClass('text-primary');
                            $("#" + dropdownId +  "option").css('color', 'black');
                        } else {
                            table.columns(columnIndex).search('').draw();
                            $(this).removeClass('text-primary');
                        }
                    });
                });
            }

            // Department
            const departmentNames = @json($allDeptNames);
            createHeadingSelect('Process name', 'deptselectdata', departmentNames, 'dept_dropdown', 2);
        });
    </script>
@endsection

