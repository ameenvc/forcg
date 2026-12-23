@component('mail::message', ['workflowModule' => 'auditmanagement'])
Module: Audit Management.

An issue has been resubmitted.

An Issue Has Been Resubmitted by <strong>{{$data['name']}} </strong><br> Type: <strong>{{$data['type']}}</strong>  <br>Department: <strong>{{$data['department']}} </strong><br>Due Date as : <strong>{{$data['duedate']}}</strong>.



Thanks,<br> 
{{ config('app.name') }}
@endcomponent
