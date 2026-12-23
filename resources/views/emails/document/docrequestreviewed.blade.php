@component('mail::message', ['workflowModule' => 'documentmanagement'])
Module: Document Management.

A new document for MR review.

A new document has been requested for MR approval,<br>
Document number :<strong>{{$data['ndocnumber']}} </strong><br>
Document name: <strong>{{$data['ndocname']}} </strong><br>
Document type :<strong>{{$data['doctype']}} </strong><br>
Department :<strong>{{$data['department']}} </strong><br>



@include('emails.document.shared.record-link',['documentLinkKind'=>'request'])

Thanks,<br>
{{ config('app.name') }}
@endcomponent
