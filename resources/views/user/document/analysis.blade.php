@extends('layouts.backend')
@section('content')
<div class="content risk-module-page document-workspace" data-document-page="analysis">
@include('user.document.shared.header',['documentTitle'=>'Document analysis'])
@include('shared.forms.analysis-toolbar')
<section class="document-analysis-intro"><h2>A clear view of controlled documents</h2><p>Document coverage, ownership and requests awaiting a decision.</p></section>
<div class="document-analysis-metrics">
@foreach([['documents','Controlled documents','doc.home','file',[]],['requests','Addition requests','doc.register','clipboard',[]],['pending','Awaiting review','doc.register','calendar',['status'=>'Pending']],['approved','Approved requests','doc.register','clipboard',['status'=>'Approved']]] as $metric)
<a data-tone="{{ $metric[0]==='pending'?'warning':($metric[0]==='approved'?'success':'neutral') }}" href="{{ route($metric[2],$metric[4]) }}"><span class="document-analysis-icon">@include('user.audit.shared.icon',['auditIcon'=>$metric[3]])</span><span>{{ $metric[1] }}<strong>{{ $summary[$metric[0]] }}</strong></span><span aria-hidden="true">@include('user.audit.shared.icon',['auditIcon'=>'arrow-right'])</span></a>
@endforeach
</div>
<div class="document-analysis-grid">
@foreach(['types'=>['Documents by type','Current master list, excluding removed and deleted documents.'],'statuses'=>['Request status','Recorded stages across document addition requests.'],'departments'=>['Documents by department','Controlled documents grouped by their recorded department.'],'activity'=>['Request activity','Addition, change and removal requests recorded in document history.']] as $key=>$panel)
<section class="block document-analysis-panel"><h2>@include('user.audit.shared.icon',['auditIcon'=>'chart']) {{ $panel[0] }}</h2><p>{{ $panel[1] }}</p><div class="document-analysis-bars">
@forelse($charts[$key] as $label=>$count)
<div class="document-analysis-bar"><span>{{ $label?:'Not recorded' }}</span><strong>{{ $count }}</strong><span class="document-bar-track" aria-hidden="true"><i style="width:{{ $charts[$key]->max()?round(100*$count/$charts[$key]->max(),1):0 }}%"></i></span></div>
@empty<p>No records to display.</p>@endforelse
</div></section>
@endforeach
</div>
</div>
@endsection
