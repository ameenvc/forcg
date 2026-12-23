@extends('layouts.backend')
@section('content')
<link rel="stylesheet" href="{{ asset('css/governance-samples.css') }}?v={{ sha1_file(public_path('css/governance-samples.css')) }}">
<script defer src="{{ asset('js/governance-samples.js') }}?v={{ sha1_file(public_path('js/governance-samples.js')) }}"></script>
<div class="content risk-module-page document-workspace document-form-page" data-document-page="standard-library">
@include('user.document.shared.header',['documentTitle'=>'Sample procedures and manuals'])
<p class="sample-introduction">Ready-written sample drafts for your departments. Read the full procedure, enable an editable copy, make local changes and send it for review and approval. No organization profile or standard subscription setup is required.</p>
@if(session('msg'))<div class="alert alert-success" role="status">{{ session('msg') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(!$ready)<div class="alert alert-warning">Sample activation is not available yet. Ask an administrator to finish enabling the sample library. You can still read every sample in full.</div>@endif
<section class="block block-content sample-selection"><form method="get" action="{{ route('doc.standard-library') }}"><label for="sample-department">Department for your editable copies <small>Optional</small></label><div class="sample-department-picker"><select id="sample-department" name="department" class="form-control"><option value="">Shared / all departments</option>@foreach($departments as $item)<option value="{{ $item->id }}" {{ $department===(int)$item->id?'selected':'' }}>{{ $item->departmentname }}</option>@endforeach</select><button class="btn document-secondary" type="submit">Show department copies</button></div><small class="document-field-help">Use Shared for a common procedure, or choose a department to keep a separate copy. Existing copies and edits are preserved.</small></form></section>
<section class="block block-content"><div class="sample-library-toolbar"><div><h2>Ready-to-use sample drafts <span class="sample-count">{{ count($catalog) }}</span></h2><p>Core management procedures and departmental operating methods.</p></div><a class="btn document-secondary" href="#procedure-ai">Draft a new procedure with AI</a></div>
<div class="sample-library-filters"><label for="sample-search">Search samples<input id="sample-search" type="search" class="form-control" placeholder="Search title or department…"></label><label for="sample-category">Suggested department<select id="sample-category" class="form-control"><option value="">All departments</option>@foreach(collect($catalog)->pluck('department')->unique()->sort() as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach</select></label><span data-sample-count role="status" aria-live="polite"></span></div>
<div class="sample-card-grid" data-sample-grid>
@foreach($catalog as $key=>$sample)
@php
 $copy=$copies->get($key);
 $trashed=$copy&&!$copy->hub_id&&$copy->is_deleted;
@endphp
<article class="sample-procedure-card" data-sample-card data-sample-search="{{ $sample['title'].' '.$sample['purpose'].' '.$sample['department'] }}" data-sample-category="{{ $sample['department'] }}">
<span class="sample-department-label">{{ $sample['department'] }}</span><h3>{{ $sample['title'] }}</h3><p>{{ $sample['purpose'] }}</p><span class="sample-state {{ $trashed?'sample-state-trash':'' }}">{{ !$copy?'Sample draft — ready to enable':($trashed?'In Trash — restorable':($copy->hub_id?'Released':$copy->status)) }}</span>
<div class="sample-card-actions"><a class="btn document-secondary" href="{{ route('doc.sample',['key'=>$key]+($department?['department'=>$department]:[])) }}">Read full sample</a>
@if($ready&&$documentAccess->canControl(Auth::user()))
@if(!$copy)<form method="post" action="{{ route('doc.standard-library.generate') }}">@csrf<input type="hidden" name="template" value="{{ $key }}"><input type="hidden" name="department" value="{{ $department?:'' }}"><button type="submit" class="btn document-primary">Enable draft</button></form>
@elseif($trashed)
@if($documentAccess->canDelete(Auth::user()))<form method="post" action="{{ route('doc.sample.restore') }}">@csrf<input type="hidden" name="copy" value="{{ $copy->id }}"><button type="submit" class="btn document-primary">Restore draft</button></form>@endif
@elseif($copy->hub_id&&!empty($copy->hub_deleted))<a class="btn document-secondary" href="{{ route('doc.trashdocumentlist') }}">Released copy is in Trash</a>
@elseif($copy->hub_id)<a class="btn document-primary" href="{{ route('doc.record',['kind'=>'hub','id'=>$copy->hub_id]) }}">View document</a>
@else<a class="btn document-primary" href="{{ route('doc.editdraft',$copy->draft_id) }}">Edit your copy</a><a class="btn document-secondary" href="{{ route('doc.record',['kind'=>'draft','id'=>$copy->draft_id]) }}">View your draft</a>
@if($documentAccess->canDelete(Auth::user()))<form method="post" action="{{ route('doc.sample.trash') }}" data-sample-trash>@csrf<input type="hidden" name="copy" value="{{ $copy->id }}"><button class="btn document-secondary" type="submit">Move to Trash</button></form>@endif
@endif
@endif
</div></article>
@endforeach
</div><p hidden data-sample-empty>No sample procedures match these filters.</p>
</section>
@if($documentAccess->canControl(Auth::user()))
<section class="block block-content" id="procedure-ai" data-procedure-ai data-suggest-url="{{ route('doc.procedure-ai.suggest') }}">
<div class="sample-library-toolbar"><div><span class="document-eyebrow">PROCEDURE ASSISTANT</span><h2>{{ $aiSeed?'Adapt a sample procedure with AI':'Draft a new procedure with AI' }}</h2><p>Describe the activity or paste existing text to improve. Review the proposal before creating an editable draft.</p></div></div>
<form data-ai-request><div class="document-form-grid"><div class="form-group"><label for="ai-procedure-title">Procedure title *</label><input class="form-control" id="ai-procedure-title" name="title" maxlength="255" placeholder="For example: Contractor Mobilization Procedure" value="{{ old('title',$aiSeed['title']??'') }}" required></div><div class="form-group"><label for="ai-procedure-department">Department <small>Optional</small></label><select class="form-control" id="ai-procedure-department" name="department"><option value="">Shared / all departments</option>@foreach($departments as $item)<option value="{{ $item->id }}" {{ $department===(int)$item->id?'selected':'' }}>{{ $item->departmentname }}</option>@endforeach</select></div></div><div class="form-group"><label for="ai-procedure-brief">What should the procedure cover? *</label><textarea class="form-control" id="ai-procedure-brief" name="brief" maxlength="6000" rows="4" placeholder="Describe the activity, main steps, checks and records. Add applicable standards or requirements if relevant." required></textarea></div><details><summary>Improve existing text <small>Optional</small></summary><label for="ai-procedure-existing">Existing text</label><textarea class="form-control" id="ai-procedure-existing" name="existing" maxlength="20000" rows="5">{{ old('existing',$aiSeed?implode("\n\n",array_map(function($section){return $section['title']."\n".$section['text'];},$aiSeed['sections'])):'') }}</textarea></details><button class="btn document-primary" type="submit">Prepare a draft for review</button></form>
<div class="alert alert-info" data-ai-status role="status" aria-live="polite" hidden></div>
<form method="post" action="{{ route('doc.procedure-ai.apply') }}" data-ai-proposal {{ is_array(old('sections'))?'':'hidden' }}>@csrf<input type="hidden" name="submission_token" value="{{ old('submission_token',(string)\Illuminate\Support\Str::uuid()) }}"><input type="hidden" name="department" value="{{ old('department',$department?:'') }}"><input type="hidden" name="mode" value="{{ old('mode') }}"><h3>Review and edit the proposed procedure</h3><div class="form-group"><label for="ai-review-title">Title *</label><input class="form-control" id="ai-review-title" name="title" maxlength="255" value="{{ old('title') }}" required></div><div data-ai-sections>
@foreach(is_array(old('sections'))?old('sections'):[] as $index=>$section)
<section class="sample-ai-section"><label for="ai-section-title-{{ $index }}">Section {{ $loop->iteration }}</label><input class="form-control" id="ai-section-title-{{ $index }}" name="sections[{{ $index }}][title]" maxlength="255" value="{{ is_string($section['title']??null)?$section['title']:'' }}" required><label for="ai-section-text-{{ $index }}">Procedure content</label><textarea class="form-control" id="ai-section-text-{{ $index }}" name="sections[{{ $index }}][text]" maxlength="12000" rows="7" required>{{ is_string($section['text']??null)?$section['text']:'' }}</textarea></section>
@endforeach
</div><p class="document-field-help">Applying creates a new Under Draft record. It does not approve, publish or overwrite an existing procedure.</p><button class="btn document-primary" type="submit" {{ !$ready?'disabled':'' }}>Apply as editable draft</button></form>
</section>
@endif
</div>
@endsection
