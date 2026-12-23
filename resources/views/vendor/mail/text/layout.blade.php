{!! strip_tags($header) !!}

{!! app(\App\Services\WorkflowEmailAction::class)->textWithLinks($slot) !!}
@isset($subcopy)

{!! strip_tags($subcopy) !!}
@endisset

{!! strip_tags($footer) !!}
