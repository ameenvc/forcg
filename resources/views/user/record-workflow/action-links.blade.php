@foreach($workflowActions as $workflowAction)
    <a class="{{ $workflowActionClass }}" href="{{ $workflowAction['href'] }}">{{ $workflowAction['label'] }}</a>
@endforeach
