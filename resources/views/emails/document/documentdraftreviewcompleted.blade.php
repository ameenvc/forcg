@component('mail::message', ['workflowModule' => 'documentmanagement'])
Module: Document Management.

Dear <strong>{{$data['approver']}} </strong>

The Review process for the below draft is completed and added for approval.Please start the approval process<br>
Document name: <strong>{{$data['docname']}} </strong><br>
Document type :<strong>{{$data['type']}} </strong><br>




@include('emails.document.shared.record-link',['documentLinkKind'=>'draft'])

Thanks,<br>
{{ config('app.name') }}
@endcomponent