@include('shared.forms.quick-view-assets')
@php
    $actor = function ($person, $reference = null) {
        $name = trim((string)optional($person)->name); $reference = trim((string)$reference);
        return $name ? $name . ($reference && strcasecmp($name, $reference) !== 0 ? ' · ' . $reference : '') : ($reference ?: 'Not recorded');
    };
    $when = function ($value) {
        if (!$value) return 'Not recorded';
        foreach (['Y-m-d H:i:s', 'Y-m-d', 'd-m-Y h:i:s A', 'd-m-Y H:i:s', 'd-m-Y'] as $format) {
            try { $date = \Carbon\Carbon::createFromFormat('!'.$format, (string)$value); if ($date && $date->format($format) === (string)$value) return $date->format('d M Y') . ($date->format('H:i:s') !== '00:00:00' ? ' · '.$date->format('h:i:s A') : ''); } catch (\Exception $e) {}
        }
        return (string)$value;
    };
    $tone = function ($rating) { return ['High'=>'high','Moderate'=>'moderate','Low'=>'low'][$rating ?? ''] ?? 'neutral'; };
@endphp
<div id="viewModal{{ $value->Rid }}" class="modal fade risk-quick-view" tabindex="-1" role="dialog" aria-hidden="true" aria-labelledby="risk-title-{{ $value->Rid }}">
<div class="modal-dialog modal-lg" role="document"><div class="modal-content">
    <div class="modal-header"><div><span class="risk-detail-eyebrow">RISK DETAILS · {{ $value->grp_id }}</span><h2 class="modal-title" id="risk-title-{{ $value->Rid }}">{{ $value->riskname }}</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close risk details"><span aria-hidden="true">&times;</span></button></div>
    <div class="modal-body rq-body">
        <section class="rq-section"><h3>Assessment &amp; context</h3>
            <div class="rq-assessment">@foreach(['Impact'=>$value->impa,'Likelihood'=>$value->like,'Risk rating'=>$value->rank] as $label=>$rating)<div><span>{{ $label }}</span><strong class="rq-tone-{{ $tone($rating) }}">{{ $rating ?: 'Not assessed' }}</strong></div>@endforeach</div>
            <dl class="rq-facts"><div><dt>Risk group</dt><dd>{{ $value->riskgroup ?: 'Not recorded' }}</dd></div><div><dt>Risk area</dt><dd>{{ optional($value->department)->departmentname ?: 'Not recorded' }}{{ $value->division ? ' · '.$value->division->name : '' }}{{ $value->area ? ' · '.$value->area->name : '' }}</dd></div><div><dt>Risk source</dt><dd>{{ $value->riskscr ?: 'Not recorded' }}</dd></div><div><dt>Response</dt><dd>{{ $value->risk_response ?: 'Not recorded' }}</dd></div><div><dt>Process stage</dt><dd>{{ $value->action_status ?: 'Not recorded' }}</dd></div><div><dt>Escalations</dt><dd>{{ (int)$value->number_of_escalated_times }}@if($value->last_escalated_time)<small>Last: {{ $when($value->last_escalated_time) }}</small>@endif</dd></div></dl>
        </section>
        <section class="rq-section"><h3>Risk description</h3><p class="rq-prose">{{ $value->riskdec ?: 'Not recorded' }}</p></section>
        <div class="rq-columns"><section class="rq-section"><h3>Risk drivers</h3><p class="rq-prose">{{ $value->riskdri ?: 'Not recorded' }}</p></section><section class="rq-section"><h3>Existing controls</h3><p class="rq-prose">{{ $value->existing_controls ?: 'Not recorded' }}</p></section></div>
        <section class="rq-section"><h3>Accountability</h3><dl class="rq-facts rq-two"><div><dt>Risk owners</dt><dd>@forelse($riskowners as $riskowner)@if(isset($riskOwnerData[$riskowner]))<span class="rq-person">{{ $riskOwnerData[$riskowner]['name'] }}{{ !empty($riskOwnerData[$riskowner]['employeeid']) ? ' · '.$riskOwnerData[$riskowner]['employeeid'] : '' }}</span>@else<span class="rq-person">{{ $riskowner ?: 'Not assigned' }}</span>@endif @empty Not assigned @endforelse</dd></div><div><dt>Risk reviewer</dt><dd>{{ $actor($value->riskreviewer, optional($value->riskreviewer)->employeeid) }}</dd></div></dl></section>
        @if($value->mitigations->count())<section class="rq-section"><h3>Mitigation actions <span class="rq-count">{{ $value->mitigations->count() }}</span></h3>@foreach($value->mitigations as $mitigation)<div class="rq-action-row"><a href="{{ route('mitigations.detail', $mitigation->id) }}">{{ $mitigation->action_id }} · {{ $mitigation->action_name }}</a>@include('user.risks.mitigation._status')</div>@endforeach</section>@endif
        @if($value->opportunities->count())<section class="rq-section"><h3>Linked opportunities</h3><div class="rq-tags">@foreach($value->opportunities as $opportunity)<span>{{ $opportunity->dep_id }}</span>@endforeach</div></section>@endif
        @if($value->disapprovereason)<section class="rq-section"><h3>Review feedback</h3><p class="rq-prose">{{ $value->disapprovereason }}</p></section>@endif
        <section class="rq-section"><h3>Record history</h3><div class="rq-audit"><div><span>Added by</span><strong>{{ $value->postedby ? $actor($value->postedByRisk, $value->postedby) : 'Admin' }}</strong><time>{{ $when($value->date) }}</time></div><div><span>Last reviewed by</span><strong>{{ $actor($value->reviewedByRisk, $value->reviewed_by) }}</strong><time>{{ $when($value->periodic_review_date) }}</time></div><div><span>Initially reviewed by</span><strong>{{ $actor($value->approvedByRisk, $value->approved_by) }}</strong><time>{{ $when($value->review_date) }}</time></div></div></section>
        @include('user.risks.review-assist', ['reviewRisk' => $value])
    </div>
    <div class="modal-footer rq-footer">@include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->riskReview($value), 'workflowActionClass' => 'btn rq-button btn-outline-primary'])<button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button>@if(Gate::allows('escalate-risk-button-access'))<a class="btn rq-button rq-escalate" href="{{ url('user/risks/notification?val='.$rr) }}" onclick="return confirm('Escalate this risk and notify the responsible users?')"><i class="fa fa-level-up-alt" aria-hidden="true"></i> Escalate risk</a>@endif<a href="{{ route('risk.detail', $value->Rid) }}" class="btn rq-button rq-primary">Open full record <i class="fa fa-arrow-right" aria-hidden="true"></i></a></div>
</div></div></div>
