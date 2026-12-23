@include('user.audit.shared.errors')
@if(session('msg'))<p class="alert alert-info" role="status">{{ session('msg') }}</p>@endif
@if($missingTemplates)<p class="alert alert-warning">Some linked templates are unavailable. Existing answer records are retained; ask the coordinator to restore the missing template.</p>@endif
@if(!$canRecord)<p class="alert alert-info">{{ $audit->status!=='Accepted'?'This audit must be accepted and active before answers can be entered. Completed audits are read-only.':'Your account does not have checklist-answer editing permission. Ask the audit coordinator to check your access.' }}</p>@endif
<section class="audit-panel audit-checklist-work audit-checklist-compact" id="linked-checklists" data-audit-workspace-list>
<div class="audit-panel-heading">
<div><h2>Audit checklists</h2><p>{{ $linked->count()+count($missingTemplates) }} linked {{ $linked->count()+count($missingTemplates)===1?'checklist':'checklists' }} · {{ $workItems->where('state','completed')->count() }} completed</p></div>
<div class="audit-checklist-overview" aria-label="Overall checklist progress"><strong>{{ $overallProgress['percentage'] }}%<small>Overall progress</small></strong><span>{{ $overallProgress['answered'] }} of {{ $overallProgress['total'] }}<small>Checkpoints answered</small></span></div>
</div>
<div class="audit-work-filters" role="group" aria-label="Filter checklist work">
<button type="button" class="btn audit-secondary" data-work-filter="all" aria-pressed="true">All <strong>{{ $workItems->count() }}</strong></button>
<button type="button" class="btn audit-secondary" data-work-filter="incomplete" aria-pressed="false">Incomplete <strong>{{ $workItems->where('state','!=','completed')->count() }}</strong></button>
<button type="button" class="btn audit-secondary" data-work-filter="completed" aria-pressed="false">Completed <strong>{{ $workItems->where('state','completed')->count() }}</strong></button>
</div>
<div class="audit-work-cards">
@forelse($workItems as $item)
@php($checklist=$item['template'])
@php($entry=$item['record'])
@php($answerProgress=$item['progress'])
@php($readable=$answerProgress&&$answerProgress['verified']&&$answerProgress['total']>0)
@php($complete=$item['state']==='completed')
@php($readyTemplate=$checklist&&$checklist->questions_count>0&&$checklist->delete_status!=='yes'&&!$checklist->is_deleted&&in_array($checklist->id,$eligibleIds))
@php($answerUrl=$entry?($canRecord&&$readable?route('checklistnewrecordsedit',$entry->id).'#next-unanswered':route('checklistnewrecordsdisplay',[$entry->id,'read_only'=>1])):null)
<article class="audit-work-card" data-work-state="{{ $complete?'completed':'incomplete' }}" @if($entry)data-work-record="{{ $entry->id }}"@endif>
<div class="audit-work-identity"><span class="audit-status" data-ux-status="true" data-stage="{{ $complete?'Accepted':'Planned' }}">{{ $entry?($complete?'Completed':($readable?'In progress':'Needs recovery')):'Not started' }}</span>
<h3>@if($entry&&$readable)<a href="{{ $answerUrl }}">{{ $checklist->checklist_name??'Saved checklist #'.$item['checklist_id'] }}</a>@else{{ $checklist->checklist_name??'Checklist #'.$item['checklist_id'].' · template unavailable' }}@endif</h3>
@if($entry)<small>Record {{ $entry->audit_checklist_id?:'#'.$entry->id }} · Last saved {{ \App\Services\AuditPresentation::date($entry->updated_at??null,true) }}</small>@endif
</div>
<div class="audit-work-progress">
@if($readable)<div class="audit-work-answer-count"><strong>{{ $answerProgress['answered'] }}<span> / {{ $answerProgress['total'] }}</span></strong><span class="audit-work-percentage">{{ $answerProgress['percentage'] }}%</span></div><span>{{ $complete?'All checkpoints answered':($answerProgress['total']-$answerProgress['answered']).' checkpoints remaining' }}</span>
@else<span>{{ $checklist? $checklist->questions_count.' checkpoints':'Checkpoint count unavailable' }}</span>@endif
@if(!$entry&&!$readyTemplate)<small class="audit-work-blocked">{{ !$checklist?'Linked template unavailable.':($checklist->is_deleted||$checklist->delete_status==='yes'?'Template removed or removal requested.':(!$checklist->questions_count?'No checkpoint questions have been added.':'Checklist is outside the current audit coverage.')) }}</small>@endif
@if($entry&&!$readable)<small class="audit-work-blocked">The saved checkpoint snapshot needs to be initialised or recovered.</small>@endif
</div>
<div class="audit-work-action">
@if(!$readable&&!($canRecord&&$readyTemplate))<button class="btn audit-secondary" type="button" disabled aria-describedby="work-blocker-{{ $loop->index }}">Fill checklist</button><small id="work-blocker-{{ $loop->index }}" class="audit-help">{{ !$canRecord?'Audit acceptance and answer-entry permission are required.':($entry?'Saved checkpoint records need recovery.':'This checklist is not ready for answer entry; see the reason above.') }}</small>@endif

