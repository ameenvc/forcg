@extends('layouts.multiselect')

@section('content')
<div class="content risk-module-page audit-workspace risk-form-page" data-audit-legacy="detailopen">
@include('user.audit.shared.legacy',['auditLegacyView'=>'user.action.detailopen'])
<div class="audit-legacy-content">
    <style>.audit-legacy-content .status{
            display: inline-block;
            padding: 7px 5px 5px 7px;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }.audit-legacy-content .status-blue{
            color: #25499c;
            background-color: #d9e2f6;
            border-color: #d9e2f6;
        }.audit-legacy-content .status-red{
            color: #af1e1e;
            background-color: #f8d4d4;
            border-color: #fbeaea;
        }.audit-legacy-content .status-warning{
            color: #af6f1e;
            background-color: #fbdece;
            border-color: #fbf4ea;
        }.audit-legacy-content .status-secondary{
            color: #343a40;
            background-color: #E5E4E2;
            border-color: #edf0f2;
        }.audit-legacy-content .status-success{
            color: #176044;
            background-color: #e0edcf;
            border-color: #bff0dd;
        }.audit-legacy-content .status-flat{
            color: #44b3ab;
            background-color: #e0edcf;
            border-color: #bff0dd;
        }.audit-legacy-content .status-gray{
            color: #737373;
            background-color: #e6e6e6;
            border-color: #fbf4ea;
        }.audit-legacy-content .status-warning{
            color: #af6f1e;
            background-color: #fbdece;
            border-color: #fbf4ea;
        }.audit-legacy-content .process-stage-point{
            position: relative;
        }.audit-legacy-content .process-stage-point span{
            background: #CFCFCF;
            position: relative;
        }.audit-legacy-content .process-stage-point span::after{
            content: '';
            position: absolute;
            width: 100%;
            top: 1.5rem;
            left: -2rem;
            white-space: nowrap;
        }.audit-legacy-content .process-stage-point:last-child span::after{
            left: -1rem;
        }.audit-legacy-content .process-stage-point span.hide-action::after{
            display: none;
        }.audit-legacy-content .process-stage-point span.span-awaiting-action::after{
            content: 'Awaiting actions';
        }.audit-legacy-content .process-stage-point span.span-action-proposed::after{
            content: 'Actions Proposed';
        }.audit-legacy-content .process-stage-point span.span-action-hod-review-awaiting::after{
            content: 'HOD Review awaiting';
        }.audit-legacy-content .process-stage-point span.span-action-hod-rejected::after{
            content: 'HOD Rejected';
        }.audit-legacy-content .process-stage-point span.span-action-reviewed-ok::after{
            content: 'Action Approved';
        }.audit-legacy-content .process-stage-point span.span-action-reviewed-not-ok::after{
            content: 'Action Rejected';
        }.audit-legacy-content .process-stage-point span.span-need-more-action::after{
            content: 'Need More Action';
        }.audit-legacy-content .process-stage-point span.span-action-completed::after{
            content: 'Actions Completed';
        }.audit-legacy-content .process-stage-point span.span-closed::after{
            content: 'Closed';
        }.audit-legacy-content .process-stage-point:not(:last-child)::after{
            content: '';
            position: absolute;
            top: 35%;
            left: 25%;
            width: 100%;
            height: 2px;
            background: #000000;
        }.audit-legacy-content .bg-warning{
            background-color: #fbdece;
        }.audit-legacy-content .bg-success{
            background-color: #e0edcf;
        }.audit-legacy-content .bg-danger{
            background-color: #f8d4d4;
        }.audit-legacy-content .bg-primary{
            background-color: #d9e2f6;
        }.audit-legacy-content .bg-secondary{
            background-color: #E5E4E2;
        }.audit-legacy-content .bg-flat{
            background: #bff0dd;
        }.audit-legacy-content .send-notification-item{
            background: #343A40;
            border-radius: 0.25rem;
            align-items: center;
            height: 2.5rem;
            padding: 0.5rem 1.75rem;
            margin-right: 2rem;
            margin-bottom: 1rem;
        }.audit-legacy-content .send-notification-item img{
            width: 25px;
            height: 25px;
            border-radius: 50%;
            margin-right: 1rem;
        }.audit-legacy-content .timeline-point{
            position: relative;
        }.audit-legacy-content .timeline-point:not(:last-child):after{
            content: '';
            position: absolute;
            top: 3.15rem;
            left: -1.35rem;
            width: 4rem;
            height: 2px;
            background: #000000;
            transform: rotate(90deg);
        }.audit-legacy-content .btn-export:focus{
            box-shadow: none !important;
        }


        @media only screen and (max-width: 767px) {.audit-legacy-content .content{
                padding: 1rem 1rem 1px !important;
            }.audit-legacy-content .d-block-sp{
                display: block !important;
            }.audit-legacy-content .mb-2-sp{
                margin-bottom: 1rem !important;
            }
        }

        @media only screen and (min-width: 768px) and (max-width: 991px) {.audit-legacy-content .content{
                padding: 1.875rem 1.875rem 1px !important;
            }.audit-legacy-content .process-stage{
                margin-left: 0 !important;
            }.audit-legacy-content .process-stage .process-stage-point span{
                margin-right: 2.5rem !important;
            }.audit-legacy-content .process-stage-point:not(:last-child)::after{
                left: 27%;
            }.audit-legacy-content .w-change{
                flex: 0 0 50%;
                max-width: 50%;
            }
        }

        @media only screen and (min-width: 992px) and (max-width: 1199px) {.audit-legacy-content .process-stage-point span.span-action-completed::after{
                left: -5rem;
            }
        }
    </style>
    @php
        $dept = DB::table('departments')->where('id', $issue->department)->value('departmentname');
        $switch = 0;
        $type = App\Type::where('order', $issue->type)->first();
        $switch = $type ? 1 : 0;
        $issue_docs_of_one_item = App\Multipleissue::where('id', $issue->id)->where('issue_file', '!=', 'NULL')->where('issue_file', '!=', null)->get();
        $action_docs_of_one_item = App\Mutlipleaction::where('id', $issue->id)->where('action_file', '!=', 'NULL')->where('action_file', '!=', null)->get();
    @endphp
    <!-- Page Content -->
    <div class="content px-0">
        <!-- Horizontal -->
        <div class="block block-rounded">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex d-flex-left p-2 align-items-center">
                    <a href="{{ url()->previous() }}" class="btn btn-secondary btn-sm bg-black mr-4 rounded-0">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                    <span class="mr-2">Audit Details</span>
                    <span>{{ $issue->title }}</span>
                </div>
                <div class="d-flex-right p-2 d-flex">
                    <div class="d-flex mr-4 border-right">
                        @php
                            $resp_user_image = DB::table('users')->where('email',$issue->responsibility)->value('profile_picture');
                            $posted_user_image = DB::table('users')->where('employeeid',$issue->postedby)->value('profile_picture');
                        @endphp
                        @if($resp_user_image)
                            <img class="img-avatar img-avatar48 mr-3" src="{{ asset('/storage/profile/'.$resp_user_image) }}">
                        @else
                            <img class="img-avatar img-avatar48 mr-3" src="{{asset('/images/avatar10.jpg')}}" />
                        @endif

                        @if($posted_user_image)
                            <img class="img-avatar img-avatar48 mr-3" src="{{ asset('/storage/profile/'.$posted_user_image) }}">
                        @else
                            <img class="img-avatar img-avatar48 mr-3" src="{{asset('/images/avatar10.jpg')}}" />
                        @endif
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="mr-2">
                            <button class="btn btn-primary px-3" onclick="window.print();">
                                <i class="fa fa-print mr-2"></i> Print
                            </button>
                        </div>
                        <div class="dropdown">
                            <button type="button" class="btn btn-success btn-export dropdown-toggle"
                                    id="dropdown-export"
                                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fa fa-file-download mr-2"></i> Export
                            </button>
                            <div class="dropdown-menu font-size-sm" aria-labelledby="dropdown-export">
                                <a class="dropdown-item" href="{{ route('user.actionsystem.exportPDF.detailopen', $issue->id) }}">PDF</a>
{{--                                <a class="dropdown-item" href="javascript:void(0)">Excel</a>--}}
{{--                                <a class="dropdown-item" href="javascript:void(0)">Word</a>--}}
                                <a class="dropdown-item" href="{{ route('user.actionsystem.exportreporttemplate.detailopen', $issue->id) }}">Customized Report</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-4 px-5 d-flex justify-content-around d-block-sp">
                <div class="col-md-5 mr-4 pb-3 mb-2-sp">
                    <label class="mt-2 ml-2"><i class="fa fa-eye mr-2 p-1"></i> Overview</label>
                    <div class="d-flex">
                        <span class="status status-red mr-3 mt-3 px-3 py-2">{{ $issue->issueid }}</span>
                        <!-- <span class="status status-flat mr-3 mt-3 px-3 py-2">{{ $issue->category }}</span> -->
                        <span class="status status-blue mr-3 mt-3 px-3 py-2">{{ $dept }}</span>
                        @if($division)
                        <span class="status status-warning mr-3 mt-3 px-3 py-2">{{ $division }}</span>
                        @endif
                        @if($area)
                        <span class="status status-flat mr-3 mt-3 px-3 py-2">{{ $area }}</span>
                        @endif
                        <span class="status mr-3 mt-3 px-3 py-2" style="color:{{ $switch ? $type->text_color : '#25499c'}};background-color:{{ $switch ? $type->background_color : '#d9e2f6'}}">
                            {{ $switch ? $type->name : '' }}
                        </span>
                    </div>
                </div>
                <div class="col-md-7">
                    <label class="mt-2 ml-2"><i class="fa fa-chart-line mr-2 p-1"></i> Status & Timeline</label>
                    <div class="mt-2">
                        <label>Current Process Stage</label>
                        <div class="d-flex mt-3 ml-3 process-stage">
                            <label class="process-stage-point">
                                <span class="rounded-circle mr-5 d-inline-block p-2 span-awaiting-action @if($issue->processstage != 'Awaiting actions') hide-action @else bg-secondary @endif"></span>
                            </label>
                            <label class="process-stage-point">
                                <span class="rounded-circle mr-5 d-inline-block p-2 span-action-hod-review-awaiting @if($issue->processstage != 'HOD Review awaiting') hide-action @else bg-warning @endif"></span>
                            </label>
                            <label class="process-stage-point">
                                <span class="rounded-circle mr-5 d-inline-block p-2 span-action-hod-rejected @if($issue->processstage != 'HOD Rejected') hide-action @else bg-danger @endif"></span>
                            </label>
                            <label class="process-stage-point">
                                <span class="rounded-circle mr-5 d-inline-block p-2 span-action-proposed @if($issue->processstage != 'Actions Proposed') hide-action @else bg-flat @endif"></span>
                            </label>
                            <label class="process-stage-point">
                                <span class="rounded-circle mr-5 d-inline-block p-2 span-action-reviewed-ok @if($issue->processstage != 'Action Reviewed, OK') hide-action @else bg-success @endif"></span>
                            </label>
                            <label class="process-stage-point">
                                <span class="rounded-circle mr-5 d-inline-block p-2 span-action-reviewed-not-ok @if($issue->processstage != 'Action Reviewed, Not OK') hide-action @else bg-danger @endif"></span>
                            </label>
                            <label class="process-stage-point">
                                <span class="rounded-circle mr-5 d-inline-block p-2 span-need-more-action @if($issue->processstage != 'Need More Action') hide-action @else bg-warning @endif"></span>
                            </label>
                            <label class="process-stage-point">
                                <span class="rounded-circle mr-5 d-inline-block p-2 span-action-completed @if($issue->processstage != 'Actions Completed') hide-action @else bg-primary @endif"></span>
                            </label>
                            <label class="process-stage-point">
                                <span class="rounded-circle mr-5 d-inline-block p-2 span-closed @if(!in_array($issue->status, ['closed', 'closed after due'])) hide-action @else bg-danger @endif"></span>
                            </label>
                        </div>
                    </div>
                    <div class="mt-4 d-flex justify-content-between">
                        <label>Due Date: {{ date('d-m-Y', strtotime($issue->duedate)) }}</label>
                        <!-- <label>Last Reviewed: {{ date('d-m-Y', strtotime($issue->updated_at)) }}</label> -->
                        <label>Last Updated: {{ date('d-m-Y', strtotime($issue->updated_at)) }}</label>
                    </div>
                </div>
            </div>
            <div class="mt-4 px-5 d-flex row">
                <div class="col-md-12">
                    <label class="mt-3 ml-4"><i class="fa fa-clipboard-list mr-2 px-2 py-1"></i> Details</label>
                    <div class="mt-4 px-5 d-flex d-block-sp">
                        <div class="observation col-md-7">
                            <label>{{ $issue->title }}</label>
                            <p class="text-justify">{{ $issue->observation }}</p>
                        </div>
                        <div class="responsibility col-md-5 d-flex justify-content-center d-block-sp">
                            <div>
                                <label>Responsibility</label><br>
                                <div class="d-flex align-items-center">
                                    @if($issue->responsible && $issue->responsible->profile_picture)
                                        <img class="img-avatar img-avatar48 mr-3" alt="{{ $issue->responsible->name }}"
                                             src="{{ asset('/storage/profile/'.$issue->responsible->profile_picture) }}">
                                    @else
                                        <img class="img-avatar img-avatar48 mr-3" alt="No picture"
                                             src="{{asset('/images/avatar10.jpg')}}" />
                                    @endif
                                    {{ $issue->responsible ? $issue->responsible->name : '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 px-5">
                        <label class="ml-3">Agreed Action & Correction</label>
                        <div class="d-flex ml-3 mr-5 mt-2 d-block-sp">
                            <div class="col-md-6 bg-white mr-4 p-3 w-change mb-2-sp">
                                <label>Agreed Action</label>
                                @if($issue->agreedaction)
                                    <p>{{ $issue->agreedaction }}</p>
                                @else
                                    <p class="text-danger">No agreed action added</p>
                                @endif
                            </div>
                            <div class="col-md-6 bg-white p-3 w-change">
                                <label>Correction</label>
                                @if($issue->correction)
                                    <p>{{ $issue->correction }}</p>
                                @else
                                    <p class="text-danger">No correction added</p>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="mt-5 px-5">
                        <label class="ml-3">Root Cause & Corrective Action</label>
                        <div class="d-flex ml-3 mr-5 mt-2 d-block-sp">
                            <div class="col-md-6 bg-white mr-4 p-3 w-change mb-2-sp">
                                <label>Root Cause</label>
                                @if($issue->rootcause)
                                    <p>{{ $issue->rootcause }}</p>
                                @else
                                    <p class="text-danger">No root cause added</p>
                                @endif
                            </div>
                            <div class="col-md-6 bg-white p-3 w-change">
                                <label>Corrective Action</label>
                                @if($issue->correctiveaction)
                                    <p>{{ $issue->correctiveaction }}</p>
                                @else
                                    <p class="text-danger">No corrective action added</p>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 px-5">
                        <label class="ml-3">Potential risks</label>
                        <div class="d-flex">
                            @if($issue->related_risks)
                                @php
                                    $relatedRisks = json_decode($issue->related_risks, true);
                                @endphp
                                @if(is_array($relatedRisks) || is_object($relatedRisks))
                                    @foreach($relatedRisks as $riskId => $riskItem)
                                        <a href="#" class="btn btn-primary btn-sm ml-3"> {{ $riskItem }} </a>
                                    @endforeach
                                @endif
                            @else
                                <label class="text-danger ml-3">No potential risks added</label>
                            @endif
                        </div>
                    </div>
                    <div class="mt-2 px-5">
                        <label class="ml-3 mb-3">Attachments</label>
                        <div class="ml-3 mb-4">
                            <label>・Attachments of Issues</label>
                            <div class="d-flex">
                                @if(count($issue_docs_of_one_item) > 0)
                                    @php
                                        $hasAttachmentOfIssue = false;
                                    @endphp
                                    @foreach($issue_docs_of_one_item as $issue_item)
                                        @if( $issue_item->issue_file)
                                            @if(File::exists(public_path('/storage/issue_files/'.$issue_item->issue_file)))
                                                <a href="{{asset("storage/issue_files/" . rawurlencode($issue_item->issue_file))}}"
                                                   download="{{$issue_item->issue_file}}"
                                                   class="btn btn-success btn-sm mr-3">
                                                    {{ $issue_item->issue_file}}
                                                </a>
                                            @else
                                                <a href="#" class="btn btn-success btn-sm mr-3">
                                                    {{ $issue_item->issue_file}}
                                                </a>
                                            @endif
                                            @php
                                                $hasAttachmentOfIssue = true;
                                            @endphp
                                        @endif
                                    @endforeach
                                    @if(!$hasAttachmentOfIssue)
                                        <label class="text-danger ml-2">No attachments of issues added</label>
                                    @endif
                                @else
                                    <label class="text-danger ml-2">No attachments of issues added</label>
                                @endif
                            </div>
                        </div>
                        <div class="ml-3">
                            <label>・Attachments of Actions</label>
                            <div class="d-flex">
                                @if(count($action_docs_of_one_item) > 0)
                                    @php
                                        $hasAttachmentOfAction = false;
                                    @endphp
                                    @foreach($action_docs_of_one_item as $action_item)
                                        @if($action_item->action_file)
                                            @if(File::exists(public_path('/storage/action_files/'.$action_item->action_file)))
                                                <a href="{{asset("storage/action_files/" . rawurlencode($action_item->action_file))}}"
                                                   download="{{$action_item->action_file}}"
                                                   class="btn btn-success btn-sm mr-3">
                                                    {{ $action_item->action_file}}
                                                </a>
                                            @else
                                                <a href="#" class="btn btn-success btn-sm mr-3">
                                                    {{ $action_item->action_file}}
                                                </a>
                                            @endif
                                            @php
                                                $hasAttachmentOfAction = true;
                                            @endphp
                                        @endif
                                    @endforeach
                                    @if(!$hasAttachmentOfAction)
                                        <label class="text-danger ml-2">No attachments of actions added</label>
                                    @endif
                                @else
                                    <label class="text-danger ml-2">No attachments of actions added</label>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 px-5 d-flex mb-4">
                        <div class="col-md-7">
                            <label class="ml-1">Send Notifications To</label>
                            <div class="d-flex">
                                @if(count($notificationUsers) > 0)
                                    @foreach($notificationUsers as $user)
                                        <div class="send-notification-item">
                                            <img src="{{ asset('/storage/profile/'.$user->profile_picture) }}">
                                            <label class="text-white m-0">{{ $user->name }}</label>
                                        </div>
                                    @endforeach
                                @else
                                    <label class="text-danger ml-2">No users to send notifications</label>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-5">
                            <label class="ml-3">Email reminder for action</label>
                            @if(count($frequency))
                                @foreach($frequency as $freq)
                                    <div class="d-flex align-items-center mt-2 ml-3">
                                        <i class="fa fa-calendar-alt"></i>
                                        {{ $freq }}
                                    </div>
                                @endforeach
                            @else
                                <br><label class="text-danger ml-3">No email reminder for action</label>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-4 px-5 d-block row">
                <div>
                    <label class="mt-3 ml-4"><i class="fa fa-chart-line mr-2 px-2 py-1"></i> Timeline & Review</label>
                    <div class="d-flex justify-content-center">
                        <div class="col-md-5">
                            <label class="d-block text-right mb-0">Added By & Date</label>
                            <!-- <label class="d-block text-right mb-0">Last Reviewed By & Date</label> -->
                            <label class="d-block text-right mb-0">Action Reviewed By & Date</label>
                            <label class="d-block text-right mb-0">Hod Reviewed By & Date</label>
                            <label class="d-block text-right mb-0">Closure reviewed by and Date</label>
                        </div>
                        <div class="col-md-1">
                            <span class="d-block timeline-point"></span>
                            <span class="d-block timeline-point"></span>
                            <span class="d-block timeline-point"></span>
                            <span class="d-block timeline-point"></span>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center">
                                @if($issue->postedBy && $issue->postedBy->profile_picture && File::exists(public_path('/storage/profile/'.$issue->postedBy->profile_picture)))
                                    <img class="img-avatar mr-3" alt="{{ $issue->postedBy->name }}" style="width:32px;height:32px"
                                         src="{{ asset('/storage/profile/'.$issue->postedBy->profile_picture) }}">
                                @else
                                    <img class="img-avatar mr-3" alt="No picture" style="width:32px;height:32px"
                                         src="{{asset('/images/avatar10.jpg')}}" />
                                @endif
                                <div class="d-block">
                                    <label>{{ $issue->postedBy ? $issue->postedBy->name : 'Not Specified' }}</label><br>
                                    <label> {{ date('d-m-Y', strtotime($issue->created_at)) }}</label>
                                </div>
                            </div>
                            <!-- <div class="d-flex align-items-center mt-3">
                                @if($issue->approvedBy && $issue->approvedBy->profile_picture && File::exists(public_path('/storage/profile/'.$issue->approvedBy->profile_picture)))
                                    <img class="img-avatar mr-3" alt="{{ $issue->approvedBy->name }}" style="width:32px;height:32px"
                                         src="{{ asset('/storage/profile/'.$issue->approvedBy->profile_picture) }}">
                                @else
                                    <img class="img-avatar mr-3" alt="No picture" style="width:32px;height:32px"
                                         src="{{asset('/images/avatar10.jpg')}}" />
                                @endif
                                <div class="d-block">
                                    <label>{{ $issue->approvedBy ? $issue->approvedBy->name : 'Not Specified' }}</label><br>
                                    <label>on {{ date('d-m-Y', strtotime($issue->updated_at)) }}</label>
                                </div>
                            </div> -->
                            <div class="d-flex align-items-center mt-3">
                                @if($issue->reviewedBy && $issue->reviewedBy->profile_picture && File::exists(public_path('/storage/profile/'.$issue->reviewedBy->profile_picture)))
                                    <img class="img-avatar mr-3" alt="{{ $issue->reviewedBy->name }}" style="width:32px;height:32px"
                                         src="{{ asset('/storage/profile/'.$issue->reviewedBy->profile_picture) }}">
                                @else
                                    <img class="img-avatar mr-3" alt="No picture" style="width:32px;height:32px"
                                         src="{{asset('/images/avatar10.jpg')}}" />
                                @endif
                                <div class="d-block">
                                    <label>{{ $issue->reviewedBy ? $issue->reviewedBy->name : '-' }}</label><br>
                                    <label> {{ $issue->reviewed_by_date ? date('d-m-Y', strtotime($issue->reviewed_by_date)) : '' }}</label>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mt-3">
                                    @if($issue->hodreviewedBy && $issue->hodreviewedBy->profile_picture && File::exists(public_path('/storage/profile/'.$issue->hodreviewedBy->profile_picture)))
                                        <img class="img-avatar mr-3" alt="{{ $issue->hodreviewedBy->name }}" style="width:32px;height:32px"
                                            src="{{ asset('/storage/profile/'.$issue->hodreviewedBy->profile_picture) }}">
                                    @else
                                        <img class="img-avatar mr-3" alt="No picture" style="width:32px;height:32px"
                                            src="{{asset('/images/avatar10.jpg')}}" />
                                    @endif
                                    <div class="d-block">
                                        <label>{{ $issue->hodreviewedBy ? $issue->hodreviewedBy->name : '-' }}</label><br>
                                        <label> {{ $issue->hod_reviewed_by_date ? date('d-m-Y', strtotime($issue->hod_reviewed_by_date)) : '' }}</label>
                                    </div>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                @if($issue->closedBy && $issue->closedBy->profile_picture && File::exists(public_path('/storage/profile/'.$issue->closedBy->profile_picture)))
                                    <img class="img-avatar mr-3" alt="{{ $issue->closedBy->name }}" style="width:32px;height:32px"
                                         src="{{ asset('/storage/profile/'.$issue->closedBy->profile_picture) }}">
                                @else
                                    <img class="img-avatar mr-3" alt="No picture" style="width:32px;height:32px"
                                         src="{{asset('/images/avatar10.jpg')}}" />
                                @endif
                                <div class="d-block">
                                    <label>{{ $issue->closedBy ? $issue->closedBy->name : '-' }}</label><br>
                                    <label> {{ $issue->closed ? date('d-m-Y', strtotime($issue->closed)) : '' }}</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-4 px-5 d-block row pb-4">
                <div>
                    <label class="mt-3 ml-4"><img src="https://cdn.iconscout.com/icon/free/png-256/free-forum-1779761-1513575.png" class="mr-2 px-2 py-1" style="width:30px"> User Interaction</label>
                    <div class="d-block mt-4 ml-6">
                        <label>Closure Remarks</label>
                        @if($issue->remarks)
                            <p>{{ $issue->remarks }}</p>
                        @else
                            <p class="text-danger">No remarks added</p>
                        @endif
                    </div>
                    <div class="d-block mt-4 ml-6">
                        <label>Action Review Remarks</label>
                        @if($issue->action_remarks)
                            <p>{{ $issue->action_remarks }}</p>
                        @else
                            <p class="text-danger">No action review remarks added</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="mt2 pb-5 px-5 d-block row">
                <div class="d-flex justify-content-end">
                    <button class="btn btn-primary px-3" onclick="window.print();">
                        <i class="fa fa-print mr-2"></i> Print
                    </button>
                </div>
            </div>
        </div>
        <!-- END Horizontal -->
    </div>
    <!-- END Page Content -->
</div>
</div>
@endsection
