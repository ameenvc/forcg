@include('shared.forms.risk-assets')
@include('shared.forms.quick-view-assets')
@php
    $relatedRisks = json_decode($mitigation->link_other_risk ?: '[]', true);
    $relatedRisks = is_array($relatedRisks) ? $relatedRisks : [];
    unset($relatedRisks[$mitigation->risk_id]);
@endphp
<div id="viewModal{{ $mitigation->id }}" class="risk-module-form modal fade modal-detail-mitigation risk-quick-view" tabindex="-1" role="dialog" aria-labelledby="mitigation-detail-title-{{ $mitigation->id }}" aria-hidden="true">
<div class="modal-dialog modal-lg" role="document"><div class="modal-content">
<div class="modal-header"><div><span class="risk-detail-eyebrow">MITIGATION ACTION · {{ $mitigation->action_id }}</span><h2 class="modal-title" id="mitigation-detail-title-{{ $mitigation->id }}">{{ $mitigation->action_name }}</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close mitigation details"><span aria-hidden="true">&times;</span></button></div>
<div class="modal-body rq-body">
    <section class="rq-section"><h3>Accountability &amp; timeline</h3><dl class="rq-facts rq-two"><div><dt>Action owner</dt><dd>{{ optional($mitigation->user)->name ?: 'Not assigned' }}</dd></div><div><dt>Responsible department</dt><dd>{{ optional($mitigation->department)->departmentname ?: 'Not assigned' }}</dd></div><div><dt>Priority</dt><dd><span class="rq-tone-{{ ['high'=>'high','medium'=>'moderate','low'=>'low'][strtolower($mitigation->priority_level ?? '')] ?? 'neutral' }}">{{ ucfirst($mitigation->priority_level) }}</span></dd></div><div><dt>Target completion</dt><dd>{{ $mitigation->due_date ? date('d M Y', strtotime($mitigation->due_date)) : 'Not recorded' }}</dd></div></dl></section>
    <section class="rq-section"><h3>Implementation progress</h3>@include('user.risks.mitigation._status')</section>
    <section class="rq-section"><h3>Implementation plan &amp; completion criteria</h3><p class="rq-prose">{{ strip_tags($mitigation->action_description ?? '') ?: 'Not recorded' }}</p></section>
    @if($mitigation->risk ?? null)<section class="rq-section"><h3>Primary risk</h3>@if($mitigation->risk->deleted_at ?? null)<span>{{ $mitigation->risk->grp_id }} · {{ $mitigation->risk->riskname }} (Deleted)</span>@else<a href="{{ route('risk.detail', $mitigation->risk->Rid) }}">{{ $mitigation->risk->grp_id }} · {{ $mitigation->risk->riskname }}</a>@endif</section>@endif
    @if($relatedRisks)<section class="rq-section"><h3>Other affected risks</h3><div class="rq-tags">@foreach($relatedRisks as $label)<span>{{ $label }}</span>@endforeach</div></section>@endif
    @if($mitigation->closure_review_notes ?? null)<section class="rq-section"><h3>Effectiveness review &amp; evidence</h3><p class="rq-prose rf-evidence-notes">{{ $mitigation->closure_review_notes }}</p></section>@endif
    <section class="rq-section"><h3>Resources &amp; cost</h3><dl class="rq-facts rq-two"><div><dt>Resources needed</dt><dd>{{ $mitigation->resource_required ?: 'Not recorded' }}</dd></div><div><dt>Estimated cost</dt><dd>{{ $mitigation->cost_estimate ?? 'Not recorded' }}</dd></div></dl></section>
    @if($mitigation->attachments->count())<section class="rq-section"><h3>Supporting attachments</h3><div class="rq-tags">@foreach($mitigation->attachments as $attachment)<a href="{{ asset('storage/mitigation/' . rawurlencode($attachment->attachment)) }}" download><i class="fa fa-download" aria-hidden="true"></i> {{ $attachment->attachment }}</a>@endforeach</div></section>@endif
</div>
<div class="modal-footer rq-footer"><button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button><a href="{{ route('mitigations.detail', $mitigation->id) }}" class="btn rq-button rq-primary">Open full details <i class="fa fa-arrow-right" aria-hidden="true"></i></a></div>
</div></div></div>
