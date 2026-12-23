@component('mail::message', ['workflowModule' => 'riskmanagement'])
Module: Enterprise Risk.

<strong>{{$data['item']}}</strong>

Dear Sir,

{{$data['email_content']}}<br/><br>
Risk ID: <strong>{{$data['grp_id']}} </strong><br>
Risk name: <strong>{{$data['riskname']}} </strong><br>
Risk description: <strong>{{$data['riskdec']}} </strong><br>
Department: <strong>{{$data['riskarea']}} </strong><br>

@if (!empty($data['enable_button']) && !empty($data['initial_review_url']))
@component('mail::button', ['url' => $data['initial_review_url']])
Review risk
@endcomponent
@else
@include('emails.shared.record-link', ['notificationModule' => 'risk'])
@endif

Thanks &amp; Regards,<br>
{{ config('app.name') }}
@endcomponent
