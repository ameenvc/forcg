@component('mail::message', ['workflowModule' => 'documentmanagement'])
Module: Document Management.

New document requested approved.

A document approved for new document request,<br>
Document number :<strong>{{$data['ndocnumber']}} </strong><br>
Document name: <strong>{{$data['ndocname']}} </strong><br>
Document type :<strong>{{$data['doctype']}} </strong><br>




@include('emails.document.shared.record-link',['documentLinkKind'=>'request'])

Thanks,<br>
{{ config('app.name') }}
@endcomponent
