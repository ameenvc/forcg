@component('mail::message', ['workflowModule' => 'documentmanagement'])
Module: Document Management.

Draft approval request has been approved,<br>
Document number: <strong>{{$data['docnumber']}} </strong><br>
Document name: <strong>{{$data['docname']}} </strong><br>
Document type: <strong>{{$data['type']}} </strong><br>


@include('emails.document.shared.record-link',['documentLinkKind'=>'draft'])

Thanks,<br>
{{ config('app.name') }}
@endcomponent