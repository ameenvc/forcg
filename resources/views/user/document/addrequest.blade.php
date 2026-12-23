@extends('layouts.backend')
@section('content')
<div class="content risk-module-page document-workspace document-form-page" data-document-page="addrequest">
@include('user.document.shared.header',['documentTitle'=>'Request a document'])
@include('user.document.shared.request-workflow')
<form class="risk-module-form document-module-form document-request-form" action="{{ route('doc.adddcr') }}" method="post" enctype="multipart/form-data" data-document-request-form>
@csrf
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>Check the highlighted information.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(session('msg'))<div class="alert alert-success" role="status">{{ session('msg') }}</div>@endif
<section class="cgbod-form-section document-form-section">
@include('shared.forms.section-heading',['number'=>'01','headingId'=>'document-request-context','title'=>'Set the context','description'=>'Choose the department and document type for this request.'])
<div class="document-request-identity"><span class="document-avatar" aria-hidden="true">{{ mb_substr(Auth::user()->name,0,1) }}</span><div><strong>{{ Auth::user()->name }}</strong><span>Requester · {{ Auth::user()->employeeid }}</span></div></div>
<div class="document-form-grid"><div class="form-group"><label for="department">Department <span class="text-danger">*</span></label><select class="form-control js-select2" id="department" name="department" required data-placeholder="Choose a department"><option value="">Choose a department</option>@foreach($departments as $department)<option value="{{ $department->id }}" {{ (string)old('department')===(string)$department->id?'selected':'' }}>{{ $department->departmentname }}</option>@endforeach</select></div><div class="form-group"><label for="doctype">Document type <span class="text-danger">*</span></label><select class="form-control js-select2" id="doctype" name="doctype" required data-placeholder="Choose a document type"><option value="">Choose a document type</option>@foreach($doctypes as $doctype)<option value="{{ $doctype->id }}" {{ (string)old('doctype')===(string)$doctype->id?'selected':'' }}>{{ $doctype->typename }}</option>@endforeach</select></div></div>
</section>
<section class="cgbod-form-section document-form-section">
@include('shared.forms.section-heading',['number'=>'02','headingId'=>'document-request-details','title'=>'Describe the documents','description'=>'Add each document needed. A document number can be assigned later.'])
<div data-document-request-rows>
@foreach(old('docu',[['ndocname'=>'','ndocnumber'=>'']]) as $index=>$requestedDocument)
<fieldset class="document-request-item"><legend>Document {{ $loop->iteration }}</legend><div class="document-form-grid"><div class="form-group"><label for="request-name-{{ $index }}">Document name <span class="text-danger">*</span></label><input class="form-control" id="request-name-{{ $index }}" name="docu[{{ $index }}][ndocname]" value="{{ $requestedDocument['ndocname']??'' }}" maxlength="255" placeholder="Enter document name" required></div><div class="form-group"><label for="request-number-{{ $index }}">Document number <span class="document-field-optional">Optional</span></label><input class="form-control" id="request-number-{{ $index }}" name="docu[{{ $index }}][ndocnumber]" value="{{ $requestedDocument['ndocnumber']??'' }}" maxlength="255" placeholder="Enter a reference, if known"></div></div><button type="button" class="btn document-secondary" data-document-remove-row {{ $loop->first?'hidden':'' }}>Remove document</button></fieldset>
@endforeach
</div><button type="button" class="btn document-secondary" id="newadd" data-document-add-row>@include('user.audit.shared.icon',['auditIcon'=>'plus']) Add another document</button>
</section>
<section class="cgbod-form-section document-form-section">
@include('shared.forms.section-heading',['number'=>'03','headingId'=>'document-request-evidence','title'=>'Explain the request','description'=>'Provide the reason and any supporting files for the reviewer.'])
<div class="form-group"><label for="reason">Reason for this request <span class="text-danger">*</span></label><textarea class="form-control" id="reason" name="reason" rows="4" maxlength="10000" placeholder="Explain why these documents are needed" required>{{ old('reason') }}</textarea></div>
<div class="form-group"><label for="documents">Supporting files <span class="document-field-optional">Optional</span></label><input type="file" class="form-control" id="documents" name="documents[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.png,.jpg,.jpeg"><small class="document-field-help">Up to 20 files, 20 MB each. PDF, Word, Excel, CSV, text and images.</small></div>
</section>
<div class="document-form-actions"><a class="btn document-secondary" href="{{ route('doc.register') }}">Cancel</a><button type="submit" class="btn document-primary">Submit request</button></div>
</form>
</div>
@endsection
