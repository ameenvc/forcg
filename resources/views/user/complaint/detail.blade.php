@extends('layouts.multiselect')

@section('record-workflow-module', 'complaint')
@section('record-workflow-title', \Illuminate\Support\Str::limit($complaint->title ?? '', 110) ?: 'Customer complaint')
@section('record-workflow-record', 'true')
@section('content')
<link rel="stylesheet" href="{{ asset('css/risk-tables.css') }}?v={{ filemtime(public_path('css/risk-tables.css')) }}">
<!-- Page Content -->
    @include('user.record-workflow.record-actions', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->complaint($complaint, Auth::user())])
@include('user.record-workflow.detail-links', ['detailLinks' => ['record-overview' => 'Overview', 'record-customer' => 'Customer details', 'record-products' => 'Products', 'record-correction' => 'Correction', 'record-root-cause' => 'Root cause', 'record-corrective-actions' => 'Corrective actions', 'record-investigation' => 'Investigation', 'record-attachments' => 'Attachments', 'record-closure' => 'Closure review', 'record-history' => 'Closure evidence']])
<div class="content px-0 complaint-detail-workspace" style="-webkit-print-color-adjust: exact">
    <div class="content px-0" style="-webkit-print-color-adjust: exact">
        <div class="alert alert-success w-100 d-none mt-2" id="success_action" style="font-size:13px;"></div>
    <ul class="alert alert-danger w-100 d-none mt-2" id="error_action" style="font-size:13px;">
        Internal server error, we are trying to fix them soon
    </ul>
    <div class="alert alert-success d-none w-100 mt-2" id="success_issue" style="font-size:12px;"></div>
    <ul class="alert alert-danger d-none w-100 mt-2" id="error_issue" style="font-size:12px;">
        Internal server error, we are trying to fix them soon
    </ul>
    <div class="alert alert-success d-none w-100 mt-2" id="success_complaint" style="font-size:12px;"></div>
    <ul class="alert alert-danger d-none w-100 mt-2" id="error_complaint" style="font-size:12px;">
        Internal server error, we are trying to fix them soon
    </ul>
    <!-- Horizontal -->
    <div class="block block-rounded record-detail-card">

        <section id="record-overview" class="corrective-detail-section" aria-labelledby="complaint-overview-title">
            <div class="corrective-detail-toolbar">
                <a href="{{ url('user/complaintmgmt') }}" class="btn btn-outline-primary risk-header-button">
                    <i class="fa fa-arrow-left mr-1" aria-hidden="true"></i> Complaint register
                </a>
                <div class="corrective-detail-tool-actions">
                    <button type="button" class="btn btn-outline-primary risk-header-button" onclick="window.print()">
                        <i class="fa fa-print mr-1" aria-hidden="true"></i> Print
                    </button>
                    <a class="btn btn-outline-primary risk-header-button" href="{{ route('complaint.exportPdf', $complaint->id) }}">
                        <i class="fa fa-download mr-1" aria-hidden="true"></i> Export PDF
                    </a>
                </div>
            </div>
            <h2 id="complaint-overview-title">Overview</h2>
            @php
                $activeComplaintTemplateId = $complaint->complaint_template_id;
                $complaintTemplateSectionFields = \App\Helpers\Complaint\ComplaintFormConfigurationHelper::savedFields($complaint->complaint_template_section_field_rules);
                $detailDate = static function ($value) {
                    $timestamp = $value ? strtotime($value) : false;
                    return $timestamp === false ? 'Not set' : date('d-M-Y', $timestamp);
                };
                $stage = $complaint->status;
                $stageLabel = ['Action Reviewed, OK' => 'Approved', 'Action Reviewed, Not OK' => 'Rejected'][$stage] ?? \App\Helpers\CorrectiveStageLabel::for($stage);
                $stageTone = [
                    'Under Review' => 'warning', 'Need More Action' => 'warning',
                    'Approved' => 'success', 'Action Reviewed, OK' => 'success', 'Closed' => 'success',
                    'Rejected' => 'red', 'Action Reviewed, Not OK' => 'red',
                ][$stage] ?? 'blue';
                        $overviewFields = [];
                        $field = [
                            'title' => 'Complaint ID',
                            'value' => $complaint->trackno,
                            'image_path' => 'images/icons/trackingno.png'
                        ];
                        array_push($overviewFields, $field);
                        if (isset($complaint->sale_order_no) && $complaint->sale_order_no) {
                            $field = [
                                'title' => $activeComplaintTemplateId == 1 ?  ($complaintTemplateSectionFields['saleorder']['field_display_label'] ?? 'Sales order') : 'Sale Order Number',
                                'value' => $complaint->sale_order_no,
                                'image_path' => 'images/icons/saleordernumbermintgreen.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                        if (isset($complaint->delivery_no) && $complaint->delivery_no) {
                            $field = [
                                'title' => $activeComplaintTemplateId == 1 ?  ($complaintTemplateSectionFields['deliveryno']['field_display_label'] ?? 'Delivery number') : 'Delivery Number',
                                'value' => $complaint->delivery_no,
                                'image_path' => 'images/icons/deliveryno.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                        if (isset($complaint->delivery_date) && $complaint->delivery_date) {
                            $field = [
                                'title' => $activeComplaintTemplateId == 1 ?  ($complaintTemplateSectionFields['deliverydate']['field_display_label'] ?? 'Delivery date') : 'Delivery Date',
                                'value' => $complaint->delivery_date,
                                'image_path' => 'images/icons/deliverydate2.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                        if (isset($complaint->job_order_no) && $complaint->job_order_no) {
                            $field = [
                                'title' => ($complaintTemplateSectionFields['job_order_no']['field_display_label'] ?? 'Job order number'),
                                'value' => $complaint->job_order_no,
                                'image_path' => 'images/icons/jobordernumber.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                        if (isset($complaint->product_serial_no) && $complaint->product_serial_no) {
                            $field = [
                                'title' => ($complaintTemplateSectionFields['product_serial_no']['field_display_label'] ?? 'Product serial number'),
                                'value' => $complaint->product_serial_no,
                                'image_path' => 'images/icons/productserialnumber.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                        if (isset($complaint->project_name) && $complaint->project_name) {
                            $field = [
                                'title' => ($complaintTemplateSectionFields['project_name']['field_display_label'] ?? 'Project name'),
                                'value' => $complaint->project_name,
                                'image_path' => 'images/icons/projectname2.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                        if (isset($complaint->warranty_coverage) && $complaint->warranty_coverage) {
                            if ($complaint->warranty_coverage == 'Under Warranty') {
                                $image_path = 'images/icons/underwarranty.png';
                            } else {
                                $image_path = 'images/icons/outofwarranty2.png';
                            }
                            $field = [
                                'title' => 'Warranty Coverage',
                                'value' => $complaint->warranty_coverage,
                                'image_path' => $image_path
                            ];
                            array_push($overviewFields, $field);
                        }
                        if ($plant) {
                            $field = [
                                'title' => 'Plant',
                                'value' => $plant->plant_name,
                                'image_path' => 'images/icons/planticon2.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                        if ($activeComplaintTemplateId == 2 && isset($projectComplaint)) {
                            $field = [
                                'title' => 'Complaint Category',
                                'value' => $projectComplaint->category_name,
                                'image_path' => 'images/icons/category.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                        if (isset($complaint->vendor_id) && $complaint->vendor_id && $vendor) {
                            $field = [
                                'title' => 'Vendor',
                                'value' => $vendor->vendor_name,
                                'image_path' => 'images/icons/vendororange.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                        $field = [
                            'title' => 'Department',
                            'value' => optional($department)->departmentname,
                            'image_path' => 'images/icons/departmentbrown.png'
                        ];
                        array_push($overviewFields, $field);
                        if ($division) {
                            $field = [
                                'title' => 'Division',
                                'value' => $division->name,
                                'image_path' => 'images/icons/subdivisionbrown.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                        if ($area) {
                            $field = [
                                'title' => 'Sub-Division',
                                'value' => $area->name,
                                'image_path' => 'images/icons/subdivisionbrown.png'
                            ];
                            array_push($overviewFields, $field);
                        }
                    @endphp
            <dl class="corrective-detail-facts">
                <div><dt>Process stage</dt><dd><span class="status status-{{ $stageTone }}">{{ $stageLabel ?: 'Not recorded' }}</span></dd></div>
                @foreach($overviewFields as $overviewField)
                    <div><dt>{{ $overviewField['title'] }}</dt><dd>{{ $overviewField['value'] ?? 'Not recorded' }}</dd></div>
                @endforeach
                @if($complaint->type)<div><dt>Type</dt><dd>@include('shared.record-rating', ['rating' => $complaint->type])</dd></div>@endif
                <div><dt>Correction due date</dt><dd>{{ $detailDate($complaint->tardate) }}</dd></div>
                @if($complaint->investigation_date)<div><dt>Investigation due date</dt><dd>{{ $detailDate($complaint->investigation_date) }}</dd></div>@endif
            </dl>
        </section>
        <div class="complaint-detail-content">
            <div class="corrective-detail-columns">
                <section class="corrective-detail-section">
                    <h2>Complaint description</h2>
                    <dl class="corrective-detail-facts mb-3">
                        <div><dt>Received on</dt><dd>{{ $complaint->crdate ? $detailDate($complaint->crdate) : 'Not recorded' }}</dd></div>
                        <div><dt>Received by</dt><dd>{{ optional($complaint->recievedByPerson)->emp_name ?: 'Not recorded' }}</dd></div>
                        <div><dt>Complaint channel</dt><dd>{{ $complaint->mode_of_complaint ? ucfirst($complaint->mode_of_complaint) : 'Not recorded' }}</dd></div>
                    </dl>
                    @if($complaint->complaint)<div class="rich-text complaint-detail-rich">{!! $complaint->complaint !!}</div>
                    @else<p class="text-muted mb-0">No description recorded.</p>@endif
                    @if($activeComplaintTemplateId == 2 && !empty(($complaintTemplateSectionFields['job_history']['enable_field'] ?? false)))
                        <h3 class="mt-3">{{ $complaintTemplateSectionFields['job_history']['field_display_label'] ?? 'Job history' }}</h3>
                        <div class="rich-text complaint-detail-rich">{!! $complaint->job_history ?: 'Not recorded' !!}</div>
                    @endif
                </section>
                <section id="record-customer" class="corrective-detail-section">
                    <h2>Customer details</h2>
                    <dl class="corrective-detail-facts">
                        <div><dt>Customer</dt><dd>{{ $customer->customer ?? ($complaint->customer ?: 'Not recorded') }}</dd></div>
                        <div><dt>Email</dt><dd>{{ $complaint->customer_email ?: 'Not recorded' }}</dd></div>
                        <div><dt>Phone</dt><dd>{{ $phonenumber ? '+'.$countryPhoneCode.'-'.$phonenumber : 'Not recorded' }}</dd></div>
                        <div><dt>Address</dt><dd>{{ implode(', ', array_filter([$customeraddress, $stateName, $countryName])) ?: 'Not recorded' }}</dd></div>
                        @if(count($productNames))<div><dt>Products and services</dt><dd>{{ collect($productNames)->implode(', ') }}</dd></div>@endif
                    </dl>
                    @if($complaint->previously_occured_complaint === 'yes')
                        <h3 class="mt-3">Previous occurrences</h3>
                        <p>{{ $complaint->no_of_occurrence ? 'Recorded occurrences: '.$complaint->no_of_occurrence : 'This complaint has occurred before.' }}</p>
                        @if($complaint->previousComplaintRef)
                            <a href="{{ route('complaint.detail', $complaint->previous_complaint_reference) }}">
                                {{ $complaint->previousComplaintRef->trackno }} · {{ $complaint->previousComplaintRef->title }}
                                @if($complaint->previousComplaintRef->deleted_at) (deleted complaint) @endif
                            </a>
                        @elseif($complaint->external_reference)
                            <p class="mb-0">External reference · {{ $complaint->external_reference }}</p>
                        @elseif($complaint->previous_complaint_reference)
                            <p class="mb-0">Previous reference · {{ $complaint->previous_complaint_reference }}</p>
                        @endif
                    @endif
                </section>
            </div>
            <div>
                <section class="corrective-detail-section">
                    <h2>Recommended action</h2>
                    @if($complaint->action)<div class="rich-text complaint-detail-rich">{!! $complaint->action !!}</div>
                    @else<p class="text-muted mb-0">No recommended action recorded.</p>@endif
                </section>
                <section class="corrective-detail-section">
                    <h2>Financial impact</h2>
                    <dl class="corrective-detail-facts">
                        <div><dt>Financial loss</dt><dd>{{ $complaint->financial_loss ?? 'Not recorded' }}</dd></div>
                        <div><dt>Potential cost savings</dt><dd>{{ $complaint->potential_cost_savings ?? 'Not recorded' }}</dd></div>
                    </dl>
                </section>
            </div>
            @include('user.complaint._detail-products')
                <section id="record-correction" class="corrective-detail-section">
                    <h2>Correction</h2>
                    <p class="corrective-detail-prose">{{ $complaint->correction ?: 'No correction recorded.' }}</p>
                    <dl class="corrective-detail-facts">
                        <div><dt>Responsible person</dt><dd>{{ optional($complaint->responsiblePerson)->name ?: 'Unassigned' }}</dd></div>
                        <div><dt>Department</dt><dd>{{ optional($department)->departmentname ?: 'Unassigned' }}</dd></div>
                        <div><dt>Target date</dt><dd>{{ $detailDate($complaint->tardate) }}</dd></div>
                    </dl>
                </section>
                <section id="record-root-cause" class="corrective-detail-section">
                    <h2>Root cause</h2>
                    @forelse($complaintActions->filter(static function ($action) { return trim((string) $action->root_cause) !== ''; }) as $index => $action)
                        <p class="corrective-detail-prose"><span class="corrective-step-number">{{ $index + 1 }}</span>{{ $action->root_cause }}</p>
                    @empty
                        <p class="text-muted mb-0">No root cause identified.</p>
                    @endforelse
                </section>
                <section id="record-corrective-actions" class="corrective-detail-section">
                    <h2>Corrective actions</h2>
                    @forelse($complaintActions->filter(static function ($action) { return trim((string) $action->corrective_action) !== ''; }) as $index => $action)
                        <article class="corrective-detail-action">
                            <h3>Action {{ $index + 1 }}</h3>
                            <p class="corrective-detail-prose">{{ $action->corrective_action }}</p>
                            <dl class="corrective-detail-facts">
                                <div><dt>Responsible person</dt><dd>{{ $complaintActionOwners->get($action->responsibility) ?: 'Unassigned' }}</dd></div>
                                <div><dt>Department</dt><dd>{{ $complaintActionDepartments->get($action->department) ?: 'Unassigned' }}</dd></div>
                                <div><dt>Target date</dt><dd>{{ $detailDate($action->target_date) }}</dd></div>
                            </dl>
                        </article>
                    @empty
                        <p class="text-muted mb-0">No corrective actions recorded.</p>
                    @endforelse
                </section>
                <div class="mt-4 px-3 d-flex mb-4 px-adjust d-block-400 d-block-643">
                    <section id="record-investigation" class="corrective-detail-section">
                    <div class="corrective-detail-toolbar">
                        <h2 class="mb-0">Investigation</h2>
                        <button type="button" class="btn btn-outline-primary risk-header-button" data-toggle="modal" data-target="#viewReportModal">
                            <i class="fa fa-file-alt mr-1" aria-hidden="true"></i> View report
                        </button>
                    </div>
                    <dl class="corrective-detail-facts">
                        <div><dt>Investigation lead</dt><dd>{{ optional($complaint->teamLead)->name ?: 'Unassigned' }}</dd></div>
                        <div><dt>Investigation team</dt><dd>{{ $investigationTeams->pluck('user.name')->filter()->implode(', ') ?: 'Unassigned' }}</dd></div>
                        <div><dt>Due date</dt><dd>{{ $detailDate($complaint->investigation_date) }}</dd></div>
                    </dl>
                </section>
                <section id="record-attachments" class="corrective-detail-section">
                    <h2>Attachments</h2>
                    @php
                        $canDeleteFiles = Auth::user() && (Gate::allows('delete-complaint') || Gate::allows('delete-all')
                            || in_array(Auth::user()->email, $issue_reviewers) || $complaint->addedby == Auth::user()->employeeid);
                    @endphp
                    <div class="corrective-detail-facts">
                        @foreach([
                            ['Complaint files', $complaintdocs, 'files', 'sno', 'deleteComplaintFile'],
                            ['Issue files', $issuedocs, 'issue_file', 'id', 'deleteIssueFile'],
                            ['Action files', $actiondocs, 'action_file', 'id', 'deleteActionFile'],
                        ] as [$title, $files, $filenameField, $idField, $deleteFunction])
                            <div>
                                <h3>{{ $title }}</h3>
                                @forelse($files as $file)
                                    @php
                                        $filename = $file->$filenameField;
                                    @endphp
                                    <div class="corrective-attachment-line">
                                        @if(File::exists(public_path('storage/complaint/'.$filename)))
                                            <a href="{{ asset('storage/complaint/'.rawurlencode($filename)) }}" download="{{ $filename }}">
                                                <i class="fa fa-download mr-1" aria-hidden="true"></i>{{ $filename }}
                                            </a>
                                        @else
                                            <span>{{ $filename }} <small class="text-muted">File unavailable</small></span>
                                        @endif
                                        @if($canDeleteFiles)
                                            <button type="button" class="btn btn-outline-danger btn-sm" data-file-id="{{ $file->$idField }}"
                                                data-filename="{{ $filename }}" onclick="{{ $deleteFunction }}(this.dataset.fileId, this.dataset.filename)"
                                                aria-label="Delete {{ $filename }}"><i class="fa fa-trash" aria-hidden="true"></i></button>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-muted mb-0">No files attached.</p>
                                @endforelse
                            </div>
                        @endforeach
                    </div>
                </section>
                <section class="corrective-detail-section">
                    <h2>Notifications</h2>
                    <dl class="corrective-detail-facts">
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
                <section id="record-closure" class="corrective-detail-section">
                    <h2>Workflow and review</h2>
                    <dl class="corrective-detail-facts">
                        @foreach([
                            ['Raised by', $postedBy, $complaint->created_at, 'Not recorded'],
                            ['Entry reviewed by', $approvedBy, $complaint->approved_at, 'Pending entry review'],
                            ['Action reviewed by', $reviewedBy, $complaint->reviewedat, 'Pending action review'],
                            ['Closed by', $closedBy, $complaint->closed_at, 'Pending closure'],
                        ] as [$event, $actor, $date, $fallback])
                            <div><dt>{{ $event }}</dt><dd>{{ optional($actor)->name ?: $fallback }}
                                @if($date)<small>{{ \App\Helpers\SafetyDisplay::auditTimestamp($date) }}</small>@endif
                            </dd></div>
                        @endforeach
                    </dl>
                    @php
                        $remarks = array_filter([
                            'Entry review remarks' => $complaint->reason,
                            'Action review remarks' => $complaint->remarks,
                            'Closure review remarks' => $complaint->needaction,
                            'Issue authenticity' => $complaint->issue_authenticity,
                            ($complaintTemplateSectionFields['source_of_issue']['field_display_label'] ?? 'Source of issue') => $complaint->source_of_issue,
                        ]);
                    @endphp
                    @if($remarks)
                        <div class="corrective-detail-columns corrective-review-remarks">
                            @foreach($remarks as $label => $remark)
                                <div><h3>{{ $label }}</h3><p class="corrective-detail-prose">{{ $remark }}</p></div>
                            @endforeach
                        </div>
                    @endif
                </section>
        </div>
    </div>
    </div>
</div>
@php
    $reportFactors = [
        'human' => 'Human', 'technical' => 'Technical', 'organizational' => 'Organizational',
        'material' => 'Material', 'machine' => 'Machine', 'design' => 'Design',
        'method' => 'Method', 'envi_aspects' => 'Environmental aspects', 'others' => 'Others',
    ];
    $reportExternalFactors = [
        'market_conditions' => 'Market conditions', 'regulatory_changes' => 'Regulatory changes',
        'external_events' => 'External events', 'others' => 'Others',
    ];
    $reportList = static function ($codes, array $labels) {
        return collect(explode(',', (string) $codes))->map(static function ($code) use ($labels) {
            $code = trim($code);
            return $labels[$code] ?? $code;
        })->filter()->implode(', ');
    };
    $reportAnswer = static function ($answer) {
        return $answer ? ((string) $answer === '1' ? 'Yes' : 'No') : 'Not recorded';
    };
    $report = [
        ['Occurrence pattern', $complaint->occurrence ? ($complaint->occurrence === 'one_time' ? 'One time' : 'Regularly') : null, null],
        ['Processes or systems involved', $complaint->system_related_problems, null],
        ['Recent changes or modifications', $reportAnswer($complaint->recent_changes), null],
        ['Established procedures followed', $reportAnswer($complaint->follow_procedures), null],
        ['Contributing factors', $reportList($complaint->contributing_factors, $reportFactors), $complaint->contributing_factors_details],
        ['External factors', $reportList($complaint->external_factors, $reportExternalFactors), $complaint->external_factors_details],
        ['Issue foreseeable', $reportAnswer($complaint->issue_foreseeable), $complaint->prevent_reason],
    ];
@endphp
<div id="viewReportModal" class="modal fade risk-quick-view complaint-investigation-modal" aria-labelledby="viewReportModalLabel" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div><span class="risk-detail-eyebrow">{{ $complaint->trackno }}</span><h2 id="viewReportModalLabel" class="modal-title">Investigation report</h2></div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close investigation report">&times;</button>
            </div>
            <div class="modal-body rq-body">
                <section class="rq-section">
                    <h3>Findings</h3>
                    <dl class="corrective-detail-facts complaint-report-facts">
                        @foreach($report as [$label, $answer, $detail])
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>{{ $answer ?: 'Not recorded' }}
                                    @if($detail)<p class="corrective-detail-prose mt-2">{{ $detail }}</p>@endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>
            <div class="modal-footer rq-footer">
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<script>
    const recordId = "{{$complaint->id}}";
    function deleteIssueFile(fileid,filename) {
        $.ajax({
            url : window.location.protocol + "//" + window.location.host +`/user/complaint/${recordId}/delete-issue`,
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data : {
                fileid : fileid,
            },
            success: function (data) {
                $('#error_issue').addClass('d-none');
                $("#success_issue")
                    .stop(true, true)
                    .text(`Issue file name: ${filename} has been removed successfully!`)
                    .removeClass('d-none')
                    .fadeIn('slow')
                    .delay(2000)
                    .fadeOut('slow', function() {
                        $(this).addClass('d-none').text('');
                    });
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
            },
            error: function (response) {
                $('#error_issue').stop(true, true).removeClass('d-none');
            }
        });
    }
    function deleteActionFile(fileid,filename) {
        $.ajax({
            url : window.location.protocol + "//" + window.location.host +`/user/complaint/${recordId}/delete-action`,
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data : {
                fileid : fileid,
            },
            success: function (data) {
                $('#error_action').addClass('d-none');
                $("#success_action")
                    .stop(true, true)
                    .text(`Issue file name: ${filename} has been removed successfully!`)
                    .removeClass('d-none')
                    .fadeIn('slow')
                    .delay(2000)
                    .fadeOut('slow', function() {
                        $(this).addClass('d-none').text('');
                    });
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
            },
            error: function (error) {
                $('#error_action').stop(true, true).removeClass('d-none');
            }
        });
    }
    function deleteComplaintFile(fileid,filename) {
        $.ajax({
            url : window.location.protocol + "//" + window.location.host +`/user/complaint/${recordId}/delete-complaint`,
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data : {
                fileid : fileid,
            },
            success: function (data) {
                $('#error_complaint').addClass('d-none');
                $("#success_complaint")
                    .stop(true, true)
                    .text(`Complaint file name: ${filename} has been removed successfully!`)
                    .removeClass('d-none')
                    .fadeIn('slow')
                    .delay(2000)
                    .fadeOut('slow', function() {
                        $(this).addClass('d-none').text('');
                    });
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
            },
            error: function (error) {
                $('#error_complaint').stop(true, true).removeClass('d-none');
            }
        });
    }
</script>
@include('user.record-workflow.closure-history', ['historyModule' => 'complaint', 'historyRecord' => $complaint])
@endsection
