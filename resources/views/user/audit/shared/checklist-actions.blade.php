<a class="dropdown-item" href="{{ route('audit.checklist.detail',$checklist->id) }}">Open checklist</a>
<a class="dropdown-item" href="{{ route('checklistnewrecord',$checklist->id) }}">Audit records</a>
@if($checklistMenuCanEdit)
<div class="dropdown-divider"></div>
<a class="dropdown-item" href="{{ route('addchecklistpoint',$checklist->id) }}">Add questions</a>
<a class="dropdown-item" href="{{ route('audit.checklist.action',[$checklist->id,'add_section']) }}">Add section</a>
@if(Auth::guard('admin')->check()||Gate::allows('audit-checklist-edit'))<a class="dropdown-item" href="{{ route('audit.checkpoint.import',$checklist->id) }}">Import / AI checkpoints</a>@endif
@if(Gate::allows('audit-checklist-edit'))<a class="dropdown-item" href="{{ route('audit.checklist.action',[$checklist->id,'rename']) }}">Rename checklist</a>@endif
@endif
@if($checklistMenuCanApprove&&in_array($checklist->status,['Awaiting Approval','Need Improvement'])&&$checklist->delete_status!=='yes')<a class="dropdown-item" href="{{ route('audit.checklist.action',[$checklist->id,'approve']) }}">Review &amp; approve</a>@endif
@if($checklistMenuCanApprove&&$checklist->delete_status==='yes')<div class="dropdown-divider"></div><a class="dropdown-item" href="{{ route('audit.checklist.action',[$checklist->id,'remove']) }}">Review removal request</a><a class="dropdown-item" href="{{ route('audit.checklist.action',[$checklist->id,'cancel_removal']) }}">Cancel removal request</a>@endif
@if($checklistMenuCanEdit)<a class="dropdown-item" href="{{ route('addchecklistsuggestions',$checklist->id) }}">Suggest improvements</a>@if(Gate::allows('audit-checklist-delete'))<a class="dropdown-item" href="{{ route('deletechecklistname',$checklist->id) }}">Request removal</a>@endif @endif
