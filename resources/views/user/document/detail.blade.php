@extends('layouts.backend')
@section('content')
<div class="content risk-module-page document-workspace" data-document-page="detail">
@php
    $documentReturnRoute = ['hub' => 'doc.governancehub', 'draft' => 'doc.document_draft', 'request' => 'doc.register'][$kind] ?? 'doc.home';
    $documentReturnLabel = ['hub' => 'Back to Governance Hub', 'draft' => 'Back to drafts', 'request' => 'Back to requests'][$kind] ?? 'Back to master list';
@endphp
@include('user.document.shared.header', [
    'documentTitle' => $report['reference'].' · '.$report['title'],
    'documentBackUrl' => route($documentReturnRoute),
    'documentBackLabel' => $documentReturnLabel,
])
<div class="document-detail-actions">
@if(in_array($kind,['hub','draft']))
<a class="btn {{ !empty($workflowAction) ? 'document-secondary' : 'document-primary' }}" href="{{ route($kind==='hub'?'doc.procedures':'doc.procedures_draft',['id'=>$id]) }}">Open document & workflow</a>
@elseif($kind==='request')
<a class="btn document-primary" href="{{ route('doc.open',$id) }}">Open request & workflow</a>
@endif
@if(!empty($workflowAction))
<a class="btn document-primary" data-document-workflow-action href="{{ $workflowAction['url'] }}">{{ $workflowAction['label'] }}</a>
@endif
</div>
<section class="block document-detail-section"><h2>{{ $report['subtitle']?:$report['title'] }}</h2><dl class="document-detail-facts">@foreach($report['facts'] as $label=>$value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl></section>
@if($kind==='master')
@include('user.document.shared.record-files')
@endif
<div data-procedure-content>
@foreach($report['sections'] as $section)
@continue($kind==='master'&&$section['title']==='Document files')
<section class="block document-detail-section"><h2>{{ $section['title'] }}</h2>
@if(isset($section['html']))<div class="document-detail-html {{ !empty($section['instruction_table']) ? 'document-instruction-table' : '' }}">{!! app(\App\Services\DocumentExport::class)->html($section['html'],true) !!}</div>
@elseif(isset($section['text']))<div class="document-detail-text">{{ html_entity_decode(strip_tags(preg_replace('/<(?:br\s*\/?|\/p|\/li|\/div)\s*>/i',"\n",$section['text'])),ENT_QUOTES,'UTF-8') }}</div>@endif
@if(isset($section['headings']))<div class="document-table-scroll"><table class="table"><thead><tr>@foreach($section['headings'] as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead><tbody>@forelse($section['rows'] as $row)<tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($section['headings']) }}">No records available.</td></tr>@endforelse</tbody></table></div>@endif
</section>
@endforeach
</div></div>
@endsection
