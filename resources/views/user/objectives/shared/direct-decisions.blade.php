@php($decisionAccess = app(\App\Services\ModuleWorkflowAccess::class))
@foreach(['resubmit' => 'Revise and resubmit', 'review' => 'Review objective', 'approve' => 'Approve objective'] as $decision => $label)
    @if($decisionAccess->objective($objective, $decision))
        <a class="btn objective-primary" href="{{ url('/user/objectives/'.$decision.'?val='.$objective->Oid) }}">{{ $label }}</a>
    @endif
@endforeach
