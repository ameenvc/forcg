@php
    $recordId=$row['id']; $reference=$row['reference'];
    $actorId=(string)Auth::id();
    $creator=$actionRecord && ((string)$actionRecord->new_postedby===$actorId || (!$actionRecord->new_postedby && $actionRecord->postedby && (string)$actionRecord->postedby===(string)Auth::user()->employeeid));
    $access=app(\App\Services\ModuleWorkflowAccess::class);
@endphp
<div class="objective-row-actions">
    <a class="btn objective-icon-button objective-quick-trigger" aria-haspopup="dialog" data-record-id="{{ $recordId }}" href="{{ route('user.objective.detail',$recordId) }}" aria-label="View objective {{ $reference }}" title="View objective"><i class="far fa-eye" aria-hidden="true"></i></a>
    <a class="btn objective-icon-button" aria-haspopup="dialog" data-performance-preview="{{ url('/user/objectives/viewreport/'.$recordId) }}?preview=1" href="{{ url('/user/objectives/viewreport/'.$recordId) }}" aria-label="Performance report for {{ $reference }}" title="Performance report"><i class="fa fa-chart-line" aria-hidden="true"></i></a>
    <button type="button" class="btn objective-icon-button objective-more-button" data-toggle="dropdown" data-boundary="viewport" aria-haspopup="true" aria-expanded="false" aria-label="More actions for {{ $reference }}" title="More actions" id="objective-menu-{{ $recordId }}"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button>
    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="objective-menu-{{ $recordId }}">
        @if($actionRecord)
            @if($creator && $row['stage']==='Review Pending')<a class="dropdown-item" href="{{ url('/user/objectives/editobjective?val='.$recordId) }}"><i class="fa fa-pen" aria-hidden="true"></i>Edit objective</a>@endif
            @if($access->objective($actionRecord,'resubmit'))<a class="dropdown-item" href="{{ url('/user/objectives/resubmit?val='.$recordId) }}"><i class="fa fa-redo" aria-hidden="true"></i>Revise and resubmit</a>@endif
            @if($access->objective($actionRecord,'review'))<a class="dropdown-item" href="{{ url('/user/objectives/review?val='.$recordId) }}"><i class="fa fa-clipboard-check" aria-hidden="true"></i>Review objective</a>@endif
            @if($access->objective($actionRecord,'approve'))<a class="dropdown-item" href="{{ url('/user/objectives/approve?val='.$recordId) }}"><i class="fa fa-check" aria-hidden="true"></i>Approve objective</a>@endif
            @if(app(\App\Services\ModuleWorkflowAccess::class)->objective($actionRecord,'report'))<a class="dropdown-item" href="{{ url('/user/objectives/add?val='.$recordId) }}"><i class="fa fa-plus" aria-hidden="true"></i>Record results</a>@endif
            @can('objective-change-responsible-person')<a class="dropdown-item" href="{{ route('objective.changeresponsibleperson',['id'=>$recordId]) }}"><i class="fa fa-user-edit" aria-hidden="true"></i>Change responsible person</a>@endcan
        @endif
        @can('change-objective-reviewer-approver')
            @if($actionRecord && in_array($row['stage'],['Review Pending','Resubmit','Reviewed'],true))<button type="button" class="dropdown-item" data-objective-assignment="{{ $row['stage']==='Reviewed'?'approver':'reviewer' }}" data-record-id="{{ $recordId }}" data-reference="{{ $reference }}" data-assigned="{{ $row['stage']==='Reviewed'?$actionRecord->approver:$actionRecord->reviewers }}"><i class="fa fa-user-check" aria-hidden="true"></i>Change {{ $row['stage']==='Reviewed'?'approver':'reviewers' }}</button>@endif
        @endcan
        <a class="dropdown-item" href="{{ url('/user/objectives/repeat?val='.$recordId) }}"><i class="fa fa-copy" aria-hidden="true"></i>Repeat for another cycle</a>
        @if($actionRecord && app(\App\Services\ObjectiveCycleService::class)->mayManage($actionRecord))<a class="dropdown-item" href="{{ route('objectives.cycle.edit',$recordId) }}"><i class="fa fa-calendar-alt" aria-hidden="true"></i>Manage cycle</a>@endif
        <a class="dropdown-item" href="{{ route('objectives.portfolio',['department'=>$row['department_id'],'period'=>'all','series'=>$row['series']]) }}"><i class="fa fa-history" aria-hidden="true"></i>Linked cycle history</a>
    </div>
</div>
