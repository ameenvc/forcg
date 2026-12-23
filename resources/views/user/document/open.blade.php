@extends('layouts.backend')
@section('content')
<div class="content risk-module-page document-workspace document-request-detail" data-document-page="open">
@include('user.document.shared.header',['documentTitle'=>'Document request'])
@php
 $access=app(\App\Services\DocumentWorkspace::class);
 $departmentName=is_numeric($department)?optional($hods->firstWhere('id',(int)$department))->departmentname:$department;
 $files=app(\App\Services\DocumentLibrary::class)->legacyNames($requestRecord);
 foreach($docs as $legacy)foreach(app(\App\Services\DocumentLibrary::class)->legacyNames($legacy) as $filename)if(!in_array($filename,$files,true))$files[]=$filename;
@endphp
<section class="document-request-overview">
<div><span class="document-eyebrow">DOCUMENT REQUEST</span><h2>{{ $requestRecord->doc_id ?: 'Request '.$id }}</h2><p>{{ $departmentName ?: 'Department not recorded' }} · {{ $requestRecord->doctype ?: 'Document' }}</p></div>
@include('shared.tables.workflow-status', ['workflowStatus' => $status])
<dl><div><dt>Requested by</dt><dd>{{ $requestRecord->name ?: 'Not recorded' }}</dd></div><div><dt>Requested on</dt><dd>{{ \App\Helpers\DocumentDate::display($requestRecord->date) }}</dd></div><div><dt>Request type</dt><dd>{{ $requestRecord->type ?: 'New document' }}</dd></div><div><dt>Documents</dt><dd>{{ $data->total() }}</dd></div></dl>
@if($requestRecord->reason)<div class="document-request-reason"><strong>Reason for request</strong><p>{{ $requestRecord->reason }}</p></div>@endif
</section>
@include('user.document.shared.request-workflow')
<section class="document-request-documents"><div class="document-request-section-title"><div><h2>Requested documents</h2><p>Document details and revision information for this request.</p></div><span>{{ $data->total() }} {{ $data->total()===1?'document':'documents' }}</span></div>
@forelse($data as $value)
<article class="document-request-record"><div class="document-request-record-title"><span class="document-heading-icon" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'file'])</span><div><h3>{{ $value->ndocname ?: $value->edocname ?: 'Untitled document' }}</h3><span class="document-id">{{ $value->ndocnumber ?: 'Number to be assigned' }}</span></div><span class="document-request-status">{{ $value->status ?: $status }}</span></div>
<dl><div><dt>Existing document number</dt><dd>{{ $value->edocnumber ?: 'Not applicable' }}</dd></div><div><dt>Existing document name</dt><dd>{{ $value->edocname ?: 'Not applicable' }}</dd></div><div><dt>Revision</dt><dd>{{ $value->nrevnumber ?: $value->erevnumber ?: 'Not recorded' }}</dd></div><div><dt>Revision date</dt><dd>{{ $value->nrevdate ?: $value->erevdate ?: 'Not recorded' }}</dd></div></dl></article>
@empty<p class="document-request-empty">No documents recorded for this request.</p>@endforelse
{{ $data->links() }}
</section>
<section class="document-request-attachments"><div class="document-request-section-title"><div><h2>Supporting files</h2><p>Original files submitted with this request.</p></div><span>{{ count($files) }} {{ count($files)===1?'file':'files' }}</span></div>
@forelse($files as $index=>$filename)<div class="document-request-file"><span class="document-heading-icon" aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'file'])</span><strong>{{ $filename }}</strong><a class="btn document-secondary" href="{{ route('doc.request.attachment',[$id,$index]) }}">Download</a></div>@empty<p class="document-request-empty">No supporting files were attached to this request.</p>@endforelse
</section>
<div class="document-request-decision"><a class="btn document-secondary" href="{{ route('doc.register') }}">Back to requests</a>
@if($status==='Pending'&&$access->canReviewDepartment(Auth::user(),$department))<a class="btn document-primary" href="{{ route('doc.ok',$id) }}">Review accepted</a><a class="btn document-secondary" href="{{ route('doc.notok',$id) }}">Return for correction</a>
@elseif($status==='Reviewed OK'&&$access->canControl(Auth::user()))<a class="btn document-primary" href="{{ route('doc.addss',$id) }}">Review & approve</a><a class="btn document-secondary" href="{{ route('doc.disapprove',$id) }}">Disapprove request</a>
@else<span>Current stage: {{ $status }}. Available decisions depend on your assigned role.</span>@endif
</div>
</div>
@endsection
