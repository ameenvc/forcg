@php
 $nextAction=app(\App\Services\ObjectiveWorkflow::class)->present($value);
 $nextPerson=['reviewers'=>$recordView['reviewers']??null,'approver'=>$recordView['approver']??null,'creator'=>$recordView['creator']??null,'owners'=>$recordView['owners']??null][$nextAction['person']]??null;
 $nextPath=['review'=>'review','approve'=>'approve','resubmit'=>'resubmit','report'=>'add'][$nextAction['action']]??null;
@endphp
<section class="rq-section objective-next-action" aria-label="Next workflow action">
 <div class="objective-panel-heading"><div><h3>{{ $nextAction['title'] }}</h3><p>{{ $nextAction['hint'] }}</p></div>
 @if($nextPath && app(\App\Services\ModuleWorkflowAccess::class)->objective($value,$nextAction['action']))<a class="btn objective-primary" href="{{ url('/user/objectives/'.$nextPath.'?val='.$value->Oid) }}">{{ $nextAction['label'] }} <i class="fa fa-arrow-right" aria-hidden="true"></i></a>@endif</div>
 @if($nextAction['person']!=='none')<p class="mb-0"><strong>Next responsible:</strong> {{ $nextPerson ?: 'Assignment not recorded' }}</p>@endif
</section>
