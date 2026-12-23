@component('mail::message', ['workflowModule' => 'auditmanagement'])
Module: Audit Management.

Issue closed.

<b> Congratulations !!!</b><br>
The issue no <strong>{{$data['issueid']}} </strong>  has been closed by the issue reviewer.

Thanks,<br>
{{ config('app.name') }}
@include('emails.shared.record-link',['notificationModule'=>'finding'])

@endcomponent







