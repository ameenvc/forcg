@component('mail::message', ['workflowModule' => 'auditmanagement'])
Module: Audit Management.

An audit is scheduled.

An audit is scheduled in your department : <strong>{{$data['department']}} </strong><br> Scope : <strong>{{$data['scope']}}</strong><br> From date : <strong>{{$data['date']}}</strong><br> To date : <strong>{{$data['enddate']}}</strong><br> Audit Id : <strong>{{$data['aud_id']}}</strong><br>

Open the audit schedule to review its details and available actions.
Thanks,<br>
{{ config('app.name') }}

@include('emails.internalaudit.schedule-link')

@endcomponent
