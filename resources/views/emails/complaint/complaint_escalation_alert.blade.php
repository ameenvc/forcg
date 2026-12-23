@component('mail::message', ['workflowModule' => 'complaintmanagement'])
@include('emails.shared.workflow-notice',[
    'moduleLabel'=>'Customer Complaints',
    'heading'=>$data['email_item'] ?? 'Complaint action overdue',
    'badge'=>'Overdue',
    'intro'=>trim(html_entity_decode(strip_tags(preg_replace('~<br\s*/?>|</p>~i',"\n",$data['email_content'] ?? 'Please review the overdue complaint and update the action in cgbod.')))),
    'facts'=>[
        'Complaint ID'=>$data['complaint_id'] ?? null,
        'Complaint title'=>$data['title'] ?? null,
        'Correction target date'=>$data['target_date'] ?? null,
        'Current status'=>$data['status'] ?? null,
        'Responsible person'=>$data['responsible_person'] ?? null,
        'Department'=>$data['responsible_department'] ?? null,
    ],
    'actionUrl'=>$data['url'],
    'actionLabel'=>$data['btn_text'] ?? 'Open complaint action',
])
@endcomponent
