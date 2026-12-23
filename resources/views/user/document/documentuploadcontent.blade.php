@extends('layouts.backend')
@section('content')
<div class="content risk-module-page document-workspace document-form-page" data-document-page="documentuploadcontent">
@include('user.document.shared.header',['documentTitle'=>'Import document content','documentBackUrl'=>route('doc.record',['kind'=>'hub','id'=>$id]),'documentBackLabel'=>'Back to document'])
<section class="block block-content"><h2>{{ $data->document_name }}</h2><p>Create an editable change draft to recognise and add uploaded content. The released document remains unchanged until the change is reviewed, approved and released.</p><form action="{{ route('doc.import.change',$id) }}" method="post">@csrf<button type="submit" class="btn document-primary">Open change draft and upload</button></form></section>
</div>
@endsection
