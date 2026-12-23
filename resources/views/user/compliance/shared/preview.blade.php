@php
 $previewWorkspace=app(\App\Services\ComplianceWorkspace::class);
 $previewReference=\App\Services\ComplianceWorkspace::legalReference($compliance);
@endphp
<section class="rq-section compliance-preview-overview"><h3>{{ $compliance->regulation?:'Legal requirement' }}</h3><dl class="rq-facts compliance-preview-facts">
@foreach(['Legal ID'=>$previewReference,'Status'=>$previewWorkspace->label($compliance->comp_status),'Department'=>$compliance->dep->departmentname??null,'Regulatory authority'=>$compliance->regulatory->name??$compliance->authority,'Legal document'=>$compliance->legalDocuments->name??$compliance->issue,'Version / year / date'=>$compliance->version,'Evaluation frequency'=>$compliance->frequency] as $label=>$value)<div><dt>{{ $label }}</dt><dd>@if($label === 'Status')@include('shared.tables.workflow-status', ['workflowStatus' => $value])@else{{ $value?:'Not recorded' }}@endif</dd></div>@endforeach

</dl></section>
<section class="rq-section compliance-preview-requirement"><h3>Requirement</h3>@include('user.compliance.shared.requirement-text',['requirementText'=>$compliance->requirement])@if($compliance->reason)<h3>Recorded feedback</h3><p class="rq-prose">{{ $compliance->reason }}</p>@endif</section>
<section class="rq-section"><h3>People &amp; responsibilities</h3><dl class="rq-facts">
@foreach(['Responsible person'=>$compliance->responsible,'Record owner'=>$compliance->postedByCompliance,'Legal coordinator'=>$compliance->legalCoordinator] as $label=>$person)<div><dt>{{ $label }}</dt><dd>@include('user.compliance.shared.person',['person'=>$person])</dd></div>@endforeach
</dl></section>
<section class="rq-section"><h3>Visibility &amp; evidence</h3><h3>Visible to</h3><p class="rq-prose">{{ collect($visibleToList)->pluck('name')->implode(', ')?:'No named visibility recipients recorded' }}</p><h3>Attachments</h3>
<ul class="compliance-preview-files">@if($compliance->file&&$compliance->file!=='NULL')@foreach(array_filter(array_map('trim',explode(',',$compliance->file))) as $file)<li><a href="{{ asset('storage/compliance_files/'.rawurlencode($file)) }}" target="_blank" rel="noopener">{{ $file }}</a></li>@endforeach @else<li>No attachments recorded</li>@endif</ul>
</section>
<section class="rq-section"><h3>Linked licences &amp; permits</h3><div class="compliance-detail-table-scroll"><table class="table"><thead><tr><th>Licence / permit</th><th>Number</th><th>Expiry date</th><th>Status</th></tr></thead><tbody>@forelse($compliance->licensePermits as $licence)<tr><td>{{ $licence->name }}</td><td>{{ $licence->licensenumber }}</td><td>{{ \App\Services\AuditPresentation::date($licence->expirydate) }}</td><td>{{ $licence->status }}</td></tr>@empty<tr><td colspan="4">No linked licences or permits recorded.</td></tr>@endforelse</tbody></table></div></section>
<section class="rq-section"><h3>Periodic evaluation history</h3>@forelse($histories as $history)<p class="rq-prose">{{ \App\Services\AuditPresentation::date($history->periodic_evaluation_at,true) }} · {{ $previewWorkspace->label($history->new_status) }} · {{ $history->periodicEvaluationBy->name??$history->periodic_evaluation_by??'Not recorded' }}</p>@empty<p class="rq-prose">No periodic evaluations recorded.</p>@endforelse</section>

@include('user.record-workflow.record-actions', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->compliance($compliance, Auth::user())])
