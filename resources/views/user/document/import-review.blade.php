@extends('layouts.backend')
@section('content')
<link rel="stylesheet" href="{{ asset('css/document-import.css') }}?v={{ sha1_file(public_path('css/document-import.css')) }}">
<script defer src="{{ asset('js/document-import.js') }}?v={{ sha1_file(public_path('js/document-import.js')) }}"></script>
<div class="content risk-module-page document-workspace document-form-page" data-document-page="import-review">
@include('user.document.shared.header',['documentTitle'=>'Review recognised content','documentBackUrl'=>route('doc.draftuploadcontent',$draft->id),'documentBackLabel'=>'Back to uploads'])
@if(session('msg'))<div class="alert alert-success">{{ session('msg') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="block block-content import-context"><div><h2>{{ $import->original_name }}</h2><p>{{ $draft->document_name }} · {{ count($result['sections']) }} recovered sections · {{ $result['method'] }}</p><small>The original is retained. Existing draft sections are not replaced.</small></div><div><a class="btn document-secondary" href="{{ route('doc.import.download',$import->id) }}">Download original</a>@if(in_array($import->mime,['application/pdf','image/png','image/jpeg','image/gif','image/webp','text/plain'])) <a class="btn document-secondary" href="{{ route('doc.import.preview',$import->id) }}" target="_blank" rel="noopener">Preview original</a>@endif</div></section>
@foreach($result['warnings'] as $warning)<div class="alert alert-warning">{{ $warning }}</div>@endforeach
@if($import->status==='applied')<div class="alert alert-success">This import was already added. Repeating the action will not add duplicate sections.</div><a class="btn document-primary" href="{{ route('doc.record',['kind'=>'draft','id'=>$draft->id]) }}">View draft</a>
@else
<form class="document-request-form document-module-form" action="{{ route('doc.import.apply',$import->id) }}" method="post" data-import-review>@csrf<input type="hidden" name="_record_version" value="{{ $version }}"><input type="hidden" name="expected_sections" value="{{ count($result['sections']) }}">
<section class="document-form-section">
@include('shared.forms.section-heading',['number'=>'02','headingId'=>'review-import-content','title'=>'Review and adjust sections','description'=>'Keep or untick recovered sections, adjust headings and edit content directly. The original file is always retained as a reference.'])
@forelse($result['sections'] as $index=>$section)
<article class="import-review-section"><label class="import-include"><input type="checkbox" name="selected[]" value="{{ $index }}" checked> Add section {{ $loop->iteration }}</label><div class="document-form-grid"><div class="form-group"><label for="import-title-{{ $index }}">Heading *</label><input class="form-control" id="import-title-{{ $index }}" name="sections[{{ $index }}][title]" value="{{ old('sections.'.$index.'.title',$section['title']) }}" maxlength="255" required></div><div class="form-group"><label for="import-role-{{ $index }}">Responsibility <small>Optional</small></label><input class="form-control" id="import-role-{{ $index }}" name="sections[{{ $index }}][responsibility]" value="{{ old('sections.'.$index.'.responsibility',$section['responsibility']) }}" maxlength="255"></div></div><label id="import-editor-label-{{ $index }}">Content</label><input type="hidden" name="sections[{{ $index }}][html]" value="{{ old('sections.'.$index.'.html',$section['html']) }}" data-import-html><div class="import-editable" role="textbox" aria-multiline="true" aria-labelledby="import-editor-label-{{ $index }}" tabindex="0" data-import-editor>{!! app(\App\Services\DocumentContentRecognition::class)->safeMarkup(old('sections.'.$index.'.html',$section['html'])) !!}</div></article>
@empty<p>No editable sections were recovered. You can attach the original file without inventing or losing content.</p>@endforelse
</section><div class="document-form-actions"><a class="btn document-secondary" href="{{ route('doc.draftuploadcontent',$draft->id) }}">Back to uploads</a><button type="submit" class="btn document-primary">{{ count($result['sections'])?'Add selected content and retain original':'Attach original file' }}</button></div></form>
@endif
</div>
@endsection
