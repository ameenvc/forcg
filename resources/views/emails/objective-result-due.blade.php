@component('mail::message', ['workflowModule' => 'objectives'])
@include('emails.shared.workflow-notice',[
    'moduleLabel'=>'Objectives Management',
    'heading'=>'Objective result due',
    'intro'=>'Review the recorded target and attach supporting evidence before submitting your results.',
    'facts'=>[
        'Objective ID'=>$details['reference'] ?? null,
        'Objective'=>$details['objective'] ?? null,
        'Reporting period'=>$details['period'] ?? null,
        'Reporting deadline'=>$details['due'] ?? null,
    ],
    'actionUrl'=>$details['url'],
    'actionLabel'=>'Record objective results',
])
@endcomponent
