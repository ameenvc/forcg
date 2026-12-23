@component('mail::message', ['workflowModule' => 'nearmiss'])
Module: Near Miss.

Actions proposed.

New actions have been proposed for issue with ID:<strong>{{$data['issueid']}} </strong><br> Type: <strong>{{$data['type']}}</strong>  <br>Department: <strong>{{$data['department']}} </strong><br>Target date as : <strong>{{$data['targetdate']}}</strong>.

Thanks,<br> 
{{ config('app.name') }}
@endcomponent
