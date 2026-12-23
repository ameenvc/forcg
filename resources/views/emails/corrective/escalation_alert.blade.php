@component('mail::message', ['workflowModule' => 'correctiveaction'])
@include('emails.shared.workflow-notice',[
    'moduleLabel'=>'NCR & Corrective Actions',
    'heading'=>$data['item'] ?? 'Corrective action overdue',
    'badge'=>'Overdue',
    'intro'=>trim(html_entity_decode(strip_tags(preg_replace('~<br\s*/?>|</p>~i',"\n",$data['email_content'] ?? 'Please review the overdue record and update the action in cgbod.')))),
    'facts'=>[
        'Issue ID'=>$data['issueid'] ?? null,
        'Issue title'=>$data['title'] ?? null,
        'Target date'=>$data['targetdate'] ?? null,
        'Current status'=>$data['status'] ?? null,
        'Responsible person'=>$data['person'] ?? null,
        'Department'=>$data['department'] ?? null,
    ],
    'actionUrl'=>$data['url'],
    'actionLabel'=>$data['btn_text'] ?? 'Open corrective action',
])
@endcomponent
