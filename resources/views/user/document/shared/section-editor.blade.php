@php
 $sectionDraft=$sectionKind==='draft';
 $returnUrl=route($sectionDraft?'doc.procedures_draft':'doc.procedures',$sectionDocument->id);
 $rawRows=old('rich_text',['']);$rawRoles=old('responsibility',['']);
 $sectionRows=is_array($rawRows)?array_slice(array_values($rawRows),0,30):[''];if(!$sectionRows)$sectionRows=[''];
 $sectionRoles=is_array($rawRoles)?array_values($rawRoles):[];
 $sectionTitle=is_string(old('title',''))?old('title',''):'';
 $sectionCleaner=app(\App\Services\DocumentSectionEditor::class);
@endphp
<link rel="stylesheet" href="{{ asset('js/plugins/summernote/summernote-bs4.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/document-section-editor.css') }}?v={{ sha1_file(public_path('css/document-section-editor.css')) }}">
<div class="content risk-module-page document-workspace" data-document-page="{{ $sectionDraft?'add_content_draft':'add_content' }}">
@include('user.document.shared.header',['documentTitle'=>'Add procedure section','documentBackUrl'=>$returnUrl,'documentBackLabel'=>'Back to procedure'])
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>Please check the section:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(session('msg'))<div class="alert alert-info" role="status">{{ session('msg') }}</div>@endif
<section class="document-section-card">
<div class="document-section-heading"><div><span class="document-section-eyebrow">{{ $sectionDraft?'DRAFT CONTENT':'DOCUMENT CONTENT' }}</span><h2>Build a procedure section</h2><p>Add a clear section title, then pair responsibilities with their instructions. Required fields are marked *.</p></div><span class="document-section-summary" data-section-summary>{{ count($sectionRows) }} instruction{{ count($sectionRows)===1?'':'s' }}</span></div>
<dl class="document-section-context"><div><dt>Procedure</dt><dd>{{ $sectionDocument->document_name }}</dd></div><div><dt>Document type</dt><dd>{{ $sectionDocument->doctype->typename??ucwords($sectionDocument->type??'Procedure') }}</dd></div></dl>
<form data-document-section-editor data-max-rows="30" method="post" action="{{ route($sectionDraft?'doc.insert_content_draft':'doc.insert_content') }}" novalidate>@csrf
<input type="hidden" name="document_id" value="{{ $sectionDocument->id }}"><input type="hidden" name="type" value="{{ $sectionDocument->doctype->id??0 }}">
<div class="document-section-title"><label for="section-title">Section title <span>*</span></label><input id="section-title" name="title" class="form-control" maxlength="255" required value="{{ $sectionTitle }}" placeholder="For example, Purpose and scope" aria-describedby="section-title-help"><small id="section-title-help">Use a title that describes this section. It must be unique within this procedure.</small></div>
<div class="document-section-errors" role="alert" tabindex="-1" hidden></div><p class="document-editor-notice" role="status" data-editor-notice hidden></p>
<div data-section-rows>
@foreach($sectionRows as $index=>$html)
@php
 $safeHtml=is_string($html)?(strlen($html)<=2000000?$sectionCleaner->clean($html):$html):'';
 $role=$sectionRoles[$index]??'';$role=is_scalar($role)?(string)$role:'';
@endphp
<article class="document-instruction-row" data-instruction-row>
<header><h3 data-instruction-number>Instruction {{ $index+1 }}</h3><div class="document-instruction-tools"><button type="button" class="btn document-secondary" data-row-up aria-label="Move instruction up">↑</button><button type="button" class="btn document-secondary" data-row-down aria-label="Move instruction down">↓</button><button type="button" class="btn document-secondary" data-row-copy>Duplicate</button><button type="button" class="btn document-secondary" data-row-remove>Remove</button></div></header>
<div class="document-instruction-fields"><div class="document-responsibility-field"><label for="section-role-{{ $index }}">Responsible role / position</label><input id="section-role-{{ $index }}" name="responsibility[]" class="form-control" maxlength="255" value="{{ $role }}" placeholder="For example, Maintenance supervisor"><small>Optional. Identify the role responsible for this instruction.</small></div><div class="document-instruction-field"><label for="section-text-{{ $index }}">Procedure / instruction <span>*</span></label><textarea id="section-text-{{ $index }}" name="rich_text[]" data-section-rich-text rows="12" required>{{ $safeHtml }}</textarea><small data-row-count>Formatting, lists, links, tables, images and YouTube / Vimeo links are available in the toolbar.</small></div></div>
</article>
@endforeach
</div>
<div class="document-add-instruction"><button type="button" class="btn document-secondary" data-add-instruction>+ Add instruction</button><small>Up to 30 instructions per section. Use another section for additional content.</small></div>
<div class="document-section-actions"><a class="btn document-secondary" href="{{ $returnUrl }}" data-section-cancel>Cancel</a><div><button type="button" class="btn document-secondary" data-preview-section>Preview section</button><button type="submit" name="after_save" value="continue" class="btn document-secondary">Save & add another section</button><button type="submit" name="after_save" value="view" class="btn document-primary">Save section</button></div></div>
</form></section>
<dialog class="document-section-preview" aria-labelledby="section-preview-title"><header><h2 id="section-preview-title">Section preview</h2><button type="button" class="btn document-secondary" data-close-section-preview aria-label="Close preview">×</button></header><iframe title="Procedure section preview" sandbox="" data-section-preview-frame></iframe><footer><button type="button" class="btn document-secondary" data-close-section-preview>Back to editing</button></footer></dialog>
</div>
