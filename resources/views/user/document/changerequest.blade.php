@extends('layouts.backend')
@section('content')
<div class="content risk-module-page document-workspace document-form-page" data-document-page="changerequest">
@include('user.document.shared.header',['documentTitle'=>'Request a document change'])
@include('user.document.shared.request-workflow')
<form class="risk-module-form document-module-form document-request-form" action="{{ route('doc.change_post') }}" method="post" enctype="multipart/form-data">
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
@foreach(['docnumber'=>'Document number','document'=>'Document name','revnumber'=>'Revision number','erevdate'=>'Revision date'] as $field=>$label)
<div class="form-group"><label for="request-{{ $field }}-{{ $record->id }}">{{ $label }}</label><input class="form-control" id="request-{{ $field }}-{{ $record->id }}" name="{{ $field }}[]" value="{{ $field === 'revnumber' ? ($revision['number'] ?? '—') : ($field === 'erevdate' ? \App\Helpers\DocumentDate::display($revision['date']) : $record->{$field}) }}" readonly></div>
@endforeach
</div></fieldset>
@empty<p>No documents selected. Return to the master list and choose a document.</p>@endforelse
</section>
<section class="cgbod-form-section document-form-section">
@include('shared.forms.section-heading',['number'=>'02','headingId'=>'request-reason','title'=>'Explain the request','description'=>'Give the reviewer enough information to assess the impact and make a decision.'])
<div class="form-group"><label for="reason">Reason for change <span class="text-danger">*</span></label><textarea class="form-control" id="reason" name="reason" rows="5" maxlength="10000" required placeholder="Describe what needs to change and why">{{ old('reason') }}</textarea></div>
<div class="form-group"><label for="affected">Other affected documents <span class="document-field-optional">Optional</span></label><textarea class="form-control" id="affected" name="affected" rows="3" maxlength="10000" placeholder="List linked procedures, forms or records affected by this change">{{ old('affected') }}</textarea></div><div class="form-group"><label for="documents">Supporting files <span class="document-field-optional">Optional</span></label><input type="file" class="form-control" id="documents" name="documents[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.png,.jpg,.jpeg"><small>Up to 20 files, 20 MB each.</small></div>
</section>
<div class="document-form-actions"><a class="btn document-secondary" href="{{ route('doc.home') }}">Cancel</a>@if(count($data))<button type="submit" class="btn document-primary">Submit change request</button>@endif</div>
</form></div>
@endsection