@if($canRecord&&$readable)<a class="btn {{ $complete?'audit-secondary':'audit-primary' }}" href="{{ $answerUrl }}">{{ $complete?'Review answers':'Fill checklist' }}</a>
@elseif($canRecord&&$readyTemplate)<form method="post" action="{{ route('audit.execution.start',[$audit->id,$checklist->id]) }}">@csrf<button class="btn audit-primary" type="submit">{{ $entry?'Open checklist':'Fill checklist' }}</button></form>
@elseif($entry&&$readable)<button class="btn audit-secondary" type="button" disabled aria-label="Fill checklist unavailable at the current audit stage or with your permissions">Fill checklist</button><a class="btn audit-secondary" href="{{ $answerUrl }}">View saved answers</a>
@elseif(!$entry&&$checklist&&$canReviewTemplates&&in_array($checklist->status,['Awaiting Approval','Need Improvement'])&&$checklist->delete_status!=='yes')<a class="btn audit-secondary" href="{{ route('audit.checklist.action',[$checklist->id,'approve']) }}">Review template</a>
@endif
@if($canLink&&!$entry&&$checklist)<details class="audit-checklist-more"><summary>More</summary><form method="post" action="{{ route('audit.execution.unlink',[$audit->id,$checklist->id]) }}">@csrf<button class="btn audit-secondary" type="submit">Unlink checklist</button></form></details>@endif
</div></article>
@empty<p class="audit-empty">No checklists are linked. Ask the coordinator to link a checklist, or use Manage checklists below if you have access.</p>@endforelse
</div><p class="audit-empty" data-work-empty hidden>No checklists in this view.</p><p class="sr-only" data-work-status role="status" aria-live="polite"></p>
<div class="audit-checklist-footer">
<div class="audit-checklist-readiness">
<h3>Submission readiness</h3>
<p>{{ $readiness['available']?$readiness['complete'].' of '.$readiness['total'].' checklist records completed':'Checklist evidence is unavailable.' }}</p>
@if(!empty($readiness['missing']))
<p>{{ count($readiness['missing']) }} linked checklists still need a completed execution.</p>
@endif
<p class="audit-help">Complete all linked checklists before submission. Final closure is a separate step.</p>
</div>
@if($canComplete&&$readiness['available']&&$readiness['total']&&$readiness['total']===$readiness['complete']&&!$readiness['missing'])<div class="audit-form-actions"><a class="btn audit-primary" href="{{ url('/user/internalaudit/complete?val='.$audit->id) }}">Review &amp; submit audit</a></div>@endif
</div>
<p class="audit-checklist-retention">Saved answers and evidence are retained when templates change.</p>
</section>
<details class="audit-panel audit-workspace-manage" @if($canLink&&$linked->isEmpty())open @endif><summary>{{ $canLink?'Manage checklists & exports':'Exports' }}</summary>
@if($canLink)<form class="risk-module-form" data-draft-module="audit" data-draft-recovery="off" method="post" action="{{ route('user.internalaudit.store.linkchecklist') }}">@csrf<input type="hidden" name="audit_id" value="{{ $audit->id }}"><label for="audit-link-options">Link checklists<select id="audit-link-options" class="form-control" name="checklist[]" multiple required>@foreach($candidates as $candidate)<option value="{{ $candidate->id }}" @if($candidate->delete_status==='yes'||!$candidate->questions_count)disabled @endif>{{ $candidate->checklist_name }} · {{ $candidate->status }}</option>@endforeach</select></label><p class="audit-help">Only checklists in this audit’s coverage are offered. Checklists with checkpoint questions can be filled before template approval.</p><button class="btn audit-secondary" type="submit" @if($candidates->isEmpty())disabled @endif>Link selected checklists</button></form>@endif
@include('user.audit.shared.export-menu',['exportKind'=>'workspace','exportParameters'=>['id'=>$audit->id]])
</details>
<script defer src="{{ asset('js/audit-checklist-work.js') }}?v={{ filemtime(public_path('js/audit-checklist-work.js')) }}"></script>
