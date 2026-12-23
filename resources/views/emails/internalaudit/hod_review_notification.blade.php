@component('mail::message', ['workflowModule' => 'auditmanagement'])
Module: Audit Management

Dear {{ $data['name'] }},<br/>

<br>Please verify the action proposed by {{ $data['responsibility'] }} in the Audit Management module at your earliest convenience:<br>
Issue ID : {{ $data['issueid'] }}<br>
Responsibility : {{ $data['responsibility'] }}<br>
Type : {{ $data['type'] }}<br>
Department : {{ $data['department'] }}<br>
Due Date : {{ $data['duedate'] }}<br>

@include('emails.shared.record-link',['notificationModule'=>'finding'])

Thanks & Regards,<br>
{{ config('app.name') }}
@endcomponent