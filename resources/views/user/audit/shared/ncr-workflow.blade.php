@php $ncrFlow=app(\App\Services\AuditNcrWorkflow::class)->describe($workflowFinding??null); $ncrReviewPolicy=app(\App\Services\AuditFindingActions::class); @endphp
<section class="audit-panel audit-ncr-workflow" aria-label="NCR workflow from opening to closure">
<div class="audit-panel-heading"><div><h2>NCR workflow</h2><p><strong>{{ $ncrFlow['current'] }}</strong> · {{ $ncrFlow['next_role'] }}@if($workflowFinding??null) · Recorded stage: {{ $ncrFlow['stage'] }}@endif</p></div></div>
@if(($workflowFinding??null)&&$workflowFinding->processstage==='Actions Proposed')
<div class="audit-ncr-review-action">
@if($ncrReviewPolicy->allows($workflowFinding,'review'))
<a class="btn audit-primary" href="{{ route('audit.finding.task',['id'=>$workflowFinding->id,'finding_task'=>'review']) }}">Review action plan</a>
@else
<button type="button" class="btn audit-secondary" disabled>Review action plan</button><p class="audit-help">{{ $ncrReviewPolicy->reviewUnavailableReason($workflowFinding) }}</p>
@endif
</div>
@endif
<ol>@foreach($ncrFlow['steps'] as $index=>$step)<li data-state="{{ $step['state'] }}" @if($step['state']==='current')aria-current="step"@endif><span class="audit-ncr-step-number" aria-hidden="true">{{ $index+1 }}</span><div><strong>{{ $step['label'] }}</strong><small>{{ $step['role'] }}</small><p>{{ $step['description'] }}</p><span class="audit-ncr-step-state">{{ ['current'=>'Current step','earlier'=>'Earlier step','upcoming'=>'Next / later','optional'=>($workflowFinding??null)?'Not required for this record':'Optional — if required'][$step['state']] }}</span></div></li>@endforeach</ol>
@if($ncrFlow['milestones'])<dl class="audit-ncr-milestones">@foreach($ncrFlow['milestones'] as $label=>$value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>@endif
@if($ncrFlow['rework'])<p class="audit-review-note" role="status">{{ $ncrFlow['rework'] }}</p>@endif
<details class="audit-ncr-workflow-help"><summary>About this workflow</summary><p class="audit-help">This shows the workflow and current recorded stage. Earlier steps indicate the route through the process, not a verified decision history. Reported implementation is separate from effectiveness verification and final closure.</p></details>
</section>
