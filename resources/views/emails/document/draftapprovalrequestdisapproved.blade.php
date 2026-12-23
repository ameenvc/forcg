@component('mail::message', ['workflowModule' => 'documentmanagement'])
Module: Document Management.

Draft approval request has been disapproved.,<br>
Document name: <strong>{{$data['docname']}} </strong><br>
Document type: <strong>{{$data['type']}} </strong><br>



@include('emails.document.shared.record-link',['documentLinkKind'=>'draft'])

Thanks,<br>
{{ config('app.name') }}
@endcomponent