@once
<div class="modal fade risk-quick-view objective-ai-modal" id="objective-ai-modal" tabindex="-1" role="dialog" aria-labelledby="objective-ai-title" aria-hidden="true" data-endpoint="{{ route('objectives.ai.assist') }}" data-enabled="{{ config('objective_ai.enabled') ? 'true' : 'false' }}" data-mode="{{ \App\Services\ModuleAiProvider::mode('objective_ai') }}">
 <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
  <div class="modal-header"><div><span class="risk-detail-eyebrow">OBJECTIVE ASSISTANT</span><h2 class="modal-title" id="objective-ai-title">Make your objective clear and measurable</h2></div><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button></div>
  <div class="modal-body rq-body">
   <p class="objective-ai-notice">{{ !config('objective_ai.enabled') ? 'Live AI is not enabled. You can use the local SMART checklist below.' : (\App\Services\ModuleAiProvider::mode('objective_ai') === 'demo' ? 'Checklist mode. No live AI model is called.' : 'AI suggestions use the information you choose to send. Review before applying.') }}</p>
   @if(($objectivePageTitle ?? '') === 'Objective register')
   <div class="form-group"><label for="objective-ai-record">Objective to review</label><select class="form-control" id="objective-ai-record"><option value="">Choose an objective from this register</option>@foreach($data as $aiObjective)<option value="{{ $aiObjective->Oid }}" data-fields="{{ json_encode(['objectives'=>$aiObjective->objectives,'description'=>$aiObjective->description,'baseline'=>(string)$aiObjective->baseline,'otarget'=>(string)$aiObjective->otarget,'unit'=>$aiObjective->unit,'nature'=>$aiObjective->target_nature,'tardate'=>$aiObjective->tardate,'methodology'=>$aiObjective->methodology,'resources'=>$aiObjective->resources,'responsibility'=>$aiObjective->responsibility,'frequency'=>$aiObjective->frequency]) }}">{{ $aiObjective->objective_id }} · {{ $aiObjective->objectives }}</option>@endforeach</select><small>Reviews the selected record. It does not change targets or workflow status.</small></div>
   @endif
   <div class="form-group"><label for="objective-ai-concern">What would you like to achieve or improve?</label><textarea class="form-control" id="objective-ai-concern" rows="3" maxlength="4000" placeholder="For example, reduce energy used per unit of production."></textarea></div>
   <div class="objective-ai-actions"><button type="button" class="btn objective-primary" data-objective-ai="draft">{{ config('objective_ai.enabled') && \App\Services\ModuleAiProvider::available('objective_ai') ? 'Suggest a draft' : 'Check my objective' }}</button><button type="button" class="btn objective-secondary" data-objective-ai="review">Review current details</button></div>
   <p id="objective-ai-status" role="status" aria-live="polite"></p><div id="objective-ai-results"></div>
  </div><div class="modal-footer rq-footer"><button type="button" class="btn rq-button rq-close" data-dismiss="modal">Close</button></div>
 </div></div>
</div>
@include('shared.forms.example-modal',['exampleModule'=>'objectives'])
@endonce
