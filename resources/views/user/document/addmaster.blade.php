@extends('layouts.backend')
@section('content')
<div class="content risk-module-page document-workspace document-form-page" data-document-page="addmaster">
@include('user.document.shared.header',['documentTitle'=>'Add documents'])
<form class="risk-module-form document-module-form document-request-form" action="{{ route('doc.addmasterlist') }}" method="post" enctype="multipart/form-data" data-document-request-form>
@csrf
@if($errors->any())
<div class="alert alert-danger" role="alert"><strong>Check the document information.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@if(session('msg'))
<div class="alert alert-success" role="status">{{ session('msg') }}</div>
@endif
<section class="cgbod-form-section document-form-section">
@include('shared.forms.section-heading',['number'=>'01','headingId'=>'master-context','title'=>'Set the context','description'=>'Choose the department and type shared by these documents. Required fields are marked with an asterisk.'])
<div class="document-form-grid">
<div class="form-group"><label for="department">Department <span class="text-danger">*</span></label><select class="form-control js-select2" id="department" name="department" required data-placeholder="Choose department"><option value="">Choose department</option>
@foreach($departments as $option)
<option value="{{ $option->id }}" {{ (string)old('department')===(string)$option->id?'selected':'' }}>{{ $option->departmentname }}</option>
@endforeach
</select></div>
<div class="form-group"><label for="type">Document type <span class="text-danger">*</span></label><select class="form-control js-select2" id="type" name="type" required data-placeholder="Choose document type"><option value="">Choose document type</option>
@foreach($doctypes as $option)
<option value="{{ $option->id }}" {{ (string)old('type')===(string)$option->id?'selected':'' }}>{{ $option->typename }}</option>
@endforeach
</select></div>
</div></section>
<section class="cgbod-form-section document-form-section">
@include('shared.forms.section-heading',['number'=>'02','headingId'=>'master-documents','title'=>'Document details','description'=>'Add each document with its current reference and revision information.'])
<div data-document-request-rows>
@foreach(old('docu',[['docname'=>'','docnumber'=>'','level'=>'','revnumber'=>'','revdate'=>'']]) as $index=>$document)
<fieldset class="document-request-item"><legend>Document {{ $loop->iteration }}</legend><div class="document-form-grid">
<div class="form-group"><label for="master-docname-{{ $index }}">Document name <span class="text-danger">*</span></label><input class="form-control" type="text" id="master-docname-{{ $index }}" name="docu[{{ $index }}][docname]" value="{{ $document['docname']??'' }}" maxlength="255" required></div>
<div class="form-group"><label for="master-docnumber-{{ $index }}">Document number <span class="text-danger">*</span></label><input class="form-control" type="text" id="master-docnumber-{{ $index }}" name="docu[{{ $index }}][docnumber]" value="{{ $document['docnumber']??'' }}" maxlength="255" required></div>
<div class="form-group"><label for="master-level-{{ $index }}">Level <span class="text-danger">*</span></label><input class="form-control" type="number" id="master-level-{{ $index }}" name="docu[{{ $index }}][level]" value="{{ $document['level']??'' }}" min="0" step="1" required></div>
<div class="form-group"><label for="master-revnumber-{{ $index }}">Revision number <span class="text-danger">*</span></label><input class="form-control" type="number" id="master-revnumber-{{ $index }}" name="docu[{{ $index }}][revnumber]" value="{{ $document['revnumber']??'' }}" min="0" step="1" required></div>
<div class="form-group"><label for="master-revdate-{{ $index }}">Revision date <span class="text-danger">*</span></label><input class="form-control" type="date" id="master-revdate-{{ $index }}" name="docu[{{ $index }}][revdate]" value="{{ $document['revdate']??'' }}"  required></div>
@if($issuedMetadataAvailable)
<div class="form-group">
    <label for="master-effective-date-{{ $index }}">Effective date</label>
    <input class="form-control" type="date" id="master-effective-date-{{ $index }}" name="docu[{{ $index }}][effective_date]" value="{{ $document['effective_date'] ?? '' }}">
</div>
<div class="form-group">
    <label for="master-issued-file-{{ $index }}">Issued document file</label>
    <input class="form-control" type="file" id="master-issued-file-{{ $index }}" name="docu[{{ $index }}][issued_file]" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.png,.jpg,.jpeg" aria-describedby="master-issued-file-help">
</div>
@endif
</div><button type="button" class="btn document-secondary" data-document-remove-row {{ $loop->first?'hidden':'' }}>Remove document</button></fieldset>
@endforeach
</div><button type="button" class="btn document-secondary" data-document-add-row>@include('user.audit.shared.icon',['auditIcon'=>'plus']) Add another document</button>
<small class="document-field-help">Add up to 100 documents at a time.</small>
@if($issuedMetadataAvailable)<small class="document-field-help" id="master-issued-file-help">Attach the issued copy. Maximum 20 MB per file.</small>@endif
</section>
<div class="document-form-actions"><a class="btn document-secondary" href="{{ route('doc.home') }}">Cancel</a><button type="submit" class="btn document-primary">Save documents</button></div>
</form></div>
@endsection
