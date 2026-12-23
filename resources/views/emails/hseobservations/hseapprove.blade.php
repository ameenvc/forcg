@component('mail::message', ['workflowModule' => 'hse'])
Module: HSE Observations
ISSUE APPROVED.

Your Issue no <strong>{{$data['issueid']}} </strong>  Has Been Approved by the Management Representative.



Thanks,<br> 
{{ config('app.name') }}
@endcomponent







