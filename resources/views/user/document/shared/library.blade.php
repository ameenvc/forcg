<link rel="stylesheet" href="{{ asset('css/document-library.css') }}?v={{ sha1_file(public_path('css/document-library.css')) }}">
<script defer src="{{ asset('js/document-library.js') }}?v={{ sha1_file(public_path('js/document-library.js')) }}"></script>
@php
 $libraryAccess=app(\App\Services\DocumentWorkspace::class);
 $libraryEditable=$libraryAccess->canEdit(Auth::user());
 $libraryControllable=$libraryAccess->canControl(Auth::user());
 $libraryDeletable=$libraryAccess->canDelete(Auth::user());
@endphp
<section id="document-files" class="block document-library-panel" role="region" aria-label="Document files" @if(empty($libraryStandalone)) hidden @endif data-library-standalone="{{ empty($libraryStandalone)?'0':'1' }}" data-document-library data-library-connector="{{ route('elfinder.connector') }}" data-library-colour-read="{{ route('doc.folder-colours.read') }}" data-library-colour-store="{{ route('doc.folder-colours.store') }}" data-library-usage-url="{{ route('doc.library.usage') }}" data-library-view-url="{{ route('doc.library.view') }}" data-library-edit="{{ $libraryEditable?'1':'0' }}" data-library-control="{{ $libraryControllable?'1':'0' }}" data-library-delete="{{ $libraryDeletable?'1':'0' }}" data-library-ready="{{ app(\App\Services\DocumentLibrary::class)->ready()?'1':'0' }}">
@isset($libraryTargetRecord)
<div class="document-library-heading">
    <div><h2>Link files to {{ $libraryTargetRecord->docnumber }}</h2><p>{{ $libraryTargetRecord->document }} · Select files in the library to link them.</p></div>
    <a class="btn document-secondary" href="{{ $libraryReturnUrl }}">Back to document details</a>
</div>
@endisset
<dialog class="document-link-dialog" data-library-link-dialog @isset($libraryReturnUrl) data-library-return="{{ $libraryReturnUrl }}" @endisset aria-labelledby="document-link-title">
<header><div><span class="document-eyebrow">DOCUMENT FILES</span><h2 id="document-link-title">Link selected files</h2><p>Confirm the Master List document for these files.</p></div><button type="button" class="btn document-secondary" data-library-link-close aria-label="Close document links">Close</button></header>
<p class="document-link-selection" data-library-selection-summary>No files selected. Select files in the library before linking.</p>
<div class="document-library-record"><label for="document-file-record">Master-list record</label><select id="document-file-record" class="form-control js-select2" data-placeholder="Choose a document" @isset($libraryTargetRecord) disabled @endisset><option value="">Choose a document</option>@foreach($data1 as $libraryRecord)<option value="{{ $libraryRecord->id }}" data-files-url="{{ route('doc.master.files',$libraryRecord->id) }}" @if(isset($libraryTargetRecord) && $libraryRecord->id===$libraryTargetRecord->id) selected @endif>{{ $libraryRecord->docnumber }} · {{ $libraryRecord->document }}</option>@endforeach</select>
@if($libraryEditable)<button type="button" class="btn document-primary" data-library-link disabled>Link selected files</button>@endif</div>
<p class="document-library-status" role="status" aria-live="polite" data-library-modal-status></p>
<div data-library-linked hidden><h3>Linked files <span data-library-linked-count></span></h3><div class="document-library-file-list" data-library-file-list></div><p class="text-muted">Removing a link keeps the file in the library.</p></div>
<footer><button type="button" class="btn document-secondary" data-library-link-close>Done</button></footer></dialog>
<div class="document-library-browser" data-library-browser aria-label="Master document file library"></div>
<p class="document-library-status" role="status" aria-live="polite" data-library-status></p>
</section>
