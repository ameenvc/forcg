@component('mail::message', ['workflowModule' => 'compliance'])
Module: Compliance Management.

<strong>{{$data['item']}}</strong>

Dear Sir,

{{$data['email_content']}}<br><br>
Compliance ID: <strong>{{$data['auth_id']}}</strong><br>
Legislative Issue: <strong>{{$data['issue']}}</strong><br>
Authority: <strong>{{$data['authority']}}</strong><br>
Version: <strong>{{$data['version']}}</strong><br>
Department: <strong>{{$data['department']}} </strong><br>
Posted By: <strong>{{$data['postedby']}}</strong><br>

Thanks & Regards,<br> 
{{ config('app.name') }}

@include('emails.shared.record-link',['notificationModule'=>'compliance'])
@endcomponent
