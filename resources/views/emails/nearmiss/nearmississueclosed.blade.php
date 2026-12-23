@component('mail::message', ['workflowModule' => 'nearmiss'])
Module: Near Miss.

Issue closed.

<b> Congratulations !!!</b><br>
The Issue no <strong>{{$data['issueid']}} </strong>  Has Been Closed by the Near miss Reviewer.



Thanks,<br> 
{{ config('app.name') }}
@endcomponent







