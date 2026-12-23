@component('mail::message', ['workflowModule' => 'complaintmanagement'])
Module: Customer Complaint.

<strong>{{$data['item']}}</strong>

Dear Sir,

{{$data['email_content']}} <b>#{{$data['trackno']}}</b> with Target Date <b>{{$data['tardate']}}</b> in Customer Complaint module at cgbod.<br>
So please start your investigation process.<br><br>
Thanks & Regards<br>
{{ config('app.name') }}
@endcomponent
