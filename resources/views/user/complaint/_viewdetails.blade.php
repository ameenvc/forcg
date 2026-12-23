@php
    $customer = DB::table('customer')->where('id', $value->customer)->first();
    $complaintTemplateSectionFields = \App\Helpers\Complaint\ComplaintFormConfigurationHelper::savedFields($value->complaint_template_section_field_rules);
    $previewText = static function ($value) {
        $text = preg_replace('~<br\s*/?>|</(?:p|div|li)>~i', "\n", (string) $value);
        return trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    };
    $detailUrl = route('complaint.detail', $value->id);
    $correction = $previewText($value->correction);
    $actions = DB::table('complaint_root_cause_corrective_action_details')->where('complaint_id', $value->id)->get()
        ->map(static function ($item) use ($previewText) {
            $date = !empty($item->target_date) ? strtotime($item->target_date) : false;
            return [
                'action' => $previewText($item->corrective_action),
                'cause' => $previewText($item->root_cause),
                'due' => $date === false ? null : date('d M Y', $date),
            ];
        })->filter(static function ($item) { return $item['action'] !== '' || $item['cause'] !== ''; });
    $attachmentDirectory = 'storage/complaint/';
    $files = collect($docs)->pluck('files')->concat(collect($issuedocs)->pluck('issue_file'))
        ->concat(collect($actiondocs)->pluck('action_file'))->filter(static function ($file) {
            return $file && strcasecmp($file, 'NULL') !== 0;
        })->unique();
    $history = [
        ['Added by', optional($value->raisedByPerson)->name, $value->created_at],
        ['Entry reviewed by', $value->approved_by ? DB::table('users')->where('employeeid', $value->approved_by)->value('name') : null, $value->approved_at],
        ['Action reviewed by', optional($value->reviewedBy)->name, $value->reviewedat],
        ['Closed by', optional($value->closedBy)->name, $value->closed_at],
    ];
@endphp
<div id="viewModal{{$value->id}}" class="modal fade risk-quick-view record-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="record-preview-complaint-{{ $value->id }}" >
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="risk-detail-eyebrow">Customer complaint details · {{ $value->trackno }}</span>
                    <h2 class="modal-title" id="record-preview-complaint-{{ $value->id }}">{{ $value->title ?: 'Customer complaint' }}</h2>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close preview">&times;</button>
            </div>
            <div class="modal-body rq-body">
                <section class="rq-section">
                    <h3>Assessment &amp; context</h3>
                    <div class="rq-assessment record-quick-assessment">
                        <div><span>Process stage</span><strong>
                            @if($value->status=='Under Review')
                            <span class="status status-gray">{{$value->status}}</span>
                            @elseif($value->status=='Actions Proposed')
                            <span class="status status-blue">{{$value->status}}</span>
                            @elseif($value->status=='Action Reviewed, OK')
                            <span class="status status-success">Action Approved</span>
                            @elseif($value->status=='Action Reviewed, Not OK')
                            <span class="status status-red">Action Rejected</span>
                            @elseif($value->status=='Need More Action')
                            <span class="status status-warning">{{$value->status}}</span>
                            @elseif($value->status=='Actions Completed')
                            <span class="status status-blue">{{$value->status}}</span>
                            @elseif($value->status=='Approved')
                            <span class="status status-amethyst-light">{{$value->status}}</span>
                            @elseif($value->status=='Rejected')
                            <span class="status status-red">{{$value->status}}</span>
                            <span style="display: none;">{{ 'e_'.$value->status . "_f" }}</span>
                            @elseif($value->status == 'Correction Proposed- RC Awaiting' || $value->status == 'Actions Proposed- Review Awaiting' || $value->status == 'RC Updated- Correction Awaiting')
                            <span class="status status-blue">{{$value->status}}</span>
                            @elseif($value->status == 'Closed')
                                <span class="status status-success">Closed</span>
                            @else
                                    <span class="status status-gray">{{ $value->status ?: 'Not recorded' }}</span>
                                @endif
                        </strong></div>
                        <div><span>Date received</span><strong>{{ $value->crdate ? date('d M Y', strtotime($value->crdate)) : 'Not recorded' }}</strong></div>
                    </div>
                    <dl class="rq-facts rq-two">
                        @if(!empty($projectComplaint))
                            <div><dt>Complaint category</dt><dd>{{ $projectComplaint->category_name }}</dd></div>
                        @endif
                        <div><dt>Complaint channel</dt><dd>{{ $value->mode_of_complaint ?: 'Not recorded' }}</dd></div>
                        @if(!$value->complaint_template_id || !empty(($complaintTemplateSectionFields['customer']['enable_field'] ?? false)))
                            <div><dt>Customer</dt><dd>{{ optional($customer)->customer ?: ($value->customer ?: 'Not recorded') }}</dd></div>
                        @endif
                    </dl>
                </section>
                <div class="rq-columns">
                    <section class="rq-section"><h3>Complaint description</h3><p class="rq-prose">{{ $previewText($value->complaint) ?: 'Not recorded' }}</p></section>
                    <section class="rq-section"><h3>Recommended action</h3><p class="rq-prose">{{ $previewText($value->action) ?: 'Not recorded' }}</p></section>
                </div>
                <section class="rq-section">
                    <h3>Accountability</h3>
                    <dl class="rq-facts rq-two">
                        <div><dt>Responsible person</dt><dd>{{ optional($value->responsiblePerson)->name ?: 'Not assigned' }}</dd></div>
                        <div><dt>Department</dt><dd>{{ optional($value->department)->departmentname ?: 'Not recorded' }}</dd></div>
                    </dl>
                </section>
                @include('user.record-workflow.quick-view-follow-up')
            </div>
            <div class="modal-footer rq-footer">
                @include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->complaint($value, Auth::user()), 'workflowActionClass' => 'btn rq-button btn-outline-primary'])
                <button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>
                <a class="btn rq-button rq-primary" href="{{ $detailUrl }}">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</div>
