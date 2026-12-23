@extends('layouts.backend')
@section('content')
<div class="content risk-module-page document-workspace document-form-page" data-document-page="removalrequest">
@include('user.document.shared.header',['documentTitle'=>'Request document removal'])
@include('user.document.shared.request-workflow')
<form class="risk-module-form document-module-form document-request-form" action="{{ route('doc.removalrequest') }}" method="post" enctype="multipart/form-data">
@csrf
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>Check the request information.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="cgbod-form-section document-form-section">
@include('shared.forms.section-heading',['number'=>'01','headingId'=>'request-records','title'=>'Selected documents','description'=>'Check the controlled documents covered by this request. Existing references are preserved.'])
@forelse($data as $record)
@php
    $revision = $record->approvedRevision();
@endphp
<fieldset class="document-request-item"><legend>{{ $record->document }}</legend><input type="hidden" name="sno[]" value="{{ $record->id }}"><input type="hidden" name="revno[]" value="{{ $revision['number'] }}">
<div class="document-form-grid">
@foreach(['docnumber'=>'Document number','document'=>'Document name','erevnumber'=>'Revision number','erevdate'=>'Revision date'] as $field=>$label)
<div class="form-group"><label for="request-{{ $field }}-{{ $record->id }}">{{ $label }}</label><input class="form-control" id="request-{{ $field }}-{{ $record->id }}" name="{{ $field }}[]" value="{{ $field === 'erevnumber' ? ($revision['number'] ?? '—') : ($field === 'erevdate' ? \App\Helpers\DocumentDate::display($revision['date']) : $record->{$field}) }}" readonly></div>
@endforeach
</div></fieldset>
@empty<p>No documents selected. Return to the master list and choose a document.</p>@endforelse
</section>
<section class="cgbod-form-section document-form-section">
@include('shared.forms.section-heading',['number'=>'02','headingId'=>'request-reason','title'=>'Explain the request','description'=>'Give the reviewer enough information to assess the impact and make a decision.'])
<div class="form-group"><label for="reason">Reason for removal <span class="text-danger">*</span></label><textarea class="form-control" id="reason" name="reason" rows="5" maxlength="10000" required placeholder="Explain why the document is no longer required and any replacement reference">{{ old('reason') }}</textarea></div>

</section>
<div class="document-form-actions"><a class="btn document-secondary" href="{{ route('doc.home') }}">Cancel</a>@if(count($data))<button type="submit" class="btn document-primary">Submit removal request</button>@endif</div>
</form></div>
@endsection
