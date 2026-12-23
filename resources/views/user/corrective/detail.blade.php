@extends('layouts.multiselect')

@section('record-workflow-module', 'corrective')
@section('record-workflow-title', \Illuminate\Support\Str::limit($corrective->title ?? '', 110) ?: 'Corrective action')
@section('record-workflow-record', 'true')
@section('content')
    <style>
        .status {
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

        .status-blue {
            color: #25499c;
            background-color: #d9e2f6;
            border-color: #d9e2f6;
        }

        .status-red {
            color: #af1e1e;
            background-color: #f8d4d4;
            border-color: #fbeaea;
        }
        .status-warning {
            color: #af6f1e;
            background-color: #fbdece;
            border-color: #fbf4ea;
        }
        .status-secondary {
            color: #343a40;
            background-color: #E5E4E2;
            border-color: #edf0f2;
        }
        .status-success {
            color: #176044;
            background-color: #e0edcf;
            border-color: #bff0dd;
        }
        .status-flat {
            color: #44b3ab;
            font-weight:bolder !important;
            background-color:#cbe7e6;
            border-color: #bff0dd;
        }
        .process-stage-point {
            position: relative;
        }
        .process-stage-point span {
            background: #CFCFCF;
            position: relative;
            font-size: 0.65rem;
        }
        .process-stage-point span::after {
            content: '';
            position: absolute;
            width: 100%;
            top: 1.5rem;
            left: -2rem;
            white-space: nowrap;
        }
        .process-stage-point span.hide-action::after {
            display: none;
        }
        .process-stage-point span.span-awaiting-action::after {
            content: 'Awaiting actions';
        }
        .process-stage-point span.span-action-proposed::after {
            content: 'Actions Proposed';
        }
        .process-stage-point span.span-action-reviewed-ok::after {
            content: 'Action Approved';
        }
        .process-stage-point span.span-action-reviewed-not-ok::after {
            content: 'Action Rejected';
        }
        .process-stage-point span.span-need-more-action::after {
            content: 'Need More Action';
        }
        .process-stage-point span.span-action-completed::after {
            content: 'Actions Completed';
        }
        .process-stage-point span.span-correction-proposed-rc-awaiting-action::after {
            content: 'Correction Proposed- RC Awaiting';
        }
        .process-stage-point span.span-proposed-review-awaiting-action::after {
            content: 'Actions Proposed- Review Awaiting';
        }
        .process-stage-point span.span-rc-update-correction-awaiting-action::after {
            content: 'RC Updated- Correction Awaiting';
        }
        .process-stage-point span.span-rejected::after {
            content: 'Entry Rejected';
        }
        .process-stage-point span.span-entry-under-review-action::after {
            content: 'Entry Under Review';
            left: 0rem;
        }
        .process-stage-point span.span-close-action:after {
            content: 'Closed';
            left: -10px;
        }
        .process-stage-point:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 35%;
            left: 25%;
            width: 100%;
            height: 2px;
            background: #000000;
        }
        .bg-warning {
            background-color: #fbdece !important;
        }
        .bg-success {
            background-color: #e0edcf !important;
        }
        .bg-danger {
            background-color: #f8d4d4 !important;
        }
        .bg-primary {
            background-color: #d9e2f6 !important;
        }
        .bg-secondary {
            background-color: #E5E4E2 !important;
        }
        .bg-blue {
            background-color: #25499c !important;
        }
        .bg-flat {
            background: #bff0dd !important;
        }
        .send-notification-item {
            background: #343A40;
            border-radius: 0.25rem;
            align-items: center;
            min-height: 2.5rem;
            padding: 0.5rem 1.75rem;
            margin-right: 2rem;
            margin-bottom: 1rem;
            display: flex;
        }
        .send-notification-item img {
            width: 25px;
            height: 25px;
            border-radius: 50%;
            margin-right: 1rem;
        }
        .timeline-point {
            position: relative;
        }
        .timeline-point:not(:last-child):after {
            content: '';
            position: absolute;
            top: 3.15rem;
            left: -1.35rem;
            width: 4rem;
            height: 2px;
            background: #000000;
            transform: rotate(90deg);
        }
        .btn-export:focus {
            box-shadow: none !important;
        }
        /* Mobile */
        @media only screen and (max-width: 400px) {
            .d-block-400 {
                display: block !important;
            }
            .d-block-400 div {
                margin-bottom: 10px;
            }
            .d-block-400 div:first-child {
                margin-right: 0 !important;
            }
            .d-block-400 div:first-child button {
                width: 100%;
            }
            .process-stage .process-stage-point span {
                margin-right: 2vw !important;
            }
            .process-stage-point:not(:last-child)::after {
                left: 3.5vw !important;
            }
            body {
                width: 100%
            }
            .d-block-643 {
                display: block !important;
            }
            .content {
                padding: 1rem 1rem 1px !important;
            }
            .d-block-sp {
                display: block !important;
            }

            .mb-2-sp {
                margin-bottom: 1rem !important;
            }

            .px-adjust {
                padding-right: 0.25rem !important;
                padding-left: 0.25rem !important;
            }

            .px-adjust .correction-block-adjust {
                margin-right: 0.25rem !important;
            }

            .root-cause-table-adjust {
                margin-left: 0.25rem !important;
                margin-right: 0.25rem !important;
            }
            .send-notification-item {
                height: auto;
                text-align: center;
            }
            .frequency-adjust {
                display: block !important;
                text-align: center !important;
            }
            .frequency-adjust div:first-child {
                background: none !important;
            }
            .px-xs-adjust {
                padding-right: 1rem !important;
                padding-left: 1rem !important;
            }
            .mr-xs-adjust {
                margin-right: 0 !important;
            }
            .d-none-643 {
                display: none;
            }
        }
        @media only screen and (min-width: 400px) and (max-width: 643px) {
            body {
                width: 100%
            }
            .d-block-643 {
                display: block !important;
            }
            .content {
                padding: 1rem 1rem 1px !important;
            }
            .d-block-sp {
                display: block !important;
            }

            .mb-2-sp {
                margin-bottom: 1rem !important;
            }

            .px-adjust {
                padding-right: 0.25rem !important;
                padding-left: 0.25rem !important;
            }

            .px-adjust .correction-block-adjust {
                margin-right: 0.25rem !important;
            }

            .root-cause-table-adjust {
                margin-left: 0.25rem !important;
                margin-right: 0.25rem !important;
            }
            .send-notification-item {
                height: auto;
                text-align: center;
            }
            .frequency-adjust {
                display: block !important;
                text-align: center !important;
            }
            .frequency-adjust div:first-child {
                background: none !important;
            }
            .px-xs-adjust {
                padding-right: 1rem !important;
                padding-left: 1rem !important;
            }
            .mr-xs-adjust {
                margin-right: 0 !important;
            }
            .d-none-643 {
                display: none;
            }
            .process-stage .process-stage-point span {
                margin-right: 3.5vw !important;
            }
            .process-stage-point:not(:last-child)::after {
                left: 2.5vw !important;
            }
        }
        @media only screen and (min-width: 643px) and (max-width: 767px) {
            .content {
                padding: 1rem 1rem 1px !important;
            }
            .d-block-sp {
                display: block !important;
            }

            .mb-2-sp {
                margin-bottom: 1rem !important;
            }

            .px-adjust {
                padding-right: 0.25rem !important;
                padding-left: 0.25rem !important;
            }

            .px-adjust .correction-block-adjust {
                margin-right: 0.25rem !important;
            }

            .root-cause-table-adjust {
                margin-left: 0.25rem !important;
                margin-right: 0.25rem !important;
            }
            .process-stage .process-stage-point span {
                margin-right: 4.75vw !important;
            }
            .process-stage-point:not(:last-child)::after {
                left: 2vw !important;
            }
            .root-cause-resp {
                display: block !important;
            }
            .root-cause-resp span {
                display: block !important;
                text-align: center !important;
            }
        }
        /* Tablet */
        @media only screen and (min-width: 768px) and (max-width: 991px) {
            .content {
                padding: 1.875rem 1.875rem 1px !important;
            }
            .process-stage {
                margin-left: 0 !important;
            }
            .process-stage .process-stage-point span {
                margin-right: 1rem !important;
            }
            .process-stage-point:not(:last-child)::after {
                left: 40%;
            }
            .w-change {
                flex: 0 0 50%;
                max-width: 50%;
            }
            .px-adjust {
                padding-right: 0.25rem !important;
                padding-left: 0.25rem !important;
            }
            .px-adjust .correction-block-adjust {
                margin-right: 0.25rem !important;
            }
            .root-cause-table-adjust {
                margin-left: 1rem !important;
                margin-right: 1rem !important;
            }
            .root-cause-resp {
                display: block !important;
            }
            .root-cause-resp span {
                display: block !important;
                text-align: center !important;
            }
        }
        @media only screen and (min-width: 807px) and (max-width: 992px) {
            .process-stage .process-stage-point span {
                margin-right: 1.25rem !important;
            }
            .responsibility-dep-date-adjust {
                display: block !important;
            }
            .responsibility-dep-date-adjust div:first-child {
                margin-right: 0 !important;
                margin-bottom: 5px !important;
            }
            .root-cause-resp {
                display: block !important;
            }
            .root-cause-resp span {
                display: block !important;
                text-align: center !important;
            }
        }
        /* Desktop */
        @media only screen and (min-width: 992px) and (max-width: 1199px) {
            .process-stage-point span.span-action-completed::after {
                left: -5rem;
            }
            .process-stage .process-stage-point span {
                margin-right: 2.075rem !important;
            }
            .process-stage-point:not(:last-child)::after {
                left: 30%;
            }
            .root-cause-resp {
                display: block !important;
            }
            .root-cause-resp span {
                display: block !important;
                text-align: center !important;
            }
            .px-adjust {
                padding-right: 2rem !important;
                padding-left: 2rem !important;
            }
            .px-adjust .correction-block-adjust {
                margin-right: 0 !important;
            }
            .root-cause-table-adjust {
                margin-left: 1rem !important;
                margin-right: 1rem !important;
            }
        }
        @media only screen and (min-width: 1199px) and (max-width: 1340px) {
            .process-stage .process-stage-point span {
                margin-right: 2.5rem !important;
            }
            .process-stage-point:not(:last-child)::after {
                left: 28%;
            }
        }
        .multiple-avatar:not(:first-child) {
            margin-left: -1.5rem;
        }
        .table-custom thead th {
            font-weight: 600;
            font-size: 12px;
            text-transform: none;
            letter-spacing: 0;
            text-align: center;
        }
        .table-custom tbody td {
            text-align: center;
            vertical-align: middle;
        }
        .table-custom tbody td:nth-child(3) {
            text-align: left;
        }
        .table-custom {
            border-top: none;
            border-left: none;
            border-right: none;
        }
        .table-custom thead tr th {
            background: #252945;
            color: white;
            border: none;
        }
        .table-custom thead tr th:not(:last-child) {
            border-right: 1px solid #e1e6e9;
        }
        .table-custom thead tr th:first-child {
            border-radius: 10px 0 0 0;
        }
        .table-custom thead tr th:last-child {
            border-radius: 0 10px 0 0;
        }
        .btn-close-modal-custom {
            padding: 0.25rem !important;
            margin: 0 !important;
        }
        .btn-close-modal-custom:focus {
            outline: none;
        }
        .scrollable{
            height:100%;
            overflow-x: scroll;
            overflow-y: scroll;
        }
        /********************* History Table Style- End ************/
        @media print {
            .table-custom thead tr th {
                background-color: #252945 !important;
            }
            * {
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            /* 1. Force the container to stack vertically */
            .maintage-adjust {
                display: block !important; /* Overrides flexbox */
            }

            /* 2. Make both inner divs full width */
            .maintage-adjust > div {
                width: 100% !important;
                margin-right: 0 !important;
                margin-bottom: 20px !important; /* Adds spacing between the rows */
            }

            /* 3. Explicitly override the inline width: 65% on the second div */
            #processStage {
                width: 100% !important;
            }
        }
    </style>
    @include('user.record-workflow.detail-links', ['detailLinks' => [
        'record-overview' => 'Overview', 'record-correction' => 'Correction',
        'record-root-cause' => 'Root cause', 'record-corrective-actions' => 'Corrective actions',
        'record-attachments' => 'Attachments', 'record-closure' => 'Review',
        'record-history' => 'Audit trail'
    ]])
    @php
        $detailDate = static function ($value) {
            $timestamp = $value ? strtotime($value) : false;
            return $timestamp === false ? null : date('d-M-Y', $timestamp);
        };
        $detailText = static function ($value) {
            return trim(html_entity_decode(strip_tags(preg_replace('~<br\s*/?>|</(?:p|div|li)>~i', "\n", (string) $value)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        };
    @endphp
    <div class="content px-0 corrective-detail-workspace">
        <div class="alert alert-success w-100 d-none mt-2" id="success_action" style="font-size:13px;"></div>
    <ul class="alert alert-danger w-100 d-none mt-2" id="error_action" style="font-size:13px;">
        Internal server error, we are trying to fix them soon
    </ul>
    <div class="alert alert-success d-none w-100 mt-2" id="success_issue" style="font-size:12px;"></div>
    <ul class="alert alert-danger d-none w-100 mt-2" id="error_issue" style="font-size:12px;">
        Internal server error, we are trying to fix them soon
    </ul>
        @if(!empty($workflowActions))
            <section class="corrective-detail-section corrective-next-step" aria-labelledby="corrective-next-step-title">
                <div>
                    <h2 id="corrective-next-step-title">Workflow actions</h2>
                    <p>{{ $workflowActions[0]['description'] }}</p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 8px">
                    @include('user.record-workflow.action-links', ['workflowActionClass' => 'btn btn-outline-primary risk-header-button'])
                </div>
            </section>
        @endif
        <section id="record-overview" class="corrective-detail-section" aria-labelledby="corrective-overview-title">
            <div class="corrective-detail-toolbar">
                <a href="{{ url('user/corrective/corrissues') }}" class="btn btn-outline-primary risk-header-button">
                    <i class="fa fa-arrow-left mr-1" aria-hidden="true"></i> NCR &amp; CA register
                </a>
                <div class="corrective-detail-tool-actions">
                    <button type="button" class="btn btn-outline-primary risk-header-button" onclick="window.print()">
                        <i class="fa fa-print mr-1" aria-hidden="true"></i> Print
                    </button>
                    <a class="btn btn-outline-primary risk-header-button" href="{{ route('corrective.exportPdf', $corrective->id) }}">
                        <i class="fa fa-download mr-1" aria-hidden="true"></i> Export PDF
                    </a>
                </div>
            </div>
            <h2 id="corrective-overview-title">Overview</h2>
            <dl class="corrective-detail-facts">
                <div><dt>Reference</dt><dd><span class="record-reference">{{ $corrective->issueid }}</span></dd></div>
                <div><dt>Process stage</dt><dd id="processStage">{!! $processStage !!}</dd></div>
                @if($corrective->typ)<div><dt>Type</dt><dd>@include('user.corrective._type-chip', ['correctiveType' => $corrective->typ])</dd></div>@endif
                <div><dt>Category</dt><dd>{{ $cat ?: 'Not recorded' }}</dd></div>
                <div><dt>Correction department</dt><dd>{{ $dept ?: 'Unassigned' }}</dd></div>
                @if($corrective->division)<div><dt>Division</dt><dd>{{ $corrective->division->name }}</dd></div>@endif
                @if($corrective->area)<div><dt>Subdivision</dt><dd>{{ $corrective->area->name }}</dd></div>@endif
                @if($corrective->source)<div><dt>Source</dt><dd>{{ $corrective->source }}</dd></div>@endif
                @if($corrective->categoryDetectionStage)<div><dt>Detection stage</dt><dd>{{ $corrective->categoryDetectionStage->name }}</dd></div>@endif
                <div><dt>Financial loss</dt><dd>{{ $corrective->financial_loss ?? 'Not recorded' }}</dd></div>
                <div><dt>Potential cost savings</dt><dd>{{ $corrective->potential_cost_savings ?? 'Not recorded' }}</dd></div>
            </dl>
        </section>
        @if($ncrFields)
            <section class="corrective-detail-section corrective-category-details"><h2>Category details</h2>{!! $ncrFields !!}</section>
        @endif
        <div class="corrective-detail-columns">
            <section class="corrective-detail-section">
                <h2>Observation</h2>
                @if($relatedIncident ?? null)
                    <p>Related incident <a href="{{ route('operational.detail', ['module' => 'incident', 'id' => $relatedIncident->id]) }}#corrective-actions">{{ \App\Services\IncidentTitles::forActionRegister($relatedIncident) }}</a></p>
                @elseif($cat === 'Incident Investigation')
                    <p class="text-muted">Incident # {{ $corrective->title }}</p>
                @endif
                <p class="corrective-detail-prose">{{ $detailText($corrective->observation) ?: 'No observation recorded.' }}</p>
            </section>
            <section class="corrective-detail-section">
                <h2>Recommended action</h2>
                <p class="corrective-detail-prose">{{ $detailText($corrective->agreedaction) ?: 'No recommended action recorded.' }}</p>
            </section>
        </div>
        @if($corrective->is_previously_occurred === 'yes')
            <section class="corrective-detail-section">
                <h2>Previous occurrences</h2>
                <p class="mb-2">{{ $corrective->no_of_occurrence ? 'Recorded occurrences: '.$corrective->no_of_occurrence : 'This issue has occurred before.' }}</p>
                @if($corrective->previousNcrReferenceRelation)
                    <a href="{{ route('corrective.detail', $corrective->previous_ncr_reference) }}">
                        {{ $corrective->previousNcrReferenceRelation->issueid }} · {{ $corrective->previousNcrReferenceRelation->title }}
                    </a>
                @elseif($corrective->other_previous_ncr_reference)
                    <p class="mb-0">External reference · {{ $corrective->other_previous_ncr_reference }}</p>
                @endif
            </section>
        @endif
        <section id="record-correction" class="corrective-detail-section" aria-labelledby="corrective-correction-title">
            <h2 id="corrective-correction-title">Correction</h2>
            <p class="corrective-detail-prose">{{ $detailText($corrective->correction) ?: 'No correction recorded.' }}</p>
            <dl class="corrective-detail-facts">
                <div><dt>Correction owner</dt><dd>{{ $correctionOwners ?: 'Unassigned' }}</dd></div>
                <div><dt>Correction department</dt><dd>{{ $dept ?: 'Unassigned' }}</dd></div>
                <div><dt>Correction due date</dt><dd>{{ $detailDate($corrective->correction_target_date) ?: 'Not set' }}</dd></div>
            </dl>
        </section>
        <div id="rootcauseTable">{!! $rootcause !!}</div>
        <section class="corrective-detail-section corrective-detail-support">
            <h2>Investigation and notifications</h2>
            @if($investigationDate = $detailDate($corrective->investigation_date))
                <dl class="corrective-detail-facts">
                    <div><dt>Investigation due date</dt><dd>{{ $investigationDate }}</dd></div>
                </dl>
            @endif
                    @if($corrective->is_moc_required=='yes')
                    <div class="mt-5 px-5 px-adjust">
                        <label class="ml-3">MOC Details</label>
                        <div class="ml-3 mr-5 mt-2 d-block-sp bg-white p-2 correction-block-adjust" style="border-radius: 10px">
                            <div class="d-flex mb-3 d-block-sp">
                                <div class="observation col-md-7 mt-2">
                                    <label><a href="#" class="view-moc-detail" data-toggle="tooltip" title="Click to view details"
                                                data-route="{{ $corrective->moc->id }}">
                                                <span class="status status-blue">{{$corrective->moc->crid}}</span>
                                            </a>

                                    </label><br><br>
                                    <label>Change Description</label>
                                        <p class="text-justify">{{ $corrective->change_description }}</p>

                                </div>
                                <div class="col-md-5 justify-content-center d-block-sp mt-2">
                                    <div>
                                        <label>
                                            @if($corrective->moc->status=="Review Pending")
                                            <span class="badge badge-info" style="font-size:11px;">{{$corrective->moc->status}}</span>
                                            @elseif($corrective->moc->status=="Reviewed")
                                            <span class="badge badge-success" style="font-size:11px;">{{$corrective->moc->status}}</span>
                                            @elseif($corrective->moc->status=="Approved")
                                            <span class="badge badge-primary" style="font-size:11px;">{{$corrective->moc->status}}</span>
                                            @elseif($corrective->moc->status=="Rejected")
                                            <span class="badge badge-danger" style="font-size:11px;"> {{$corrective->moc->status}}</span>
                                            @elseif($corrective->moc->status=="Partially Completed")
                                            <span class="badge badge-warning" style="font-size:11px;"> {{$corrective->moc->status}}</span>
                                            @elseif($corrective->moc->status=="Not Started")
                                            <span class="badge badge-warning" style="font-size:11px;"> {{$corrective->moc->statuss}}</span>
                                            @elseif($corrective->moc->status=="Completed")
                                            <span class="badge badge-info" style="font-size:11px;"> {{$corrective->moc->status}}</span>
                                            @elseif($corrective->moc->status=="Closed")
                                            <span class="badge badge-success" style="font-size:11px;"> {{$corrective->moc->status}}</span>
                                            @else
                                            <span class="badge badge-warning" style="font-size:11px;">{{$corrective->moc->status}}</span>
                                            @endif
                                        </label>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($corrective->is_req_rc_analysis_management_review=="yes")
                    <div class="mt-4 px-5 d-flex mb-4 px-adjust d-block-400 d-block-643">
                        <div class="col-md-7">
                            <label class="ml-1">Investigation Team</label>
                            <div class="d-flex" style="flex-flow: wrap; margin-top: 0rem">
                                @if((isset($investigationTeams) && count($investigationTeams) > 0) || isset($corrective->teamLead))
                                    @if(isset($corrective->teamLead))
                                        <div class="send-notification-item" style="height: 3.5rem; display: flex;">
                                            @if($corrective->teamLead->profile_picture && File::exists(public_path('/storage/profile/'.$corrective->teamLead->profile_picture)))
                                                <img src="{{ asset('/storage/profile/'.$corrective->teamLead->profile_picture) }}">
                                            @else
                                                <img src="{{asset('/images/avatar10.jpg')}}" />
                                            @endif
                                            <div>
                                                <label class="text-white m-0">{{ $corrective->teamLead->name }}</label> @include('shared.people.badges', ['badgeEmployeeId' => $corrective->teamLead->id])
                                                <br><span class="text-white" style="font-size: 10px">Team Lead</span>
                                            </div>
                                        </div>
                                    @endif
                                    @foreach($investigationTeams as $investigationItem)
                                        <div class="send-notification-item">
                                            @if ($investigationItem->user)
                                                @if ($investigationItem->user->profile_picture
                                                    && File::exists(public_path('/storage/profile/'.$investigationItem->user->profile_picture)))
                                                    <img src="{{ asset('/storage/profile/'.$investigationItem->user->profile_picture) }}">
                                                @else
                                                    <img src="{{asset('/images/avatar10.jpg')}}" />
                                                @endif
                                                <label class="text-white m-0">{{ $investigationItem->user->name }}</label> @include('shared.people.badges', ['badgeEmployeeId' => $investigationItem->user->id])
                                            @endif
                                        </div>
                                    @endforeach
                                @else
                                    <label class="text-secondary fw-500 ml-2">No investigation team assigned</label>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-5">
                            <label class="ml-3">Investigation Report</label>
                            <div class="d-flex ml-3" style="flex-flow: wrap">
                                <button type="button" class="btn btn-success btn-sm mr-3"
                                        title="Click to view report"
                                        data-toggle="tooltip"
                                        onclick="showInvestigationReportModal('{{ $corrective->id }}')"
                                        style="font-size: 0.75rem; background: #176044; border-color: #176044; border-radius: 4px; margin-bottom: 1rem;">
                                    View report
                                </button>
                            </div>
                            @if($corrective->team_lead_id==$currentUser || in_array($currentUser,$investigationTeamIds))
                            <div class="d-flex ml-3" style="flex-flow: wrap">
                                <button type="button" class="btn btn-success btn-sm mr-3"
                                        title="Click to add investigation report"
                                        data-toggle="tooltip"
                                        onclick="showInvestigationModal('{{ $corrective->id }}')"
                                        style="font-size: 0.75rem; background: #176044; border-color: #176044; border-radius: 4px; margin-bottom: 1rem;">
                                        Add Investigation Report
                                </button>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif
            <dl class="corrective-detail-facts mt-3">
                <div><dt>Notification recipients</dt><dd>{{ $notificationUsers->pluck('name')->implode(', ') ?: 'No additional recipients' }}</dd></div>
                <div><dt>Email reminders</dt><dd>
                    @forelse($frequency as $interval)
                        <span class="status status-gray">{{ ['Monthly' => 'Every month', 'Weekly' => 'Every week', '2 Days Before' => '2 days before the due date'][$interval] ?? $interval }}</span>
                    @empty
                        No reminders configured
                    @endforelse
                </dd></div>
            </dl>
        </section>
        <section id="record-attachments" class="corrective-detail-section corrective-detail-support" aria-labelledby="corrective-attachments-title">
            <h2 id="corrective-attachments-title">Attachments</h2>
            <div id="attachmentSection">{!! $attachments !!}</div>
        </section>
        <section id="record-closure" class="corrective-detail-section" aria-labelledby="corrective-review-title">
            <h2 id="corrective-review-title">Workflow and review</h2>
            <dl class="corrective-detail-facts">
                @foreach([
                    ['Raised by', $postedBy, $corrective->created_at ?: $corrective->postdate],
                    ['Entry reviewed by', $corrective->approvedByCorrective, $corrective->entry_reviewed_by_date],
                    ['Action reviewed by', $corrective->actionReviewedByCorrective, $corrective->action_reviewed_at],
                    ['Closed by', $corrective->closedByCorrective, $corrective->closed],
                ] as [$event, $person, $date])
                    <div><dt>{{ $event }}</dt><dd>{{ optional($person)->name ?: 'Not recorded' }}
                        @if($date)<small>{{ \App\Helpers\SafetyDisplay::auditTimestamp($date) }}</small>@endif
                    </dd></div>
                @endforeach
            </dl>
            @php
                $reviewRemarks = collect([
                    'Entry review remarks' => $corrective->disapproval_reason,
                    'Action review remarks' => $corrective->action_remarks,
                    'Closure review remarks' => $corrective->remarks,
                    'Verification remarks' => $corrective->verification_remarks,
                ])->map($detailText)->filter();
            @endphp
            @if($reviewRemarks->isNotEmpty())
                <div class="corrective-detail-columns corrective-review-remarks">
                    @foreach($reviewRemarks as $label => $remark)
                        <div><h3>{{ $label }}</h3><p class="corrective-detail-prose">{{ $remark }}</p></div>
                    @endforeach
                </div>
            @endif
        </section>
        <div class="corrective-area"></div>
        <div id="view-detail"></div>
    </div>
    <!-- END Page Content -->
    <script>
        const recordId = "{{$corrective->id}}";
    </script>
    <script src="{{versionedCache('js/corrective_detail.js')}}"></script>
@include('user.record-workflow.closure-history', ['historyModule' => 'corrective', 'historyRecord' => $corrective])
@endsection
