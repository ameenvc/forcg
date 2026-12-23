<style>
    .colored {
        color: #dc3545 !important;
    }
</style>
@component('mail::message', ['workflowModule' => 'documentmanagement'])
Module: Document Management.

<strong>Remark added by {{$data['approvedby']}}</strong><br/>

Dear approvers,<br/>

We are pleased to inform you that some remarks have been added while accepting the approval of the below draft. 
Please review the remarks<br>

Document name: <strong>{{$data['docname']}} </strong><br>
Document type : <strong>{{$data['type']}} </strong><br>
Remarks : <span class="colored">{{$data['remarks']}}</span><br>



@include('emails.document.shared.record-link',['documentLinkKind'=>'draft'])

Thanks,<br>
{{ config('app.name') }}
@endcomponent