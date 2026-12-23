@component('mail::message', ['workflowModule' => 'riskmanagement'])
Module: Enterprise Risk.

<strong>{{$data['item']}}</strong>

Dear Sir,

{{$data['email_content']}}<br/><br>
Disapprove Reason: <strong style="color:red">{{ $data['disapprovereason'] }}</strong><br>

Thanks & Regards,<br>
{{ config('app.name') }}

@include('emails.shared.record-link',['notificationModule'=>'risk'])
@endcomponent
