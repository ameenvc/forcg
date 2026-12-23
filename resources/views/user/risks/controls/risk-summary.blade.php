@if(app(\App\Services\RiskControlService::class)->ready())
@php
 $riskControls=app(\App\Services\RiskControlService::class)->forRisk($risk->Rid);
 $riskControls=$riskControls->sortBy(function($item){return app(\App\Services\RiskControlService::class)->priority($item->summary);})->take(5);
@endphp
<section class="rd-card" id="risk-controls"><div class="rd-section-heading"><h2>Control effectiveness &amp; testing</h2><div class="rd-hero-actions"><a class="btn rd-button" href="{{ route('risk.controls.index',['risk'=>$risk->Rid]) }}">All controls</a>@if($risk->action_status!=='Closed' && app(\App\Services\ModuleWorkflowAccess::class)->risk($risk,'edit'))<a class="btn btn-primary rd-button" href="{{ route('risk.controls.create',['risk'=>$risk->Rid]) }}"><i class="fa fa-plus" aria-hidden="true"></i> Add control</a>@endif</div></div>
@forelse($riskControls as $control)<div class="rd-detail-pair"><div><a href="{{ route('risk.controls.show',$control->id) }}">{{ $control->name }}</a><p>{{ ucfirst(str_replace('_',' ',$control->summary['state'])) }}@if($control->summary['latest'] && $control->summary['latest']->review_state==='pending') · Reported: {{ str_replace('_',' ',$control->summary['latest']->outcome) }}@endif</p></div><div><strong>Reviewed: {{ $control->summary['accepted']?str_replace('_',' ',$control->summary['accepted']->outcome):'No evidence yet' }}</strong>@if($control->summary['overdue'])<p class="rd-overdue-label">Testing overdue · {{ $control->summary['due'] }}</p>@endif</div></div>@empty<p>No structured controls configured. Existing narrative controls remain in the risk context.</p>@endforelse
@if($riskControls->count()===5)<small>Showing up to five controls, with failed and overdue tests first. Open all controls for the full list.</small>@endif
</section>
@endif
