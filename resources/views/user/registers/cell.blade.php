@if($column===0)<div class="objective-register-reference"><span>{{ $row['reference'] }}</span>@if($module==='objectives')<small>{{ $row['cycle']['label'] }}</small>@endif</div><a class="objective-register-name" title="{{ $row['name'] }}" href="{{ $module==='risk'?route('risk.detail',$row['id']):route('user.objective.detail',$row['id']) }}">{{ $row['name'] }}</a>
@elseif($column===1)<span class="objective-register-department">{{ $row['department'] }}</span><small class="objective-register-owner">{{ $row['owners'] }}</small>
@elseif($column===2)@if($module==='risk')<strong class="server-rating server-rating-{{ in_array($record->rank,['High','Moderate','Low'])?strtolower($record->rank):'unassessed' }}">{{ in_array($record->rank,['High','Moderate','Low'])?$record->rank:'Unassessed' }}</strong><small>{{ $record->risk_response?:'Response not recorded' }}</small>@else<div class="objective-register-values"><span><small>{{ $row['period']!==null?'Period target':'Overall target' }}</small><strong>{{ $row['period']!==null?$row['period_target']:$row['overall_target'] }}</strong></span><span><small>Actual</small><strong>{{ $row['reported']?$row['actual']:'Not reported' }}</strong></span></div><small>{{ $row['period']?:'No period result' }} {{ $row['unit'] }}</small>@endif
@elseif($column===3)
    @if($module==='risk')
        @include('shared.tables.workflow-status', ['workflowStatus' => $record->action_status])
    @else
        @include('user.objectives.shared.workflow-badge', ['objectiveWorkflowStatus' => $record->status])
    @endif
    @if($module==='objectives' && $row['stage']==='Approved')
        <small>{{ $row['outcome_label'] }}</small>
    @endif
@elseif($column===4){{ $row['due']?date('d M Y',strtotime($row['due'])):'Not set' }}
@else @if($module==='objectives')@include('user.objectives.shared.row-actions',['actionRecord'=>$record])@else
<div class="objective-row-actions"><a class="btn objective-icon-button" href="{{ route('risk.detail',$record->Rid) }}" aria-label="View risk {{ $record->grp_id }}" title="View risk"><i class="far fa-eye" aria-hidden="true"></i></a><button class="btn objective-icon-button" type="button" data-toggle="dropdown" aria-label="More actions for {{ $record->grp_id }}" aria-haspopup="true" aria-expanded="false"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button><div class="dropdown-menu dropdown-menu-right">
@if(app(\App\Services\ModuleWorkflowAccess::class)->risk($record,'edit'))<a class="dropdown-item" href="{{ $record->action_status==='Closed'?url('/user/risks/reopenrisk?val='.$record->Rid):($record->action_status==='Rejected'?url('/user/risks/resubmitrisk?val='.$record->Rid):url('/user/risks/useredit/'.$record->Rid)) }}">{{ $record->action_status==='Closed'?'Reopen risk':($record->action_status==='Rejected'?'Resubmit risk':'Edit risk') }}</a>@endif
@if($record->action_status!=='Closed'&&app(\App\Services\ModuleWorkflowAccess::class)->risk($record,'assign'))<a class="dropdown-item" href="{{ route('risk.changeriskowner',$record->Rid) }}">Change risk owners</a>@endif
@include('user.record-workflow.action-links', ['workflowActions' => app(\App\Services\RegisterWorkflowActions::class)->riskReview($record), 'workflowActionClass' => 'dropdown-item'])
@if(in_array($record->action_status,['Active Risk','Awaiting Periodic Review'])&&app(\App\Services\ModuleWorkflowAccess::class)->risk($record,'edit'))<a class="dropdown-item" href="{{ route('risk.create.mitigation',$record->Rid) }}">Add mitigation action</a>@endif</div></div>@endif @endif
