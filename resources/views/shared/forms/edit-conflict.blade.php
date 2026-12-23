@extends('layouts.backend')
@section('content')
@include('shared.forms.risk-assets')
<div class="content risk-form-page risk-form-shell risk-module-page">
@include('shared.forms.risk-page-header',['formTitle'=>'Review a newer saved version','formBackUrl'=>$latest,'formBackLabel'=>'Open current record','showRecord'=>false,'formIcon'=>'fa-code-branch'])
<div class="block block-rounded"><div class="block-content">
<p>Another update was saved after you opened the form. Your submission has not overwritten it. Review the differences below, then open the current record before continuing.</p>
<p>If you saved a draft, it remains available. Download your submitted text to keep a separate copy; uploaded files are not included.</p>
<div class="table-responsive"><table class="table"><thead><tr><th>Field</th><th>Your submitted value</th><th>Current saved value</th></tr></thead><tbody>
@foreach($submitted as $field=>$value)@php $column=['objname'=>'objectives','target'=>'otarget','nature'=>'target_nature'][$field]??$field; @endphp
<tr><th>{{ ucwords(str_replace('_',' ',$field)) }}</th><td>{{ is_scalar($value)?$value:json_encode($value) }}</td><td>{{ is_scalar($current[$column]??null)?$current[$column]:'Not recorded' }}</td></tr>
@endforeach
</tbody></table></div>
<div class="risk-form-actions"><button type="button" class="btn btn-outline-primary" id="download-conflict-values">Download submitted text</button><a class="btn btn-primary" href="{{ $latest }}">Open current record</a></div>
<script type="application/json" id="conflict-values">@json($submitted,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)</script>
<script>document.getElementById('download-conflict-values').addEventListener('click',function(){var url=URL.createObjectURL(new Blob([document.getElementById('conflict-values').textContent],{type:'application/json'})),link=document.createElement('a');link.href=url;link.download='submitted-changes.json';link.click();setTimeout(function(){URL.revokeObjectURL(url);},1000);});</script>
</div></div></div>
@endsection
