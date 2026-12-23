@extends('layouts.multiselect')
@section('content')
@php
 $legalReference=\App\Services\ComplianceWorkspace::legalReference($compliance);
 $workspace=app(\App\Services\ComplianceWorkspace::class);$status=$workspace->label($compliance->comp_status);
 $draft=$status==='Draft under review';$needsCorrection=in_array($compliance->comp_status,['Not Complied','Partially Complied']);
 $coordinator=$compliance->legalCoordinator && Auth::user()->email===$compliance->legalCoordinator->email;
 $dates=function($value){try{return $value?\Carbon\Carbon::parse($value)->format('d M Y H:i'):'Not recorded';}catch(\Throwable $e){return 'Not recorded';}};
@endphp
<div class="content risk-module-page compliance-workspace compliance-detail-page" data-compliance-page="legal" data-compliance-record="{{ $compliance->Cid }}">
@include('user.compliance.shared.header',['complianceTab'=>'legal','complianceTitle'=>$legalReference.' · Legal requirement','complianceSubtitle'=>$compliance->regulation,'complianceDetail'=>true])
<section class="compliance-next-step"><h2>Next step</h2><p>@if($draft)The assigned coordinator needs to review the entry and complete its compliance evaluation.@elseif($needsCorrection)Address the recorded gaps. The record owner can resubmit the requirement for review.@elseif($compliance->comp_status==='Periodic Evaluation On Due')The periodic compliance evaluation is due. Review current evidence and record the outcome.@elseKeep supporting evidence current and follow the recorded evaluation frequency.@endif</p>
<div class="compliance-detail-actions">
@include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->compliance($compliance, Auth::user()), 'workflowActionClass' => 'btn compliance-primary'])
@if($coordinator)<a class="btn compliance-secondary" href="{{ route('user.compliance.change_responsibility',['id'=>$compliance->Cid]) }}">@include('user.audit.shared.icon',['auditIcon'=>'users']) Change responsibility</a>@endif
</div></section>
<div class="compliance-detail-grid">
<section class="compliance-detail-card"><h2>@include('user.audit.shared.icon',['auditIcon'=>'file']) Requirement overview</h2><dl class="compliance-facts">
@foreach(['Legal ID'=>$legalReference,'Regulatory authority'=>$compliance->regulatory->name??null,'Legal document'=>$compliance->legalDocuments->name??null,'Version / year / date'=>$compliance->version,'Act or regulation'=>$compliance->regulation,'Department'=>$compliance->dep->departmentname??null,'Current status'=>$status,'Evaluation frequency'=>$compliance->frequency] as $label=>$value)<div><dt>{{ $label }}</dt><dd>@if($label === 'Current status')@include('shared.tables.workflow-status', ['workflowStatus' => $value])@else{{ $value?:'Not recorded' }}@endif</dd></div>@endforeach
</dl>
<h3>Requirement</h3>@include('user.compliance.shared.requirement-text',['requirementText'=>$compliance->requirement])
@if($compliance->corrective_issueid)
<h3>Related findings / corrective actions</h3><div class="compliance-reference-list">@foreach(DB::table('corrective')->whereIn('id',explode(',',$compliance->corrective_issueid))->pluck('issueid') as $issue)<span>{{ $issue }}</span>@endforeach</div>
@endif
<h3>Related risks</h3><div class="compliance-reference-list">@forelse($relatedRisk as $risk)<span>{{ $risk->grp_id }}</span>@empty<span>{{ $compliance->aspect?:'No related risks recorded' }}</span>@endforelse</div>
@if($compliance->reason)<h3>Recorded feedback</h3><p class="compliance-record-text">{{ $compliance->reason }}</p>@endif
</section>
<section class="compliance-detail-card"><h2>@include('user.audit.shared.icon',['auditIcon'=>'users']) People &amp; evidence</h2><dl class="compliance-facts">
@foreach(['Responsible person'=>$compliance->responsible->name??null,'Record owner'=>$compliance->postedByCompliance->name??null,'Legal coordinator'=>$compliance->legalCoordinator->name??null] as $label=>$value)<div><dt>{{ $label }}</dt><dd>{{ $value?:'Not recorded' }}</dd></div>@endforeach</dl>
<h3>Visible to</h3><div class="compliance-reference-list">@forelse($visibleToList as $person)<span>{{ $person->name }}</span>@empty<span>No named visibility recipients recorded</span>@endforelse</div>
<h3>Attachments</h3><ul class="compliance-attachment-list">@if($compliance->file&&$compliance->file!=='NULL')@foreach(explode(',',$compliance->file) as $file)<li><a href="{{ asset('storage/compliance_files/'.rawurlencode(trim($file))) }}" target="_blank" rel="noopener">@include('user.audit.shared.icon',['auditIcon'=>'download']) {{ trim($file) }}</a></li>@endforeach @else<li>No attachments recorded</li>@endif</ul>
</section></div>
<section class="compliance-detail-card"><div class="compliance-section-title"><h2>@include('user.audit.shared.icon',['auditIcon'=>'file']) Linked licences &amp; permits</h2><a class="btn compliance-secondary" href="{{ route('user.compliance.viewlicensepermit') }}">Open licence register</a></div>
<div class="compliance-detail-table-scroll" tabindex="0" role="region" aria-label="Linked licences and permits"><table class="table"><thead><tr><th>Licence / permit</th><th>Number</th><th>Expiry date</th><th>Status</th></tr></thead><tbody>@forelse($compliance->licensePermits as $licence)<tr><td>{{ $licence->name }}</td><td>{{ $licence->licensenumber }}</td><td>{{ \App\Services\AuditPresentation::date($licence->expirydate) }}</td><td>{{ $licence->status }}</td></tr>@empty<tr><td colspan="4">No linked licences or permits recorded.</td></tr>@endforelse</tbody></table></div>
</section>
<section class="compliance-detail-card"><h2>@include('user.audit.shared.icon',['auditIcon'=>'calendar']) Timeline &amp; history</h2><dl class="compliance-record-timeline">
@foreach([['Added',$compliance->postedByCompliance->name??null,$compliance->created_at],['Draft reviewed',$compliance->draftReviewedBy->name??null,$compliance->draft_reviewed_at],['Evaluation reviewed',$compliance->reviewedEvaluationByCompliance->name??null,$compliance->review_evaluation_date]] as $event)<div><dt>{{ $event[0] }}</dt><dd><strong>{{ $event[1]?:'Not recorded' }}</strong><span>{{ $dates($event[2]) }}</span></dd></div>@endforeach</dl>
<details class="compliance-periodic-history"><summary>Periodic evaluation history <span>{{ count($histories) }}</span></summary><div class="compliance-detail-table-scroll" tabindex="0" role="region" aria-label="Periodic evaluation history"><table class="table"><thead><tr><th>Previous status</th><th>Recorded outcome</th><th>Date</th><th>Evaluated by</th></tr></thead><tbody>@forelse($histories as $history)<tr><td>{{ $workspace->label($history->old_status) }}</td><td>{{ $workspace->label($history->new_status) }}</td><td>{{ $dates($history->periodic_evaluation_at) }}</td><td>{{ $history->periodicEvaluationBy->name??($history->periodic_evaluation_by?:'Not recorded') }}</td></tr>@empty<tr><td colspan="4">No periodic evaluations recorded.</td></tr>@endforelse</tbody></table></div></details>
</section></div>
@endsection
