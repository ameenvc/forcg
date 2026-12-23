@component('mail::message', ['workflowModule' => 'documentmanagement'])
Module: Document Management.

Change requested document for HOD review.

A document has been requested for review,<br>
Document number :<strong>{{$data['docnumber']}} </strong><br>
Document name: <strong>{{$data['document']}} </strong><br>
Document type :<strong>{{$data['type']}} </strong><br>



@include('emails.document.shared.record-link',['documentLinkKind'=>'master'])

Thanks,<br>
{{ config('app.name') }}
@endcomponent
