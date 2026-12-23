@extends('layouts.backend')
@section('content')
<link rel="stylesheet" href="{{ asset('css/governance-samples.css') }}?v={{ sha1_file(public_path('css/governance-samples.css')) }}">
<div class="content risk-module-page document-workspace document-form-page" data-document-page="sample-detail">
@include('user.document.shared.header',['documentTitle'=>$sample['title']])
<div class="sample-detail-toolbar"><a class="btn document-secondary" href="{{ route('doc.standard-library',$department?['department'=>$department]:[]) }}">Back to sample drafts</a><div><a class="btn document-secondary" href="{{ route('doc.sample.export',['key'=>$key,'format'=>'pdf']) }}">PDF sample</a><a class="btn document-secondary" href="{{ route('doc.sample.export',['key'=>$key,'format'=>'word']) }}">Word sample</a><a class="btn document-secondary" href="{{ route('doc.sample.export',['key'=>$key,'format'=>'excel']) }}">Excel sample</a><a class="btn document-secondary" target="_blank" href="{{ route('doc.sample.export',['key'=>$key,'format'=>'print']) }}">Print sample</a></div></div>
<div class="alert alert-info">Sample draft for {{ $sample['department'] }}. Read and make local edits before review and approval. This is not an approved client procedure.</div>
@if(!$ready)<p class="document-field-help">You can read this sample now. An administrator must finish enabling the sample library before editable copies can be activated.</p>@endif
@if($ready&&$documentAccess->canControl(Auth::user()))
<div class="sample-detail-toolbar"><a class="btn document-secondary" href="{{ route('doc.standard-library',['ai_sample'=>$key]+($department?['department'=>$department]:[])) }}#procedure-ai">Adapt this sample with AI</a>
@if(!$copy)<form method="post" action="{{ route('doc.standard-library.generate') }}">@csrf<input type="hidden" name="template" value="{{ $key }}"><input type="hidden" name="department" value="{{ $department?:'' }}"><button class="btn document-primary" type="submit">Enable an editable draft</button></form>
@elseif($copy->hub_id&&!empty($copy->hub_deleted))<a class="btn document-secondary" href="{{ route('doc.trashdocumentlist') }}">Released copy is in Trash</a>
@elseif($copy->hub_id)<a class="btn document-primary" href="{{ route('doc.record',['kind'=>'hub','id'=>$copy->hub_id]) }}">View your released document</a>
@elseif($copy->is_deleted)
@if($documentAccess->canDelete(Auth::user()))<form method="post" action="{{ route('doc.sample.restore') }}">@csrf<input type="hidden" name="copy" value="{{ $copy->id }}"><button class="btn document-primary" type="submit">Restore your draft copy</button></form>@endif
@else<a class="btn document-primary" href="{{ route('doc.editdraft',$copy->draft_id) }}">Edit your draft copy</a><a class="btn document-secondary" href="{{ route('doc.record',['kind'=>'draft','id'=>$copy->draft_id]) }}">View your draft</a>
@endif
</div>
@endif
<article class="block block-content sample-full-procedure"><h2>{{ $sample['title'] }}</h2>
@foreach($sample['sections'] as $section)<section><h3>{{ $loop->iteration }}. {{ $section['title'] }}</h3><p>{{ $section['text'] }}</p></section>@endforeach
</article></div>
@endsection
