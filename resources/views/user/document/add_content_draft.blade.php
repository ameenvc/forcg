@extends('layouts.multiselect')
@section('content')
@include('user.document.shared.section-editor',['sectionKind'=>'draft','sectionDocument'=>$documentDraft])
@endsection
@section('js')
<script src="{{ asset('js/plugins/summernote/summernote-bs4.min.js') }}"></script>
<script src="{{ asset('js/document-editor-typography.js') }}?v={{ sha1_file(public_path('js/document-editor-typography.js')) }}"></script>
<script defer src="{{ asset('js/document-section-editor.js') }}?v={{ sha1_file(public_path('js/document-section-editor.js')) }}"></script>
@endsection
