@component('mail::message', ['workflowModule' => 'auditmanagement'])
Module: Audit Management.

{{ $data['workflow_update']??'Proposed actions have been updated.' }}

NCR reference:<strong>{{$data['issueid']}} </strong><br> Type: <strong>{{$data['type']}}</strong>  <br>Department: <strong>{{$data['department']}} </strong><br>Due Date as : <strong>{{$data['duedate']}}</strong>.



@if(isset($data['workflow_update']))
[Open NCR]({{ rtrim($data['app_url'],'/').'/user/actionsystem/'.$data['id'].'/detailopen' }})
@endif

Thanks,<br> 
{{ config('app.name') }}
@endcomponent
